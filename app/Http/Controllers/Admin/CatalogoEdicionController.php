<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Paquete;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\TipoLaboratorio;
use App\Services\CatalogoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Paneles y cambios de la pantalla de catálogo. Responden JSON o un fragmento HTML. */
class CatalogoEdicionController extends Controller
{
    private const MENSAJES = [
        'required' => 'Requerido',
        'descripcion.unique' => 'Ya existe',
        'max.string' => 'Máximo :max caracteres',
        'integer' => 'Sin decimales',
        'min.numeric' => 'Mínimo :min',
        'max.numeric' => 'Máximo :max',
        'exists' => 'Opción no válida',
    ];

    public function __construct(private CatalogoService $catalogo)
    {
        $this->middleware('canany:' . Permiso::ADMIN . ',' . Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA);
        $this->middleware('can:' . Permiso::DELETE_GESTION_PROGRAMAS)
            ->only(['eliminarPrograma', 'eliminarArea', 'eliminarPaquete']);
    }

    public function panelPrograma(?Programa $programa = null)
    {
        return view('catalogo.panel-nivel', ['tipo' => 'programa', 'registro' => $programa ?? new Programa(['status' => true])]);
    }

    public function panelArea(Request $request, ?Area $area = null)
    {
        $area ??= new Area(['status' => true, 'id_programa' => $request->integer('id_programa')]);

        return view('catalogo.panel-nivel', [
            'tipo' => 'area',
            'registro' => $area,
            'programas' => Programa::orderBy('descripcion')->get(),
        ]);
    }

    public function panelPaquete(Request $request, ?Paquete $paquete = null)
    {
        $paquete ??= new Paquete(['status' => true, 'id_area' => $request->integer('id_area'), 'max_participantes' => 150]);

        return view('catalogo.panel-paquete', [
            'paquete' => $paquete,
            'areas' => Area::with('programa')->orderBy('descripcion')->get(),
            'tipos' => TipoLaboratorio::active()->orderBy('descripcion')->get(),
            'elegidos' => $paquete->exists ? $paquete->tiposLaboratorios()->pluck('tipo_laboratorio.id')->all() : [],
            'ensayos' => $ensayos = $paquete->exists ? $paquete->ensayosAptitud()->orderBy('descripcion')->get() : collect(),
            'quitables' => $ensayos->reject(fn($e) => $this->catalogo->tieneHistorial($e))->pluck('id')->all(),
        ]);
    }

    public function guardarPrograma(Request $request, ?Programa $programa = null)
    {
        $programa ??= new Programa();
        $unico = Rule::unique('programa', 'descripcion')->ignore($programa->id);
        // Solo al crear o renombrar: puede haber nombres repetidos antiguos.
        $reglas = $programa->descripcion === trim((string) $request->descripcion) ? [] : [$unico];
        $datos = $request->validate([
            'descripcion' => ['required', 'string', 'max:70', ...$reglas],
            'status' => 'required|boolean',
        ], self::MENSAJES);

        $programa->fill($datos)->save();

        return $this->listo('Programa guardado.');
    }

    public function guardarArea(Request $request, ?Area $area = null)
    {
        $area ??= new Area();
        $sinCambios = $area->descripcion === trim((string) $request->descripcion)
            && (int) $area->id_programa === (int) $request->id_programa;
        $unico = Rule::unique('area', 'descripcion')->ignore($area->id)->where('id_programa', $request->id_programa);
        $datos = $request->validate([
            'id_programa' => 'required|exists:programa,id',
            'descripcion' => ['required', 'string', 'max:100', ...($sinCambios ? [] : [$unico])],
            'status' => 'required|boolean',
        ], self::MENSAJES);

        $area->fill($datos)->save();

        return $this->listo('Área guardada.', $area->id);
    }

    public function guardarPaquete(Request $request, ?Paquete $paquete = null)
    {
        $sinCambios = $paquete && $paquete->descripcion === trim((string) $request->descripcion)
            && (int) $paquete->id_area === (int) $request->id_area;
        $unico = Rule::unique('paquete', 'descripcion')->ignore($paquete?->id)->where('id_area', $request->id_area);
        $datos = $request->validate([
            'id_area' => 'required|exists:area,id',
            'descripcion' => ['required', 'string', 'max:100', ...($sinCambios ? [] : [$unico])],
            'costo_paquete' => 'required|integer|min:0|max:15000',
            'max_participantes' => 'required|integer|min:0',
            'status' => 'required|boolean',
            'tipos' => 'array',
            'tipos.*' => 'exists:tipo_laboratorio,id',
            'ensayos' => 'array',
            'ensayos.*.id' => 'nullable|integer',
            'ensayos.*.descripcion' => 'nullable|string',
            'ensayos.*.status' => 'boolean',
        ], self::MENSAJES);

        $ensayos = array_values($datos['ensayos'] ?? []);
        unset($datos['ensayos']);
        $datos['tipos'] ??= [];

        // Un ensayo que no llega se elimina; el servicio lo impide si tiene historial.
        $paquete = $this->catalogo->guardarPaquete($paquete, $datos, $ensayos);

        return $this->listo('Paquete guardado.', $paquete->id_area, $paquete->id);
    }

    public function estadoPaquete(Request $request, Paquete $paquete)
    {
        $activo = $request->boolean('activo');
        $this->catalogo->cambiarEstadoPaquete($paquete, $activo);

        return $this->listo($activo ? 'Paquete activado.' : 'Paquete desactivado. No aparece en inscripciones nuevas.', fila: $paquete->id);
    }

    public function eliminarPaquete(Paquete $paquete)
    {
        $this->catalogo->eliminarPaquete($paquete);

        return $this->listo('Paquete eliminado.');
    }

    public function eliminarArea(Area $area)
    {
        $this->catalogo->eliminarArea($area);

        return $this->listo('Área eliminada.');
    }

    public function eliminarPrograma(Programa $programa)
    {
        $this->catalogo->eliminarPrograma($programa);

        return $this->listo('Programa eliminado.');
    }

    private function listo(string $mensaje, ?int $area = null, ?int $fila = null)
    {
        return response()->json([
            'message' => $mensaje,
            'url' => $area ? route('catalogo.index', ['area' => $area]) : null,
            'fila' => $fila,
        ]);
    }
}
