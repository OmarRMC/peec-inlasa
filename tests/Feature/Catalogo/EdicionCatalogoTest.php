<?php

namespace Tests\Feature\Catalogo;

use App\Models\Area;
use App\Models\Paquete;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EdicionCatalogoTest extends TestCase
{
    private Programa $programa;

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
            '2025_07_12_105208_create_responsable_table',
            '2025_07_12_105225_create_detalle_inscripcion_table',
            '2025_07_12_105817_create_inscripcion_ea_table',
            '2025_07_26_095711_paquete_tipo_laboratorio_table',
            '2025_08_15_062840_create_detalle_certificado_table',
        ] as $migracion) {
            Artisan::call('migrate', ['--path' => "database/migrations/{$migracion}.php"]);
        }

        $this->programa = Programa::create(['descripcion' => 'Programa', 'status' => true]);
        $this->area = Area::create(['id_programa' => $this->programa->id, 'descripcion' => 'Area', 'status' => true]);
        $this->entrar([Permiso::ADMIN]);
    }

    private function entrar(array $claves): void
    {
        $user = new User();
        $user->forceFill(['id' => 1, 'status' => true]);
        $user->setRelation('permisos', collect($claves)->map(fn($c) => (object) ['clave' => $c]));
        $this->actingAs($user);
    }

    private function abrirBorrado(): void
    {
        Gate::define(Permiso::DELETE_GESTION_PROGRAMAS, fn(User $u) => true);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + ['id_area' => $this->area->id, 'descripcion' => 'Coombs', 'costo_paquete' => 500, 'max_participantes' => 150, 'status' => 1,
            'ensayos' => [['id' => '', 'descripcion' => 'Coombs', 'status' => 1]]];
    }

    private function paquete(array $cambios = []): Paquete
    {
        $this->postJson('/admin/catalogo/paquete', $this->datos($cambios))->assertOk();

        return Paquete::latest('id')->firstOrFail();
    }

    public function test_crea_edita_y_respeta_las_reglas(): void
    {
        $this->postJson('/admin/catalogo/paquete', $this->datos(['ensayos' => []]))->assertStatus(422)->assertJsonValidationErrors('status');
        $paquete = $this->paquete();
        $ensayo = $paquete->ensayosAptitud()->first();

        $this->putJson("/admin/catalogo/paquete/{$paquete->id}", $this->datos([
            'costo_paquete' => 700,
            'ensayos' => [['id' => $ensayo->id, 'descripcion' => 'Coombs directo', 'status' => 1]],
        ]))->assertOk();
        $this->assertSame(700, (int) $paquete->fresh()->costo_paquete);
        $this->assertSame('Coombs directo', $ensayo->fresh()->descripcion);

        $apagado = ['ensayos' => [['id' => $ensayo->id, 'descripcion' => 'Coombs directo', 'status' => 0]]];
        $this->putJson("/admin/catalogo/paquete/{$paquete->id}", $this->datos($apagado))->assertJsonValidationErrors('status');
        $this->putJson("/admin/catalogo/paquete/{$paquete->id}", $this->datos($apagado + ['status' => 0]))->assertOk();
        $this->patchJson("/admin/catalogo/paquete/{$paquete->id}/estado", ['activo' => 1])->assertStatus(422);
        $this->putJson("/admin/catalogo/paquete/{$paquete->id}", $this->datos(['status' => 0, 'ensayos' => [['id' => $ensayo->id, 'descripcion' => 'Coombs directo', 'status' => 1]]]))->assertOk();
        $this->patchJson("/admin/catalogo/paquete/{$paquete->id}/estado", ['activo' => 1])->assertOk();
    }

    /** Lo que se hacía en los formularios anteriores, hecho desde el catálogo. */
    public function test_edita_desactiva_y_mueve_programas_areas_y_paquetes(): void
    {
        $this->postJson(route('catalogo.programa.store'), ['descripcion' => 'Uno', 'status' => 1])->assertOk();
        $this->postJson(route('catalogo.programa.store'), ['descripcion' => 'Dos', 'status' => 1])->assertOk();
        [$uno, $dos] = [Programa::firstWhere('descripcion', 'Uno'), Programa::firstWhere('descripcion', 'Dos')];
        $this->putJson(route('catalogo.programa.update', $uno->id), ['descripcion' => 'Uno B', 'status' => 0])->assertOk();
        $this->assertSame(['Uno B', false], [$uno->refresh()->descripcion, (bool) $uno->status]);

        $this->postJson(route('catalogo.area.store'), ['id_programa' => $uno->id, 'descripcion' => 'Quimica', 'status' => 1])->assertOk();
        $area = Area::firstWhere('descripcion', 'Quimica');
        $this->putJson(route('catalogo.area.update', $area->id), ['id_programa' => $dos->id, 'descripcion' => 'Quimica B', 'status' => 0])->assertOk();
        $this->assertSame([$dos->id, 'Quimica B', false], [(int) $area->refresh()->id_programa, $area->descripcion, (bool) $area->status]);

        $this->postJson(route('catalogo.paquete.store'), ['id_area' => $area->id, 'descripcion' => 'Glucosa', 'costo_paquete' => 10,
            'max_participantes' => 5, 'status' => 0])->assertOk();
        $paquete = Paquete::firstWhere('descripcion', 'Glucosa');
        $otra = Area::create(['id_programa' => $dos->id, 'descripcion' => 'Otra', 'status' => true]);
        $this->putJson(route('catalogo.paquete.update', $paquete->id), ['id_area' => $otra->id, 'descripcion' => 'Glucosa B',
            'costo_paquete' => 20, 'max_participantes' => 8, 'status' => 0])->assertOk();
        $paquete->refresh();
        $this->assertSame([$otra->id, 'Glucosa B', 20, 8], [(int) $paquete->id_area, $paquete->descripcion, (int) $paquete->costo_paquete, (int) $paquete->max_participantes]);
    }

    public function test_guarda_programa_y_area_sin_nombres_repetidos(): void
    {
        $this->postJson('/admin/catalogo/programa', ['descripcion' => 'Programa', 'status' => 1])->assertJsonValidationErrors('descripcion');
        $this->postJson('/admin/catalogo/area', ['id_programa' => $this->programa->id, 'descripcion' => 'Area', 'status' => 1])->assertJsonValidationErrors('descripcion');
        $this->postJson('/admin/catalogo/area', ['id_programa' => $this->programa->id, 'descripcion' => 'Nueva', 'status' => 1])->assertOk();
        $this->putJson("/admin/catalogo/area/{$this->area->id}", ['id_programa' => $this->programa->id, 'descripcion' => 'Area', 'status' => 0])->assertOk();
        $this->assertFalse((bool) $this->area->fresh()->status);
    }

    public function test_sin_permiso_de_borrado_no_elimina_por_ninguna_via(): void
    {
        $paquete = $this->paquete();
        $this->deleteJson("/admin/catalogo/paquete/{$paquete->id}")->assertForbidden();
        $this->deleteJson("/admin/catalogo/area/{$this->area->id}")->assertForbidden();
        $this->deleteJson("/admin/catalogo/programa/{$this->programa->id}")->assertForbidden();
        $this->assertSame(1, $paquete->ensayosAptitud()->count());
    }

    public function test_gestion_quita_solo_ensayos_sin_historial(): void
    {
        $this->entrar([Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA]);
        $paquete = $this->paquete(['ensayos' => [['id' => '', 'descripcion' => 'Uno', 'status' => 1], ['id' => '', 'descripcion' => 'Dos', 'status' => 1]]]);
        [$uno, $dos] = [$paquete->ensayosAptitud()->firstWhere('descripcion', 'Uno'), $paquete->ensayosAptitud()->firstWhere('descripcion', 'Dos')];
        DB::table('inscripcion_ea')->insert(['id_inscripcion' => 1, 'id_ea' => $uno->id, 'descripcion_ea' => 'Uno']);
        $fila = fn($e) => ['id' => $e->id, 'descripcion' => $e->descripcion, 'status' => 1];
        $guardar = fn(array $filas) => $this->putJson("/admin/catalogo/paquete/{$paquete->id}", $this->datos(['ensayos' => $filas]));

        $this->get(route('catalogo.paquete.panel', $paquete->id))->assertOk()->assertViewHas('quitables', [$dos->id]);
        $guardar([$fila($dos)])->assertStatus(422);
        $this->assertSame(2, $paquete->ensayosAptitud()->count());

        $guardar([$fila($uno)])->assertOk();
        $this->assertSame(['Uno'], $paquete->ensayosAptitud()->pluck('descripcion')->all());
    }

    public function test_con_permiso_elimina_solo_lo_que_no_esta_en_uso(): void
    {
        $this->abrirBorrado();
        $paquete = $this->paquete();
        DB::table('detalle_inscripcion')->insert(['id_inscripcion' => 1, 'id_paquete' => $paquete->id, 'descripcion_paquete' => 'x', 'costo_paquete' => 1]);

        $this->deleteJson("/admin/catalogo/programa/{$this->programa->id}")->assertStatus(422);
        $this->deleteJson("/admin/catalogo/area/{$this->area->id}")->assertStatus(422);
        $this->deleteJson("/admin/catalogo/paquete/{$paquete->id}")->assertStatus(422);

        DB::table('detalle_inscripcion')->delete();
        $this->deleteJson("/admin/catalogo/paquete/{$paquete->id}")->assertOk();
        $this->deleteJson("/admin/catalogo/area/{$this->area->id}")->assertOk();
        $this->deleteJson("/admin/catalogo/programa/{$this->programa->id}")->assertOk();
        $this->assertSame(0, DB::table('ensayo_aptitud')->count());
    }

    public function test_las_pantallas_anteriores_se_encienden_solo_por_url(): void
    {
        $crear = fn(string $url, string $nombre) => $this->post($url, ['descripcion' => $nombre, 'status' => 1]);

        foreach (['programa.index', 'area.index', 'paquete.index', 'ensayo_aptitud.index'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('catalogo.index'));
        }
        $crear('/admin/programa', 'Apagado')->assertRedirect(route('catalogo.index'));

        // Con el flag se enciende y se recuerda en las siguientes peticiones.
        $crear('/admin/programa?catalogo_anterior=1', 'Encendido')->assertRedirect(route('programa.index'));
        $crear('/admin/programa', 'Sigue')->assertRedirect(route('programa.index'));
        $crear('/admin/programa?catalogo_anterior=0', 'Otra vez')->assertRedirect(route('catalogo.index'));

        $this->assertSame(['Encendido', 'Programa', 'Sigue'], Programa::orderBy('descripcion')->pluck('descripcion')->all());
    }

    public function test_los_paneles_se_abren_y_nada_funciona_sin_permiso(): void
    {
        $paquete = $this->paquete();
        $this->get("/admin/catalogo/paquete/panel/{$paquete->id}")->assertOk()->assertSee('Editar paquete')->assertDontSee('>Eliminar<', false);
        $this->get('/admin/catalogo/paquete/panel?id_area=' . $this->area->id)->assertOk()->assertSee('Programa › Area');
        $this->get('/admin/catalogo/area/panel?id_programa=' . $this->programa->id)->assertOk()->assertSee('Nueva área');
        $this->get("/admin/catalogo/programa/panel/{$this->programa->id}")->assertOk()->assertSee('Editar programa');

        $this->entrar([]);
        foreach ([['post', 'programa'], ['post', 'area'], ['post', 'paquete'], ['put', "paquete/{$paquete->id}"], ['patch', "paquete/{$paquete->id}/estado"]] as [$metodo, $ruta]) {
            $this->{$metodo}("/admin/catalogo/{$ruta}", $this->datos(['descripcion' => 'Intruso', 'status' => 0]))->assertRedirect('/');
        }
        $this->assertSame(1, Paquete::count());
        $this->assertTrue((bool) $paquete->fresh()->status);
    }
}
