<?php

namespace App\Console\Commands;

use App\Models\Inscripcion;
use App\Models\Paquete;
use App\Services\CatalogoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Regulariza los paquetes activos que no tienen ningún ensayo activo:
 *  - con inscripciones: se les crea un ensayo con el nombre del paquete;
 *  - sin inscripciones: se desactivan;
 *  - con ensayos, pero todos inactivos, y con inscripciones: se revisan a mano.
 *
 * Simular:  php artisan catalogo:regularizar
 * Guardar:  php artisan catalogo:regularizar --aplicar
 */
class RegularizarCatalogo extends Command
{
    private const CREAR = 'Crear ensayo';
    private const DESACTIVAR = 'Desactivar paquete';
    private const REVISAR = 'Revisar a mano';

    protected $signature = 'catalogo:regularizar
        {--aplicar : Guarda los cambios. Sin esta opción solo simula}';

    protected $description = 'Regulariza los paquetes activos sin ensayo de aptitud';

    public function handle(CatalogoService $catalogo): int
    {
        $paquetes = Paquete::active()
            ->with('area.programa')
            ->withCount([
                'ensayosAptitud',
                'detalleInscripciones as inscritos_count' => fn($d) => $d->whereHas(
                    'inscripcion',
                    fn($i) => $i->where('status_inscripcion', '!=', Inscripcion::STATUS_ANULADO)
                ),
            ])
            ->whereDoesntHave('ensayosAptitud', fn($e) => $e->where('status', true))
            ->orderBy('id')
            ->get();

        if ($paquetes->isEmpty()) {
            $this->info('No hay paquetes activos sin ensayo.');
            return self::SUCCESS;
        }

        $plan = $paquetes->mapWithKeys(fn(Paquete $p) => [$p->id => match (true) {
            !$p->inscritos_count => self::DESACTIVAR,
            $p->ensayos_aptitud_count > 0 => self::REVISAR,
            default => self::CREAR,
        }]);

        $this->table(['ID', 'Programa', 'Área', 'Paquete', 'Inscripciones', 'Acción'], $paquetes->map(fn(Paquete $p) => [
            $p->id,
            $p->area?->programa?->descripcion,
            $p->area?->descripcion,
            $p->descripcion,
            $p->inscritos_count,
            $plan[$p->id],
        ])->all());

        $conteo = $plan->countBy();
        $this->line(collect([self::CREAR, self::DESACTIVAR, self::REVISAR])
            ->map(fn($accion) => "{$accion}: " . $conteo->get($accion, 0))->implode('. ') . '.');

        if (!$this->option('aplicar')) {
            $this->comment('Simulación: no se guardó nada. Use --aplicar para guardar.');
            return self::SUCCESS;
        }

        $hecho = DB::transaction(function () use ($paquetes, $plan, $catalogo) {
            $hecho = ['ensayos' => [], 'desactivados' => []];
            foreach ($paquetes as $paquete) {
                if ($plan[$paquete->id] === self::CREAR) {
                    $hecho['ensayos'][] = $catalogo->agregarEnsayo($paquete, $paquete->descripcion)->id;
                } elseif ($plan[$paquete->id] === self::DESACTIVAR) {
                    $catalogo->cambiarEstadoPaquete($paquete, false);
                    $hecho['desactivados'][] = $paquete->id;
                }
            }

            return $hecho;
        });

        Log::info('catalogo.regularizado', $hecho);
        $this->info('Guardado. Para revertir:');
        $this->line('  Ensayos creados (id): ' . (implode(',', $hecho['ensayos']) ?: 'ninguno'));
        $this->line('  Paquetes desactivados (id): ' . (implode(',', $hecho['desactivados']) ?: 'ninguno'));
        if ($hecho['ensayos']) {
            $this->comment('Las inscripciones anteriores aún no tienen esos ensayos. Simule con: php artisan app:completar-ensayos-inscripcion <gestión>');
        }

        return self::SUCCESS;
    }
}
