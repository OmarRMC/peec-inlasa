<?php

namespace App\Console\Commands;

use App\Models\EnsayoAptitud;
use App\Models\Inscripcion;
use App\Models\InscripcionEA;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Completa los registros de inscripcion_ea de las inscripciones hechas cuando
 * el paquete todavía no tenía ensayo de aptitud.
 *
 * Simular:  php artisan app:completar-ensayos-inscripcion 2026
 * Guardar:  php artisan app:completar-ensayos-inscripcion 2026 --aplicar
 */
class CompletarEnsayosInscripcion extends Command
{
    protected $signature = 'app:completar-ensayos-inscripcion
        {gestion : Gestión de las inscripciones, ej. 2026}
        {--paquetes= : IDs de paquete separados por coma (por defecto todos)}
        {--aplicar : Guarda los registros. Sin esta opción solo simula}';

    protected $description = 'Completa inscripcion_ea en inscripciones cuyos paquetes no tenían ensayo de aptitud';

    public function handle(): int
    {
        $gestion = $this->argument('gestion');
        $paquetes = array_filter(array_map('intval', explode(',', (string) $this->option('paquetes'))));

        if (!ctype_digit($gestion)) {
            $this->error('La gestión debe ser un año, ej. 2026.');
            return self::FAILURE;
        }
        if ($this->option('paquetes') !== null && empty($paquetes)) {
            $this->error('--paquetes no contiene IDs válidos.');
            return self::FAILURE;
        }

        $inscripciones = Inscripcion::with(['laboratorio', 'detalleInscripciones', 'ensayos'])
            ->where('gestion', $gestion)
            ->where('status_inscripcion', '!=', Inscripcion::STATUS_ANULADO)
            ->orderBy('id')
            ->get();

        $ensayosPorPaquete = EnsayoAptitud::orderBy('id')->get()->groupBy('id_paquete');

        $pendientes = [];
        $sinEnsayo = [];

        foreach ($inscripciones as $inscripcion) {
            $registrados = $inscripcion->ensayos->pluck('id_ea');

            foreach ($inscripcion->detalleInscripciones->unique('id_paquete') as $detalle) {
                if (!$detalle->id_paquete || ($paquetes && !in_array((int) $detalle->id_paquete, $paquetes))) {
                    continue;
                }

                $ensayos = $ensayosPorPaquete->get($detalle->id_paquete, collect());

                // Si ya tiene algún ensayo de este paquete, no hay nada que completar
                if ($registrados->intersect($ensayos->pluck('id'))->isNotEmpty()) {
                    continue;
                }

                $fila = [
                    'inscripcion' => $inscripcion->id,
                    'lab' => trim(($inscripcion->laboratorio->cod_lab ?? '-') . ' ' . ($inscripcion->laboratorio->nombre_lab ?? '')),
                    'paquete' => $detalle->id_paquete . ' ' . $detalle->descripcion_paquete,
                ];

                $activos = $ensayos->where('status', true);
                if ($activos->isEmpty()) {
                    $sinEnsayo[] = $fila;
                    continue;
                }

                foreach ($activos as $ensayo) {
                    // Con un solo ensayo se usa el nombre que tenía el paquete al inscribirse
                    $descripcion = $activos->count() === 1
                        ? $detalle->descripcion_paquete
                        : $ensayo->descripcion;

                    $pendientes[] = $fila + ['id_ea' => $ensayo->id, 'ensayo' => $descripcion];
                }
            }
        }

        if ($sinEnsayo) {
            $this->warn('Saltados, el paquete no tiene ensayo de aptitud activo:');
            $this->table(['Inscripción', 'Laboratorio', 'Paquete'], $sinEnsayo);
        }

        if ($pendientes) {
            $this->info('Registros por crear:');
            $this->table(['Inscripción', 'Laboratorio', 'Paquete', 'ID ensayo', 'Nombre del ensayo'], $pendientes);
        }

        $this->line("Gestión {$gestion}: " . count($pendientes) . ' por crear, ' . count($sinEnsayo) . ' saltados.');

        if (!$this->option('aplicar')) {
            $this->comment('Simulación: no se guardó nada. Use --aplicar para guardar.');
            return self::SUCCESS;
        }

        if (!$pendientes) {
            return self::SUCCESS;
        }

        $creados = DB::transaction(function () use ($pendientes) {
            return collect($pendientes)->map(fn($p) => InscripcionEA::create([
                'id_inscripcion' => $p['inscripcion'],
                'id_ea' => $p['id_ea'],
                'descripcion_ea' => $p['ensayo'],
            ])->id)->all();
        });

        Log::info('inscripcion_ea.completados', ['gestion' => $gestion, 'ids' => $creados]);
        $this->info(count($creados) . ' registros guardados. IDs (para revertir): ' . implode(',', $creados));

        return self::SUCCESS;
    }
}
