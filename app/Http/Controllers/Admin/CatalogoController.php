<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Configuracion;
use App\Models\Inscripcion;
use App\Models\Paquete;
use App\Models\Permiso;
use App\Models\Programa;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    private const TAMANOS = [10, 25, 50];

    /** Claves de orden admitidas en la URL y su columna real. */
    private const ORDEN = [
        'nombre' => 'descripcion',
        'costo' => 'costo_paquete',
        'cupo' => 'max_participantes',
        'inscritos' => 'inscritos_count',
        'estado' => 'status',
    ];

    private const ESTADOS = ['todos' => 'Todos', 'activos' => 'Activos', 'inactivos' => 'Inactivos', 'sin' => 'Sin ensayo'];

    public function __construct()
    {
        $this->middleware('canany:' . Permiso::ADMIN . ',' . Permiso::GESTION_PROGRAMAS_AREAS_PAQUETES_EA);
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $estado = (string) $request->query('estado', 'todos');
        $estado = isset(self::ESTADOS[$estado]) ? $estado : 'todos';
        $sort = (string) $request->query('sort', 'nombre');
        $sort = isset(self::ORDEN[$sort]) ? $sort : 'nombre';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $por = (int) $request->query('por', 10);
        $por = in_array($por, self::TAMANOS, true) ? $por : 10;

        $arbol = Programa::with(['areas' => fn($a) => $a->orderBy('descripcion')->withCount([
            'paquetes',
            'paquetes as sin_ensayo_count' => fn($p) => $this->sinEnsayo($p),
        ])])->orderBy('descripcion')->get();

        $area = $arbol->flatMap->areas->firstWhere('id', (int) $request->query('area'))
            ?? $arbol->flatMap->areas->first();

        // La búsqueda y "Sin ensayo" recorren todo el catálogo, no solo el área.
        $global = $q !== '' || $estado === 'sin';
        $gestion = configuracion(Configuracion::GESTION_INSCRIPCION) ?? now()->year;

        $paquetes = Paquete::query()
            ->with(['area.programa', 'ensayosAptitud' => fn($e) => $e->orderBy('descripcion'), 'tiposLaboratorios'])
            ->withCount(['detalleInscripciones as inscritos_count' => fn($d) => $d->whereHas(
                'inscripcion',
                fn($i) => $i->where('gestion', $gestion)->where('status_inscripcion', '!=', Inscripcion::STATUS_ANULADO)
            )])
            ->when(!$global, fn($query) => $query->where('id_area', $area?->id))
            ->when($q !== '', fn($query) => $query->where(fn($w) => $w->where('descripcion', 'like', '%' . $q . '%')
                ->orWhereHas('ensayosAptitud', fn($e) => $e->where('status', true)->where('descripcion', 'like', '%' . $q . '%'))))
            ->when($estado === 'activos', fn($query) => $query->where('status', true))
            ->when($estado === 'inactivos', fn($query) => $query->where('status', false))
            ->when($estado === 'sin', fn($query) => $this->sinEnsayo($query))
            ->orderBy(self::ORDEN[$sort], $dir)
            ->orderBy('descripcion')
            ->orderBy('id')
            ->paginate($por)
            ->withQueryString();

        $datos = compact('arbol', 'area', 'paquetes', 'q', 'estado', 'sort', 'dir', 'global', 'gestion', 'por') + [
            'tamanos' => self::TAMANOS,
            'estados' => self::ESTADOS,
            'sinEnsayo' => $this->sinEnsayo(Paquete::query())->count(),
        ];

        return view($request->ajax() ? 'catalogo.contenido' : 'catalogo.index', $datos);
    }

    private function sinEnsayo($query)
    {
        return $query->whereDoesntHave('ensayosAptitud', fn($e) => $e->where('status', true));
    }
}
