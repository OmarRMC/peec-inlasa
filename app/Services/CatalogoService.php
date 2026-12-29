<?php

namespace App\Services;

use App\Models\Area;
use App\Models\EnsayoAptitud;
use App\Models\Paquete;
use App\Models\Programa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas entre paquetes y ensayos de aptitud:
 *  - Un paquete sin ensayo activo solo puede guardarse inactivo.
 *  - Un paquete activo no puede quedarse sin su último ensayo activo.
 *  - Un ensayo con historial no se elimina, solo se desactiva.
 */
class CatalogoService
{
    public const SIN_ENSAYO = 'Falta un ensayo activo.';
    public const ULTIMO_ENSAYO = 'Es el último ensayo activo. Desactiva antes el paquete.';
    public const CON_HISTORIAL = 'Tiene historial. Solo se puede desactivar.';

    /** Tablas que guardan el id de un ensayo en la columna id_ea. */
    private const HISTORIAL = ['inscripcion_ea', 'detalle_certificado', 'responsable'];

    /**
     * Crea o actualiza un paquete junto con sus ensayos.
     *
     * @param  array       $datos    Columnas del paquete; 'tipos' (ids de tipo de laboratorio) es opcional.
     * @param  array|null  $ensayos  Lista completa [['id' => ?, 'descripcion' => , 'status' => ]].
     *                               null deja los ensayos como están.
     */
    public function guardarPaquete(?Paquete $paquete, array $datos, ?array $ensayos = null): Paquete
    {
        return DB::transaction(function () use ($paquete, $datos, $ensayos) {
            $paquete = $paquete ? $this->bloquear($paquete->id) : new Paquete();
            $tipos = $datos['tipos'] ?? null;
            unset($datos['tipos']);

            $paquete->fill($datos);
            $paquete->status = (bool) ($datos['status'] ?? $paquete->status);
            $activar = $paquete->status;
            $paquete->save();

            if ($ensayos !== null) {
                $this->sincronizarEnsayos($paquete, $ensayos);
            }
            if ($activar && !$this->tieneEnsayoActivo($paquete)) {
                $this->rechazar('status', self::SIN_ENSAYO);
            }
            if ($tipos !== null) {
                $paquete->tiposLaboratorios()->sync($tipos);
            }

            return $paquete;
        });
    }

    public function cambiarEstadoPaquete(Paquete $paquete, bool $activo): Paquete
    {
        return $this->guardarPaquete($paquete, ['status' => $activo]);
    }

    public function agregarEnsayo(Paquete $paquete, string $descripcion, bool $activo = true): EnsayoAptitud
    {
        return DB::transaction(function () use ($paquete, $descripcion, $activo) {
            $this->bloquear($paquete->id);
            $descripcion = $this->validarDescripcion($descripcion);
            $this->validarNombreLibre($paquete->id, $descripcion);

            return EnsayoAptitud::create(['id_paquete' => $paquete->id, 'descripcion' => $descripcion, 'status' => $activo]);
        });
    }

    public function cambiarEstadoEnsayo(EnsayoAptitud $ensayo, bool $activo): void
    {
        DB::transaction(function () use ($ensayo, $activo) {
            $paquete = $this->bloquear($ensayo->id_paquete);
            if (!$activo) {
                $this->protegerUltimoActivo($paquete, $ensayo);
            }
            $ensayo->update(['status' => $activo]);
        });
    }

    /** Cambia nombre, estado o paquete de un ensayo existente. */
    public function actualizarEnsayo(EnsayoAptitud $ensayo, int $idPaquete, string $descripcion, bool $activo): void
    {
        DB::transaction(function () use ($ensayo, $idPaquete, $descripcion, $activo) {
            $origen = $this->bloquear($ensayo->id_paquete);
            $mueve = $idPaquete !== (int) $ensayo->id_paquete;
            $descripcion = $this->validarDescripcion($descripcion);

            if ($mueve || !$activo) {
                $this->protegerUltimoActivo($origen, $ensayo);
            }
            if ($mueve) {
                if ($this->tieneHistorial($ensayo)) {
                    $this->rechazar('ensayos', 'El ensayo tiene historial y no se puede mover a otro paquete.');
                }
                $this->bloquear($idPaquete);
            }
            // Solo al mover o renombrar: hay nombres repetidos antiguos.
            if ($mueve || mb_strtolower(trim($ensayo->descripcion)) !== mb_strtolower($descripcion)) {
                $this->validarNombreLibre($idPaquete, $descripcion);
            }

            $ensayo->update(['id_paquete' => $idPaquete, 'descripcion' => $descripcion, 'status' => $activo]);
        });
    }

    public function quitarEnsayo(EnsayoAptitud $ensayo): void
    {
        DB::transaction(function () use ($ensayo) {
            $paquete = $this->bloquear($ensayo->id_paquete);
            $this->protegerUltimoActivo($paquete, $ensayo);
            $this->eliminarSinHistorial($ensayo);
        });
    }

    public function eliminarPaquete(Paquete $paquete): void
    {
        DB::transaction(function () use ($paquete) {
            $paquete = $this->bloquear($paquete->id);
            foreach (['detalle_inscripcion', 'detalle_certificado'] as $tabla) {
                if (DB::table($tabla)->where('id_paquete', $paquete->id)->exists()) {
                    $this->rechazar('eliminar', 'El paquete tiene inscripciones o certificados. Desactívalo en lugar de eliminarlo.');
                }
            }
            $paquete->ensayosAptitud()->get()->each(fn(EnsayoAptitud $ensayo) => $this->eliminarSinHistorial($ensayo));
            $paquete->tiposLaboratorios()->detach();
            $paquete->delete();
        });
    }

    public function eliminarArea(Area $area): void
    {
        if ($area->paquetes()->exists()) {
            $this->rechazar('eliminar', 'El área tiene paquetes. Elimínalos o muévelos primero.');
        }
        $area->delete();
    }

    public function eliminarPrograma(Programa $programa): void
    {
        if ($programa->areas()->exists()) {
            $this->rechazar('eliminar', 'El programa tiene áreas. Elimínalas o muévelas primero.');
        }
        $programa->delete();
    }

    public function tieneEnsayoActivo(Paquete $paquete): bool
    {
        return $paquete->ensayosAptitud()->active()->exists();
    }

    public function tieneHistorial(EnsayoAptitud $ensayo): bool
    {
        foreach (self::HISTORIAL as $tabla) {
            if (DB::table($tabla)->where('id_ea', $ensayo->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    private function sincronizarEnsayos(Paquete $paquete, array $ensayos): void
    {
        $actuales = $paquete->ensayosAptitud()->get()->keyBy('id');
        $conservados = [];
        $nombres = [];

        foreach ($ensayos as $fila) {
            $descripcion = $this->validarDescripcion($fila['descripcion'] ?? '');
            $ensayo = empty($fila['id']) ? new EnsayoAptitud() : $actuales->get($fila['id']);
            if (!$ensayo) {
                $this->rechazar('ensayos', 'Uno de los ensayos no pertenece a este paquete.');
            }

            // Solo se exige nombre único a lo nuevo o renombrado: hay repetidos antiguos.
            $clave = mb_strtolower($descripcion);
            $cambia = !$ensayo->exists || mb_strtolower(trim($ensayo->descripcion)) !== $clave;
            if (isset($nombres[$clave]) && ($cambia || $nombres[$clave])) {
                $this->rechazar('ensayos', "El ensayo «{$descripcion}» está repetido.");
            }
            $nombres[$clave] = ($nombres[$clave] ?? false) || $cambia;

            $ensayo->fill([
                'id_paquete' => $paquete->id,
                'descripcion' => $descripcion,
                'status' => (bool) ($fila['status'] ?? true),
            ])->save();
            $conservados[] = $ensayo->id;
        }

        $actuales->except($conservados)->each(fn(EnsayoAptitud $ensayo) => $this->eliminarSinHistorial($ensayo));
    }

    private function bloquear(int $idPaquete): Paquete
    {
        return Paquete::lockForUpdate()->findOrFail($idPaquete);
    }

    private function protegerUltimoActivo(Paquete $paquete, EnsayoAptitud $ensayo): void
    {
        if ($paquete->status && !$paquete->ensayosAptitud()->active()->whereKeyNot($ensayo->id)->exists()) {
            $this->rechazar('ensayos', self::ULTIMO_ENSAYO);
        }
    }

    private function eliminarSinHistorial(EnsayoAptitud $ensayo): void
    {
        if ($this->tieneHistorial($ensayo)) {
            $this->rechazar('ensayos', self::CON_HISTORIAL);
        }
        $ensayo->delete();
    }

    private function validarDescripcion(string $descripcion): string
    {
        $descripcion = trim($descripcion);
        if ($descripcion === '' || mb_strlen($descripcion) > 100) {
            $this->rechazar('ensayos', 'El nombre del ensayo es obligatorio y no debe exceder 100 caracteres.');
        }

        return $descripcion;
    }

    private function validarNombreLibre(int $idPaquete, string $descripcion): void
    {
        $existe = EnsayoAptitud::where('id_paquete', $idPaquete)->get()
            ->contains(fn($e) => mb_strtolower(trim($e->descripcion)) === mb_strtolower($descripcion));
        if ($existe) {
            $this->rechazar('ensayos', "Este paquete ya tiene un ensayo llamado «{$descripcion}».");
        }
    }

    private function rechazar(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
