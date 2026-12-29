@php
    $esArea = $tipo === 'area';
    $nuevo = !$registro->exists;
    $padre = $esArea ? $programas->firstWhere('id', $registro->id_programa) : null;
    $titulo = ($nuevo ? ($esArea ? 'Nueva ' : 'Nuevo ') : 'Editar ') . ($esArea ? 'área' : 'programa');
    $campo = 'w-full rounded-lg border-gray-300 text-sm';
@endphp
<form data-enviar method="POST"
    action="{{ $nuevo ? route("catalogo.{$tipo}.store") : route("catalogo.{$tipo}.update", $registro->id) }}"
    class="space-y-4">
    @unless ($nuevo)
        <input type="hidden" name="_method" value="PUT">
    @endunless
    <h2 class="text-lg font-semibold">{{ $titulo }}</h2>
    <div data-errores class="hidden rounded-lg bg-red-50 text-red-700 text-sm p-2" role="alert"></div>

    @if ($esArea)
        <div>
            <span class="block text-sm font-semibold mb-1">Programa</span>
            @if ($nuevo && $padre)
                <p class="text-sm text-gray-700">{{ $padre->descripcion }}</p>
                <input type="hidden" name="id_programa" value="{{ $padre->id }}">
            @else
                <select name="id_programa" class="{{ $campo }}" aria-label="Programa" required>
                    @foreach ($programas as $programa)
                        <option value="{{ $programa->id }}" @selected($programa->id === $registro->id_programa)>{{ $programa->descripcion }}</option>
                    @endforeach
                </select>
            @endif
        </div>
    @endif

    <label class="block text-sm font-semibold">Nombre
        <input name="descripcion" value="{{ $registro->descripcion }}" required maxlength="{{ $esArea ? 100 : 70 }}" class="{{ $campo }} mt-1 font-normal">
    </label>

    <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="status" value="0">
        <input type="checkbox" name="status" value="1" @checked($registro->status)> Activo
    </label>

    <div class="flex flex-wrap items-center justify-between gap-2 border-t pt-3">
        <div>
            @if (!$nuevo && Gate::any(\App\Models\Permiso::DELETE_GESTION_PROGRAMAS))
                <button type="button" class="text-sm text-red-600 hover:underline" data-accion="DELETE"
                    data-url="{{ route("catalogo.{$tipo}.destroy", $registro->id) }}"
                    data-confirmar="¿Eliminar «{{ $registro->descripcion }}»? No se puede deshacer.">Eliminar</button>
            @endif
        </div>
        <div class="flex gap-2">
            <button type="button" class="btn-secondary text-sm" data-cerrar>Cancelar</button>
            <button type="submit" class="btn-primary text-sm">Guardar</button>
        </div>
    </div>
</form>
