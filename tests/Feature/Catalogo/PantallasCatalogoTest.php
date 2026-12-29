<?php

namespace Tests\Feature\Catalogo;

use App\Exports\InscripcionesExport;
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

class PantallasCatalogoTest extends TestCase
{
    private Programa $programa;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withSession([\App\Http\Middleware\CatalogoAnterior::SESION => true]);

        Schema::disableForeignKeyConstraints();
        foreach ([
            '2025_07_12_101941_create_tipo_laboratorio_table',
            '2025_07_12_104452_create_programa_table',
            '2025_07_12_104456_create_area_table',
            '2025_07_12_104501_create_paquete_table',
            '2025_07_12_104505_create_ensayo_aptitud_table',
            '2025_07_12_105208_create_responsable_table',
            '2025_07_12_105817_create_inscripcion_ea_table',
            '2025_07_26_095711_paquete_tipo_laboratorio_table',
            '2025_08_15_062840_create_detalle_certificado_table',
        ] as $migracion) {
            Artisan::call('migrate', ['--path' => "database/migrations/{$migracion}.php"]);
        }
        // Solo las columnas que estas pantallas consultan.
        Schema::create('laboratorio', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_usuario')->nullable();
        });
        Schema::create('inscripcion', function (Blueprint $t) {
            $t->id();
            $t->string('gestion');
        });
        Schema::create('detalle_inscripcion', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_inscripcion');
            $t->unsignedBigInteger('id_paquete');
        });

        $this->programa = Programa::create(['descripcion' => 'Programa', 'status' => true]);
        $this->area = Area::create(['id_programa' => $this->programa->id, 'descripcion' => 'Area', 'status' => true]);

        $user = new User();
        $user->forceFill(['id' => 1, 'status' => true]);
        $user->setRelation('permisos', collect([(object) ['clave' => Permiso::ADMIN]]));
        $this->actingAs($user);
    }

    private function formulario(array $cambios = []): array
    {
        return $cambios + ['id_area' => $this->area->id, 'descripcion' => 'Coombs', 'costo_paquete' => 500, 'max_participantes' => 150, 'status' => 1, 'crear_ensayo' => 0];
    }

    private function crear(array $cambios = []): Paquete
    {
        $this->post('/admin/paquete', $this->formulario($cambios))->assertSessionHasNoErrors();

        return Paquete::latest('id')->firstOrFail();
    }

    public function test_el_formulario_no_crea_un_paquete_activo_sin_ensayo(): void
    {
        $this->post('/admin/paquete', $this->formulario())->assertSessionHasErrors('status');

        $this->assertSame(0, Paquete::count());
    }

    public function test_el_formulario_crea_el_ensayo_con_el_mismo_nombre(): void
    {
        $paquete = $this->crear(['crear_ensayo' => 1]);

        $this->assertSame(['Coombs'], $paquete->ensayosAptitud()->pluck('descripcion')->all());
    }

    public function test_inactivo_sin_ensayo_y_luego_se_activa_al_agregarlo(): void
    {
        $paquete = $this->crear(['status' => 0]);
        $this->put("/admin/paquete/{$paquete->id}", $this->formulario())->assertSessionHasErrors('status');

        $this->post('/admin/ensayo_aptitud', ['id_paquete' => $paquete->id, 'descripcion' => 'Coombs', 'status' => 1])
            ->assertSessionHasNoErrors();
        $this->put("/admin/paquete/{$paquete->id}", $this->formulario())->assertSessionHasNoErrors();

        $this->assertTrue((bool) $paquete->fresh()->status);
    }

    public function test_la_pantalla_de_ensayos_no_desactiva_ni_mueve_el_ultimo(): void
    {
        $paquete = $this->crear(['crear_ensayo' => 1]);
        $otro = $this->crear(['status' => 0, 'descripcion' => 'Otro']);
        $ensayo = $paquete->ensayosAptitud()->first();

        foreach ([['status' => 0], ['id_paquete' => $otro->id]] as $cambio) {
            $this->put("/admin/ensayo_aptitud/{$ensayo->id}", $cambio + ['id_paquete' => $paquete->id, 'descripcion' => 'Coombs', 'status' => 1])
                ->assertSessionHasErrors('ensayos');
        }
        $this->assertTrue((bool) $ensayo->fresh()->status);
        $this->assertSame($paquete->id, (int) $ensayo->fresh()->id_paquete);
    }

    public function test_desactivar_area_o_programa_oculta_sus_paquetes(): void
    {
        $this->crear(['crear_ensayo' => 1]);
        $this->assertSame(1, Paquete::inscribible()->count());

        $this->area->update(['status' => false]);
        $this->assertSame(0, Paquete::inscribible()->count());

        $this->area->update(['status' => true]);
        $this->programa->update(['status' => false]);
        $this->assertSame(0, Paquete::inscribible()->count());
    }

    public function test_la_inscripcion_rechaza_un_paquete_no_disponible(): void
    {
        DB::table('laboratorio')->insert(['id' => 1]);
        $paquete = $this->crear(['status' => 0]);

        $this->postJson('/admin/inscripcion/paquetes', [
            'id_lab' => 1,
            'paquetes' => [['id' => $paquete->id, 'descripcion' => 'Coombs', 'costo' => 500]],
        ])->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_el_excel_conserva_los_desactivados_con_inscripciones_sin_pisar_columnas(): void
    {
        $conInscritos = $this->crear(['status' => 0]);
        $this->area = Area::create(['id_programa' => $this->programa->id, 'descripcion' => 'Area 2', 'status' => true]);
        $activo = $this->crear(['crear_ensayo' => 1]);
        $this->crear(['status' => 0, 'descripcion' => 'Sin inscritos']);
        DB::table('inscripcion')->insert(['id' => 1, 'gestion' => (string) now()->year]);
        DB::table('detalle_inscripcion')->insert(['id_inscripcion' => 1, 'id_paquete' => $conInscritos->id]);

        $columnas = (new InscripcionesExport())->headings();

        $this->assertContains("Coombs ({$conInscritos->id})", $columnas);
        $this->assertContains("Coombs ({$activo->id})", $columnas);
        $this->assertNotContains('Sin inscritos', $columnas);
    }
}
