@php
    $nuevo = !$paquete->exists;
    $areaActual = $areas->firstWhere('id', $paquete->id_area);
    $puedeEliminar = Gate::any(\App\Models\Permiso::DELETE_GESTION_PROGRAMAS);
    $campo = 'w-full rounded-lg border-gray-300 text-sm';
    $titulo = 'text-xs font-bold uppercase tracking-wide text-gray-500';
    $rutaArea = fn($a) => $a->programa?->descripcion . ' › ' . $a->descripcion . ($a->status ? '' : ' (inactiva)');
    // Al crear se propone un ensayo que copia el nombre del paquete.
    $filas = $nuevo ? [['id' => null, 'descripcion' => '', 'status' => true, 'copia' => true]]
        : $ensayos->map(fn($e) => ['id' => $e->id, 'descripcion' => $e->descripcion, 'status' => $e->status, 'copia' => false])->all();
@endphp
<form data-enviar method="POST"
    action="{{ $nuevo ? route('catalogo.paquete.store') : route('catalogo.paquete.update', $paquete->id) }}" class="space-y-5">
    @unless ($nuevo)
        <input type="hidden" name="_method" value="PUT">
    @endunless
    <div class="flex items-center justify-between gap-2">
        <h2 class="text-lg font-semibold">{{ $nuevo ? 'Nuevo paquete' : 'Editar paquete' }}</h2>
    </div>
    <div data-errores class="hidden rounded-lg bg-red-50 text-red-700 text-sm p-2" role="alert"></div>

    <section class="space-y-3">
        <div>
            <span class="block text-sm font-semibold mb-1">Área</span>
            @if ($nuevo && $areaActual)
                <p class="text-sm text-gray-700">{{ $rutaArea($areaActual) }}</p>
                <input type="hidden" name="id_area" value="{{ $areaActual->id }}">
            @else
                <select name="id_area" class="{{ $campo }}" aria-label="Área" required>
                    @if (!$areaActual)
                        <option value="">Elige un área</option>
                    @endif
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}" @selected($area->id === $paquete->id_area)>{{ $rutaArea($area) }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <label class="block text-sm font-semibold">Nombre
            <input name="descripcion" data-nombre value="{{ $paquete->descripcion }}" required maxlength="100" class="{{ $campo }} mt-1 font-normal">
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="block text-sm font-semibold">Costo (Bs)
                <input type="number" name="costo_paquete" min="0" max="15000" step="1" required value="{{ $paquete->costo_paquete }}" class="{{ $campo }} mt-1 font-normal">
            </label>
            <label class="block text-sm font-semibold">Cupo
                <input type="number" name="max_participantes" min="0" step="1" required value="{{ $paquete->max_participantes }}" class="{{ $campo }} mt-1 font-normal">
            </label>
        </div>
    </section>

    <section class="space-y-2 border-t pt-4">
        <h3 class="{{ $titulo }}">Tipos de laboratorio</h3>
        <div class="flex flex-wrap gap-2">
            @foreach ($tipos as $tipo)
                <label class="ficha">
                    <input type="checkbox" name="tipos[]" value="{{ $tipo->id }}" class="sr-only" @checked(in_array($tipo->id, $elegidos))>
                    <span>{{ $tipo->descripcion }}</span>
                </label>
            @endforeach
        </div>
    </section>

    <section class="space-y-2 border-t pt-4">
        <div class="flex items-center justify-between gap-2">
            <h3 class="{{ $titulo }}">Ensayos</h3>
            <span class="text-xs text-gray-500" data-resumen-ensayos></span>
        </div>
        <div data-ensayos class="lista-ensayos space-y-2">
            @foreach ($filas as $i => $fila)
                @include('catalogo.fila-ensayo', ['quitar' => !$fila['id'] || in_array($fila['id'], $quitables)])
            @endforeach
        </div>
        <template data-fila-ensayo>
            @include('catalogo.fila-ensayo', ['i' => '__i__', 'fila' => ['id' => null, 'descripcion' => '', 'status' => true, 'copia' => false], 'quitar' => true])
        </template>
        <button type="button" data-agregar-fila
            class="flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-blue-300 py-2 text-xs font-semibold text-blue-600 hover:border-blue-500 hover:bg-blue-50">
            <x-catalogo.icono nombre="mas" /> Agregar ensayo
        </button>
    </section>

    <section class="border-t pt-4">
        <input type="hidden" name="status" value="0">
        <label class="flex items-center justify-between gap-3 text-sm font-semibold">
            Paquete activo
            <input type="checkbox" role="switch" name="status" value="1" class="interruptor" data-paquete-activo @checked($paquete->status)>
        </label>
        <p data-sin-ensayo class="hidden mt-1 text-xs text-amber-700">Falta un ensayo activo</p>
        <p data-oculto class="hidden mt-1 text-xs text-amber-700"></p>
    </section>

    <div class="sticky -bottom-5 -mx-5 -mb-5 flex items-center justify-between gap-2 border-t bg-white px-5 py-3">
        <div>
            @if (!$nuevo && $puedeEliminar)
                <button type="button" class="text-sm text-red-600 hover:underline" data-accion="DELETE"
                    data-url="{{ route('catalogo.paquete.destroy', $paquete->id) }}"
                    data-desactivar="{{ route('catalogo.paquete.estado', $paquete->id) }}"
                    data-confirmar="¿Eliminar «{{ $paquete->descripcion }}»? No se puede deshacer.">Eliminar</button>
            @endif
        </div>
        <div class="flex gap-2">
            <button type="button" class="btn-secondary text-sm" data-cerrar>Cancelar</button>
            <button type="submit" class="btn-primary text-sm">Guardar</button>
        </div>
    </div>
</form>
