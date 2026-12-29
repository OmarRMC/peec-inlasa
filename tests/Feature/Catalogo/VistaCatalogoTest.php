<?php

namespace Tests\Feature\Catalogo;

use App\Models\Area;
use App\Models\Paquete;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VistaCatalogoTest extends TestCase
{
    private Area $area;

    private Area $otraArea;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach ([
            '2025_07_12_101941_create_tipo_laboratorio_table',
            '2025_07_12_102528_create_configuracion_table',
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
            $t->string('gestion');
            $t->integer('status_inscripcion');
        });
        Schema::create('detalle_inscripcion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_inscripcion');
            $t->unsignedBigInteger('id_paquete');
        });

        $programa = Programa::create(['descripcion' => 'Bancos de Sangre', 'status' => true]);
        $this->area = Area::create(['id_programa' => $programa->id, 'descripcion' => 'Area A', 'status' => true]);
        $this->otraArea = Area::create(['id_programa' => $programa->id, 'descripcion' => 'Area B', 'status' => true]);
    }

    private function entrar(array $claves = [Permiso::ADMIN]): self
    {
        $user = new User();
        $user->forceFill(['id' => 1, 'status' => true, 'username' => 'prueba']);
        $user->setRelation('permisos', collect($claves)->map(fn($c) => (object) ['clave' => $c]));

        return $this->actingAs($user);
    }

    /** Solo el contenido, sin el layout (que consulta muchas otras tablas). */
    private function ver(array $filtros = [])
    {
        return $this->entrar()->get(route('catalogo.index', $filtros), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk();
    }

    private function paquete(string $nombre, array $datos = [], bool $conEnsayo = true, ?Area $area = null): Paquete
    {
        $paquete = Paquete::create($datos + ['id_area' => ($area ?? $this->area)->id, 'descripcion' => $nombre, 'costo_paquete' => 100, 'max_participantes' => 10, 'status' => true]);
        if ($conEnsayo) {
            $paquete->ensayosAptitud()->create(['descripcion' => "EA {$nombre}", 'status' => true]);
        }

        return $paquete;
    }

    private function nombres($respuesta): array
    {
        return $respuesta->viewData('paquetes')->pluck('descripcion')->all();
    }

    public function test_sin_permiso_no_entra(): void
    {
        $this->entrar([])->get('/admin/catalogo')->assertRedirect('/')->assertSessionHas('error');
    }

    public function test_muestra_el_area_elegida_y_busca_en_todas(): void
    {
        $this->paquete('Coombs');
        $this->paquete('Glucosa', area: $this->otraArea);

        $this->assertSame(['Coombs'], $this->nombres($this->ver()));
        $this->assertSame(['Glucosa'], $this->nombres($this->ver(['area' => $this->otraArea->id])));
        $this->assertSame(['Glucosa'], $this->nombres($this->ver(['q' => 'gluc'])));
    }

    public function test_tiene_lo_que_tenian_las_pantallas_anteriores(): void
    {
        $vacio = Programa::create(['descripcion' => 'Sin areas', 'status' => true]);
        $paquete = $this->paquete('Uno');
        $paquete->tiposLaboratorios()->attach(\App\Models\TipoLaboratorio::create(['descripcion' => 'Clinico', 'status' => true])->id);

        $this->ver()
            ->assertSee(route('catalogo.programa.panel', $vacio->id), false)
            ->assertSeeInOrder(['Tipos', 'Uno', 'Clinico']);
    }

    public function test_busca_tambien_por_el_nombre_de_un_ensayo_activo(): void
    {
        $this->paquete('Uno')->ensayosAptitud()->create(['descripcion' => 'Frotis', 'status' => true]);
        $this->paquete('Dos', area: $this->otraArea)->ensayosAptitud()->create(['descripcion' => 'Coombs', 'status' => false]);
        $this->paquete('Frotis apagado', ['status' => false], conEnsayo: false);

        $this->assertSame(['Uno'], $this->nombres($this->ver(['q' => 'frot', 'estado' => 'activos'])));
        $this->assertSame([], $this->nombres($this->ver(['q' => 'coombs'])));
    }

    public function test_filtra_por_estado_y_por_sin_ensayo(): void
    {
        $this->paquete('Activo');
        $this->paquete('Inactivo', ['status' => false]);
        $this->paquete('Vacio', conEnsayo: false, area: $this->otraArea);

        $this->assertSame(['Activo'], $this->nombres($this->ver(['estado' => 'activos'])));
        $this->assertSame(['Inactivo'], $this->nombres($this->ver(['estado' => 'inactivos'])));
        $this->assertSame(['Vacio'], $this->nombres($this->ver(['estado' => 'sin'])));
        $this->ver()->assertSee('Sin ensayo (1)')->assertSee('1 sin ensayo');
    }

    public function test_ordena_pagina_e_ignora_parametros_invalidos(): void
    {
        foreach (range(1, 12) as $i) {
            $this->paquete(sprintf('P%02d', $i), ['costo_paquete' => $i]);
        }

        $this->assertSame('P12', $this->nombres($this->ver(['sort' => 'costo', 'dir' => 'desc']))[0]);
        $this->assertSame(['P11', 'P12'], $this->nombres($this->ver(['page' => 2])));
        $this->assertSame('P01', $this->nombres($this->ver(['sort' => 'id; drop', 'dir' => 'x', 'estado' => 'raro']))[0]);
    }

    public function test_los_inscritos_son_de_la_gestion_y_sin_anuladas(): void
    {
        $paquete = $this->paquete('Coombs');
        $gestion = (string) now()->year;
        foreach ([[1, $gestion, 4], [2, $gestion, 3], [3, '2000', 4]] as [$id, $anio, $estado]) {
            DB::table('inscripcion')->insert(['id' => $id, 'gestion' => $anio, 'status_inscripcion' => $estado]);
            DB::table('detalle_inscripcion')->insert(['id_inscripcion' => $id, 'id_paquete' => $paquete->id]);
        }

        $this->assertSame(1, (int) $this->ver()->viewData('paquetes')->first()->inscritos_count);
    }

    public function test_escapa_los_nombres_y_avisa_lo_que_oculta_un_paquete(): void
    {
        $this->paquete('<script>x</script>', ['max_participantes' => 0]);

        $this->ver()
            ->assertDontSee('<script>x</script>', false)
            ->assertSee('cupo 0, sin tipo de laboratorio');
    }
}
