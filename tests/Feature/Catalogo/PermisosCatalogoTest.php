<?php

namespace Tests\Feature\Catalogo;

use App\Models\Area;
use App\Models\EnsayoAptitud;
use App\Models\Paquete;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PermisosCatalogoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession([\App\Http\Middleware\CatalogoAnterior::SESION => true]);

        // Solo las tablas del catálogo, en la base SQLite en memoria de phpunit.
        $migraciones = [
            '2025_07_12_101941_create_tipo_laboratorio_table',
            '2025_07_12_104452_create_programa_table',
            '2025_07_12_104456_create_area_table',
            '2025_07_12_104501_create_paquete_table',
            '2025_07_12_104505_create_ensayo_aptitud_table',
            '2025_07_26_095711_paquete_tipo_laboratorio_table',
        ];
        foreach ($migraciones as $migracion) {
            Artisan::call('migrate', ['--path' => "database/migrations/{$migracion}.php"]);
        }
    }

    private function usuario(array $claves): User
    {
        $user = new User();
        $user->forceFill(['id' => 1, 'status' => true]);
        $user->setRelation('permisos', collect($claves)->map(fn($clave) => (object) ['clave' => $clave]));

        return $user;
    }

    private function cadena(): array
    {
        $programa = Programa::create(['descripcion' => 'Programa base', 'status' => true]);
        $area = Area::create(['id_programa' => $programa->id, 'descripcion' => 'Area base', 'status' => true]);
        $paquete = Paquete::create(['id_area' => $area->id, 'descripcion' => 'Paquete base', 'costo_paquete' => 10, 'max_participantes' => 5, 'status' => true]);
        $ensayo = EnsayoAptitud::create(['id_paquete' => $paquete->id, 'descripcion' => 'Ensayo base', 'status' => true]);

        return compact('programa', 'area', 'paquete', 'ensayo');
    }

    public static function recursos(): array
    {
        return [
            'programa' => ['programa', Programa::class, 'programa'],
            'area' => ['area', Area::class, 'area'],
            'paquete' => ['paquete', Paquete::class, 'paquete'],
            'ensayo' => ['ensayo_aptitud', EnsayoAptitud::class, 'ensayo'],
        ];
    }

    private function datosNuevos(string $clave, array $cadena): array
    {
        $base = ['descripcion' => 'Registro nuevo', 'status' => 1];

        return match ($clave) {
            'programa' => [],
            'area' => ['id_programa' => $cadena['programa']->id],
            'paquete' => ['id_area' => $cadena['area']->id, 'costo_paquete' => 10, 'max_participantes' => 5, 'status' => 0],
            'ensayo' => ['id_paquete' => $cadena['paquete']->id],
        } + $base;
    }

    #[DataProvider('recursos')]
    public function test_sin_permiso_no_puede_crear(string $ruta, string $modelo, string $clave): void
    {
        $datos = $this->datosNuevos($clave, $this->cadena());

        $this->actingAs($this->usuario([]))->post("/admin/{$ruta}", $datos)
            ->assertRedirect('/')
            ->assertSessionHas('error');

        $this->assertFalse($modelo::where('descripcion', 'Registro nuevo')->exists());
    }

    #[DataProvider('recursos')]
    public function test_con_permiso_de_gestion_puede_crear(string $ruta, string $modelo, string $clave): void
    {
        $datos = $this->datosNuevos($clave, $this->cadena());

        $this->actingAs($this->usuario([Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA]))
            ->post("/admin/{$ruta}", $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertTrue($modelo::where('descripcion', 'Registro nuevo')->exists());
    }

    #[DataProvider('recursos')]
    public function test_nadie_puede_eliminar_mientras_el_permiso_de_borrado_este_cerrado(string $ruta, string $modelo, string $clave): void
    {
        $registro = $this->cadena()[$clave];

        $this->actingAs($this->usuario([Permiso::ADMIN, Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA]))
            ->delete("/admin/{$ruta}/{$registro->id}")
            ->assertForbidden();

        $this->assertTrue($modelo::whereKey($registro->id)->exists());
    }
}
