<?php

namespace Tests\Feature\Catalogo;

use App\Models\Area;
use App\Models\Inscripcion;
use App\Models\Paquete;
use App\Models\Programa;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegularizarCatalogoTest extends TestCase
{
    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach ([
            '2025_07_12_101941_create_tipo_laboratorio_table',
            '2025_07_12_104452_create_programa_table',
            '2025_07_12_104456_create_area_table',
            '2025_07_12_104501_create_paquete_table',
            '2025_07_12_104505_create_ensayo_aptitud_table',
            '2025_07_26_095711_paquete_tipo_laboratorio_table',
        ] as $migracion) {
            Artisan::call('migrate', ['--path' => "database/migrations/{$migracion}.php"]);
        }
        Schema::create('inscripcion', function (Blueprint $t) {
            $t->id();
            $t->integer('status_inscripcion');
        });
        Schema::create('detalle_inscripcion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_inscripcion');
            $t->unsignedBigInteger('id_paquete');
        });

        $programa = Programa::create(['descripcion' => 'Programa', 'status' => true]);
        $this->area = Area::create(['id_programa' => $programa->id, 'descripcion' => 'Area', 'status' => true]);
    }

    private function paquete(string $nombre, ?int $inscripcion = null): Paquete
    {
        $paquete = Paquete::create(['id_area' => $this->area->id, 'descripcion' => $nombre, 'costo_paquete' => 1, 'max_participantes' => 1, 'status' => true]);
        if ($inscripcion !== null) {
            $id = DB::table('inscripcion')->insertGetId(['status_inscripcion' => $inscripcion]);
            DB::table('detalle_inscripcion')->insert(['id_inscripcion' => $id, 'id_paquete' => $paquete->id]);
        }

        return $paquete;
    }

    private function escenario(): array
    {
        $conInscritos = $this->paquete('Con inscritos', Inscripcion::STATUS_APROBADO);
        $vacio = $this->paquete('Vacio');
        $anulado = $this->paquete('Anulado', Inscripcion::STATUS_ANULADO);
        $revisar = $this->paquete('Revisar', Inscripcion::STATUS_APROBADO);
        $revisar->ensayosAptitud()->create(['descripcion' => 'Viejo', 'status' => false]);
        $correcto = $this->paquete('Correcto');
        $correcto->ensayosAptitud()->create(['descripcion' => 'Correcto', 'status' => true]);

        return compact('conInscritos', 'vacio', 'anulado', 'revisar', 'correcto');
    }

    public function test_sin_aplicar_no_cambia_nada(): void
    {
        $this->escenario();

        $this->artisan('catalogo:regularizar')
            ->expectsOutputToContain('Crear ensayo: 1. Desactivar paquete: 2. Revisar a mano: 1.')
            ->assertSuccessful();

        $this->assertSame(5, Paquete::active()->count());
        $this->assertSame(2, DB::table('ensayo_aptitud')->count());
    }

    public function test_aplica_segun_las_inscripciones_y_se_puede_repetir(): void
    {
        $p = $this->escenario();

        $this->artisan('catalogo:regularizar', ['--aplicar' => true])->assertSuccessful();

        $this->assertSame(['Con inscritos'], $p['conInscritos']->ensayosAptitud()->pluck('descripcion')->all());
        $this->assertFalse((bool) $p['vacio']->fresh()->status);
        $this->assertFalse((bool) $p['anulado']->fresh()->status);
        $this->assertTrue((bool) $p['revisar']->fresh()->status);
        $this->assertTrue((bool) $p['correcto']->fresh()->status);

        $this->artisan('catalogo:regularizar', ['--aplicar' => true])->assertSuccessful();
        $this->assertSame(3, DB::table('ensayo_aptitud')->count());
    }
}
