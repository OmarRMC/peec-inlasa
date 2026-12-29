<div class="ensayo flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 bg-white p-2" data-ensayo>
    <span class="ensayo-numero" aria-hidden="true"></span>
    <input type="hidden" name="ensayos[{{ $i }}][id]" value="{{ $fila['id'] }}">
    <input name="ensayos[{{ $i }}][descripcion]" value="{{ $fila['descripcion'] }}" maxlength="100" required
        aria-label="Nombre del ensayo" placeholder="Nombre del ensayo"
        class="flex-1 min-w-0 rounded-md border-gray-300 text-sm" @if ($fila['copia']) data-copia @endif>
    <input type="hidden" name="ensayos[{{ $i }}][status]" value="0">
    <label class="flex items-center h-8" title="Ensayo activo">
        <input type="checkbox" role="switch" name="ensayos[{{ $i }}][status]" value="1" class="interruptor" aria-label="Ensayo activo" data-ensayo-activo @checked($fila['status'])>
    </label>
    {{-- El hueco se reserva siempre para que los interruptores queden en columna. --}}
    <span class="flex w-8 h-8 shrink-0">
        @if ($quitar)
            <button type="button" class="flex w-8 h-8 items-center justify-center rounded-md text-gray-400 hover:bg-red-50 hover:text-red-600" title="Quitar ensayo" aria-label="Quitar ensayo" data-quitar-fila>
                <x-catalogo.icono nombre="basura" />
            </button>
        @endif
    </span>
</div>
