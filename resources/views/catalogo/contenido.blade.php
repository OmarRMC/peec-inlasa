@php
    $filtros = array_filter([
        'area' => $area?->id,
        'q' => $q,
        'estado' => $estado === 'todos' ? null : $estado,
        'por' => $por === 10 ? null : $por,
        'sort' => $sort === 'nombre' ? null : $sort,
        'dir' => $dir === 'asc' ? null : $dir,
    ]);
    $url = fn(array $cambios) => route('catalogo.index', array_filter(array_merge($filtros, $cambios)));
    $volver = route('catalogo.index', $filtros);
    $boton = 'inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-gray-300 bg-white text-sm text-gray-700 hover:bg-indigo-50';
    $lapiz = 'inline-flex items-center justify-center w-7 h-7 rounded-md align-middle text-gray-400 hover:bg-indigo-50 hover:text-indigo-600';
    $columnas = ['nombre' => 'Paquete', 'costo' => 'Costo (Bs)', 'cupo' => 'Cupo', 'inscritos' => 'Inscritos', 'estado' => 'Estado'];
@endphp

<div class="flex flex-col xl:flex-row gap-4 items-start">
    <div role="navigation" aria-label="Programas y áreas" class="w-full xl:w-60 shrink-0 max-h-64 xl:max-h-none overflow-y-auto text-[13px] bg-white rounded-xl border border-gray-200 shadow-sm p-3 space-y-2">
        <div class="flex items-center justify-between">
            <b class="text-sm">Programas</b>
            <a class="inline-flex items-center gap-1.5 rounded-md bg-blue-600 px-2.5 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-blue-500"
                href="{{ route('programa.create') }}" data-panel="{{ route('catalogo.programa.panel') }}">
                <x-catalogo.icono nombre="mas" /> Programa
            </a>
        </div>
        @foreach ($arbol as $programa)
            <details @if (!$area || $programa->id === $area->id_programa) open @endif>
                <summary class="cursor-pointer font-semibold py-1 {{ $programa->status ? '' : 'text-gray-400' }}"><x-catalogo.icono nombre="flecha" class="flecha w-3.5 h-3.5 text-gray-400" />{{ $programa->descripcion }}
                    <a class="{{ $lapiz }} float-right -my-1" title="Editar programa" aria-label="Editar programa {{ $programa->descripcion }}"
                        href="{{ route('programa.edit', $programa->id) }}" data-panel="{{ route('catalogo.programa.panel', $programa->id) }}"><x-catalogo.icono nombre="lapiz" class="w-3.5 h-3.5" /></a>
                </summary>
                <div class="pl-3 space-y-0.5">
                    @foreach ($programa->areas as $item)
                        @php $elegida = !$global && $area?->id === $item->id; @endphp
                        <a data-catalogo href="{{ route('catalogo.index', ['area' => $item->id]) }}"
                            @if ($elegida) aria-current="true" @endif
                            class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 {{ $elegida ? 'bg-indigo-100' : 'hover:bg-indigo-50' }}">
                            <span class="{{ $item->status ? '' : 'text-gray-400' }}">{{ $item->descripcion }}</span>
                            @if ($item->sin_ensayo_count)
                                <span class="text-xs font-semibold text-amber-700" title="{{ $item->sin_ensayo_count }} sin ensayo">{{ $item->sin_ensayo_count }} <x-catalogo.icono nombre="alerta" class="w-3.5 h-3.5" /><span class="sr-only">{{ $item->sin_ensayo_count }} sin ensayo</span></span>
                            @else
                                <span class="text-xs text-gray-400">{{ $item->paquetes_count }}</span>
                            @endif
                        </a>
                    @endforeach
                    <a class="mt-1 flex items-center justify-center gap-1.5 rounded-lg border border-dashed border-blue-300 py-1.5 text-xs font-semibold text-blue-600 hover:border-blue-500 hover:bg-blue-50"
                        href="{{ route('area.create', ['id_programa' => $programa->id, 'back_url' => $volver]) }}"
                        data-panel="{{ route('catalogo.area.panel', ['id_programa' => $programa->id]) }}">
                        <x-catalogo.icono nombre="mas" /> Área
                    </a>
                </div>
            </details>
        @endforeach
    </div>

    <section class="flex-1 min-w-0 w-full space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-semibold">
                @if ($q !== '')
                    Resultados
                @elseif ($estado === 'sin')
                    Paquetes sin ensayo
                @elseif ($area)
                    <span>{{ $arbol->firstWhere('id', $area->id_programa)?->descripcion }}</span>
                    › <span>{{ $area->descripcion }}</span>
                    <a class="{{ $lapiz }}" title="Editar área" aria-label="Editar área" href="{{ route('area.edit', ['area' => $area->id, 'back_url' => $volver]) }}"
                        data-panel="{{ route('catalogo.area.panel', $area->id) }}"><x-catalogo.icono nombre="lapiz" /></a>
                @endif
            </h2>
            <div class="flex flex-wrap gap-2">
            @if ($area)
                <a class="btn-primary text-sm" href="{{ route('paquete.create', ['id_area' => $area->id, 'back_url' => $volver]) }}"
                    data-panel="{{ route('catalogo.paquete.panel', ['id_area' => $area->id]) }}">
                    <x-catalogo.icono nombre="mas-circulo" class="mr-1" /> Nuevo paquete</a>
            @endif
            </div>
        </div>

        <form action="{{ route('catalogo.index') }}" method="GET" role="search" class="flex justify-between items-center flex-wrap gap-4">
            @foreach (collect($filtros)->except(['q', 'por', 'estado']) as $clave => $valor)
                <input type="hidden" name="{{ $clave }}" value="{{ $valor }}">
            @endforeach
            <label class="flex items-center gap-2 text-sm text-gray-700">
                Mostrar
                <select name="por" data-filtro class="border-gray-300 rounded-md shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                    @foreach ($tamanos as $tamano)
                        <option value="{{ $tamano }}" @selected($por === $tamano)>{{ $tamano }}</option>
                    @endforeach
                </select>
                registros
            </label>
            <div class="flex flex-wrap items-center gap-2 justify-end w-full sm:w-auto">
                <select name="estado" data-filtro aria-label="Estado"
                    class="w-full sm:w-auto border-gray-300 rounded-md shadow-sm text-sm focus:ring-blue-500 focus:border-blue-500">
                    @foreach ($estados as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($estado === $clave)>{{ $nombre }}{{ $clave === 'sin' && $sinEnsayo ? " ({$sinEnsayo})" : '' }}</option>
                    @endforeach
                </select>
                <div class="relative flex-1 min-w-0 sm:flex-none sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-500"><x-catalogo.icono nombre="buscar" /></span>
                    <input type="search" id="buscar-catalogo" name="q" value="{{ $q }}" autocomplete="off" aria-label="Buscar por paquete o ensayo"
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-500 focus:border-blue-500 text-sm"
                        placeholder="Paquete o ensayo...">
                </div>
                <button type="submit" aria-label="Buscar" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-500 transition shadow text-sm">
                    <x-catalogo.icono nombre="buscar" />
                </button>
            </div>
        </form>

        <div class="tabla-paquetes overflow-x-auto bg-white rounded-lg shadow">
            <table class="dataTable min-w-full divide-y divide-gray-200 text-sm text-gray-800">
                <thead class="bg-gray-100">
                    <tr>
                        @if ($verIds ?? false)
                            <th class="px-4 py-2 text-left">ID</th>
                        @endif
                        @foreach ($columnas as $clave => $nombre)
                            @php $activa = $sort === $clave; @endphp
                            <th class="px-4 py-2 text-left dt-orderable-asc dt-orderable-desc {{ $activa ? "dt-ordering-{$dir}" : '' }}"
                                @if ($activa) aria-sort="{{ $dir === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                <a data-catalogo class="flex items-center justify-between gap-3"
                                    href="{{ $url(['sort' => $clave === 'nombre' ? null : $clave, 'dir' => $activa && $dir === 'asc' ? 'desc' : null]) }}">
                                    <span>{{ $nombre }}</span>
                                    <span class="dt-column-order" aria-hidden="true"></span>
                                </a>
                            </th>
                            @if ($clave === 'nombre')
                                <th class="px-4 py-2 text-left">Tipos</th>
                            @endif
                        @endforeach
                        <th class="px-4 py-2 text-left">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse ($paquetes as $paquete)
                        @php
                            $activos = $paquete->ensayosAptitud->where('status', true);
                            $avisos = implode(', ', array_filter([
                                !$paquete->max_participantes ? 'cupo 0' : null,
                                $paquete->tiposLaboratorios->isEmpty() ? 'sin tipo de laboratorio' : null,
                                !$paquete->area?->status || !$paquete->area?->programa?->status ? 'área o programa inactivo' : null,
                            ]));
                        @endphp
                        <tr data-id="{{ $paquete->id }}">
                            @if ($verIds ?? false)
                                <td class="px-4 py-2 text-gray-500 col-extra">{{ $paquete->id }}</td>
                            @endif
                            <td class="px-4 py-2 col-nombre">
                                <span class="{{ $paquete->status ? '' : 'text-gray-400' }}">{{ $paquete->descripcion }}</span>
                                @if ($avisos)
                                    <span class="text-amber-500 ml-1" title="No aparece en inscripciones: {{ $avisos }}"><x-catalogo.icono nombre="alerta" class="w-3.5 h-3.5" /><span class="sr-only">{{ $avisos }}</span></span>
                                @endif
                                @if ($global)
                                    <div class="text-xs text-gray-500">{{ $paquete->area?->programa?->descripcion }} › {{ $paquete->area?->descripcion }}</div>
                                @endif
                                @if ($activos->isEmpty())
                                    <div class="text-xs font-semibold text-red-600">Sin ensayo</div>
                                @elseif ($activos->count() > 1 || $activos->first()->descripcion !== $paquete->descripcion)
                                    {{-- El ensayo que solo repite el nombre del paquete no se muestra. --}}
                                    <div class="text-xs text-gray-500">{{ $activos->pluck('descripcion')->implode(' · ') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-2 text-xs text-gray-600 col-extra">
                                @forelse ($paquete->tiposLaboratorios as $tipo)
                                    <div>{{ $tipo->descripcion }}</div>
                                @empty
                                    <span class="text-gray-400">Ninguno</span>
                                @endforelse
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap" data-label="Bs">{{ $paquete->costo_paquete }}</td>
                            <td class="px-4 py-2" data-label="Cupo">{{ $paquete->max_participantes }}</td>
                            <td class="px-4 py-2" data-label="Inscritos" title="Gestión {{ $gestion }}">{{ $paquete->inscritos_count }}</td>
                            <td class="px-4 py-2">
                                <button type="button" title="{{ $paquete->status ? 'Desactivar' : 'Activar' }}" data-accion="PATCH"
                                    data-url="{{ route('catalogo.paquete.estado', $paquete->id) }}"
                                    data-datos='{"activo":{{ $paquete->status ? 0 : 1 }}}'
                                    class="inline-block px-2 py-1 text-xs font-semibold rounded-full text-white {{ $paquete->status ? 'bg-green-500' : 'bg-red-500' }}">{{ $paquete->status ? 'Activo' : 'Inactivo' }}</button>
                            </td>
                            <td class="px-4 py-2">
                                <div class="flex space-x-1">
                                    <a class="inline-flex items-center justify-center w-8 h-8 bg-indigo-100 hover:bg-indigo-200 text-indigo-700 rounded-md shadow-sm" title="Editar" aria-label="Editar"
                                        href="{{ route('paquete.edit', ['paquete' => $paquete->id, 'back_url' => $volver]) }}"
                                        data-panel="{{ route('catalogo.paquete.panel', $paquete->id) }}"><x-catalogo.icono nombre="editar" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($verIds ?? false) ? 8 : 7 }}" class="px-4 py-6 text-center text-gray-500">No se encontraron registros</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php
            $actual = $paquetes->currentPage();
            $ultima = $paquetes->lastPage();
            $desde = max(1, min($actual - 2, $ultima - 3));
            $botones = [['Primero', 1, $actual === 1], ['‹', $actual - 1, $actual === 1]];
            foreach (range($desde, min($ultima, $desde + 3)) as $n) {
                $botones[] = [$n, $n, false];
            }
            array_push($botones, ['›', $actual + 1, $actual >= $ultima], ['Último', $ultima, $actual >= $ultima]);
        @endphp
        <nav class="flex flex-col items-center gap-2 pt-3 text-sm" aria-label="Páginas">
            <span class="text-gray-600">Mostrando del <b>{{ $paquetes->firstItem() ?? 0 }}</b> al <b>{{ $paquetes->lastItem() ?? 0 }}</b> de <b>{{ $paquetes->total() }}</b> registros</span>
            <div class="flex justify-center flex-wrap gap-1">
                @foreach ($botones as [$texto, $pagina, $apagado])
                    @if ($apagado)
                        <span class="px-3 py-1 rounded-md border bg-gray-100 text-gray-400 border-gray-200 opacity-50">{{ $texto }}</span>
                    @else
                        <a data-catalogo href="{{ $paquetes->url($pagina) }}"
                            class="px-3 py-1 rounded-md border transition {{ $texto === $actual ? 'bg-blue-600 text-white border-blue-600 shadow' : 'bg-white text-blue-700 border-gray-300 hover:bg-blue-50' }}">{{ $texto }}</a>
                    @endif
                @endforeach
            </div>
        </nav>
    </section>
</div>
