<?php

namespace Tests\Feature\Catalogo;

use App\Models\Area;
use App\Models\Paquete;
use App\Models\Programa;
use App\Services\CatalogoService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CatalogoServiceTest extends TestCase
{
    private CatalogoService $catalogo;

    private Area $area;

    protected function setUp(): void
    {
        parent::setUp();

        // Las tablas de historial referencian otras que aquí no existen.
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

        $this->catalogo = new CatalogoService();
        $programa = Programa::create(['descripcion' => 'Programa', 'status' => true]);
        $this->area = Area::create(['id_programa' => $programa->id, 'descripcion' => 'Area', 'status' => true]);
    }

    private function datos(bool $activo): array
    {
        return ['id_area' => $this->area->id, 'descripcion' => 'Coombs', 'costo_paquete' => 500, 'max_participantes' => 150, 'status' => $activo];
    }

    private function paquete(bool $activo, array $nombres = []): Paquete
    {
        $ensayos = array_map(fn($n) => ['descripcion' => $n, 'status' => true], $nombres);

        return $this->catalogo->guardarPaquete(null, $this->datos($activo), $ensayos);
    }

    private function assertRechaza(string $mensaje, callable $accion): void
    {
        try {
            $accion();
            $this->fail('Se esperaba el rechazo: ' . $mensaje);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($mensaje, $e->getMessage());
        }
    }

    public function test_sin_ensayo_se_guarda_solo_como_inactivo(): void
    {
        $paquete = $this->paquete(false);

        $this->assertFalse((bool) $paquete->fresh()->status);
    }

    public function test_no_se_crea_activo_sin_ensayo_y_no_queda_nada_guardado(): void
    {
        $this->assertRechaza(CatalogoService::SIN_ENSAYO, fn() => $this->paquete(true));

        $this->assertSame(0, Paquete::count());
    }

    public function test_no_se_activa_con_un_ensayo_inactivo(): void
    {
        $paquete = $this->paquete(false);
        $this->catalogo->agregarEnsayo($paquete, 'Coombs', false);

        $this->assertRechaza(CatalogoService::SIN_ENSAYO, fn() => $this->catalogo->cambiarEstadoPaquete($paquete, true));
        $this->assertFalse((bool) $paquete->fresh()->status);
    }

    public function test_se_activa_con_un_ensayo_activo(): void
    {
        $paquete = $this->paquete(false);
        $this->catalogo->agregarEnsayo($paquete, 'Coombs');

        $this->catalogo->cambiarEstadoPaquete($paquete, true);

        $this->assertTrue((bool) $paquete->fresh()->status);
    }

    public function test_un_paquete_activo_no_pierde_su_ultimo_ensayo(): void
    {
        $paquete = $this->paquete(true, ['Coombs']);
        $ensayo = $paquete->ensayosAptitud()->first();

        $this->assertRechaza(CatalogoService::ULTIMO_ENSAYO, fn() => $this->catalogo->cambiarEstadoEnsayo($ensayo, false));
        $this->assertRechaza(CatalogoService::ULTIMO_ENSAYO, fn() => $this->catalogo->quitarEnsayo($ensayo));
        $this->assertRechaza(CatalogoService::SIN_ENSAYO, fn() => $this->catalogo->guardarPaquete($paquete, [], []));
        $this->assertTrue($this->catalogo->tieneEnsayoActivo($paquete));
    }

    public function test_si_el_paquete_esta_inactivo_se_puede_quitar_el_ultimo(): void
    {
        $paquete = $this->paquete(false, ['Coombs']);

        $this->catalogo->quitarEnsayo($paquete->ensayosAptitud()->first());

        $this->assertSame(0, $paquete->ensayosAptitud()->count());
    }

    public static function historial(): array
    {
        return [
            'inscripciones' => ['inscripcion_ea', ['id_inscripcion' => 1, 'descripcion_ea' => 'x']],
            'certificados' => ['detalle_certificado', ['id_certificado' => 1, 'detalle_area' => 'x', 'detalle_ea' => 'x']],
            'responsables' => ['responsable', ['id_usuario' => 1]],
        ];
    }

    #[DataProvider('historial')]
    public function test_un_ensayo_con_historial_no_se_quita(string $tabla, array $fila): void
    {
        $paquete = $this->paquete(true, ['Uno', 'Dos']);
        $ensayo = $paquete->ensayosAptitud()->first();
        DB::table($tabla)->insert($fila + ['id_ea' => $ensayo->id]);

        $this->assertRechaza(CatalogoService::CON_HISTORIAL, fn() => $this->catalogo->quitarEnsayo($ensayo));
        $this->assertSame(2, $paquete->ensayosAptitud()->count());
    }

    public function test_no_admite_nombres_repetidos_nuevos(): void
    {
        $paquete = $this->paquete(true, ['Coombs']);

        $this->assertRechaza('ya tiene un ensayo', fn() => $this->catalogo->agregarEnsayo($paquete, ' COOMBS '));
        $this->assertRechaza('repetido', fn() => $this->paquete(true, ['Uno', 'uno']));
    }

    public function test_los_repetidos_antiguos_se_pueden_seguir_guardando(): void
    {
        $paquete = $this->paquete(true, ['Hormonas']);
        $paquete->ensayosAptitud()->create(['descripcion' => 'Hormonas', 'status' => true]);
        $filas = $paquete->ensayosAptitud()->get(['id', 'descripcion', 'status'])->toArray();

        $this->catalogo->guardarPaquete($paquete, ['costo_paquete' => 900], $filas);

        $this->assertSame(900, (int) $paquete->fresh()->costo_paquete);
        $this->assertSame(2, $paquete->ensayosAptitud()->count());
    }

    public function test_no_acepta_ensayos_de_otro_paquete(): void
    {
        $otro = $this->paquete(false, ['Ajeno']);
        $paquete = $this->paquete(false);
        $ajeno = $otro->ensayosAptitud()->first();

        $this->assertRechaza('no pertenece', fn() => $this->catalogo->guardarPaquete($paquete, [], [['id' => $ajeno->id, 'descripcion' => 'Robado']]));
        $this->assertSame('Ajeno', $ajeno->fresh()->descripcion);
    }
}
