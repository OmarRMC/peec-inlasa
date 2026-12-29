@props(['nombre'])
@php
    // Trazos sobre una cuadrícula de 24x24; heredan el color del texto.
    $trazos = [
        'mas' => '<path d="M5 12h14M12 5v14"/>',
        'mas-circulo' => '<circle cx="12" cy="12" r="10"/><path d="M8 12h8M12 8v8"/>',
        'alerta' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4M12 17h.01"/>',
        'lapiz' => '<path d="M21.174 6.812a1 1 0 0 0-3.986-3.987L3.842 16.174a2 2 0 0 0-.5.83l-1.321 4.352a.5.5 0 0 0 .623.622l4.353-1.32a2 2 0 0 0 .83-.497z"/><path d="m15 5 4 4"/>',
        'editar' => '<path d="M12 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.375 2.625a1 1 0 0 1 3 3l-9.013 9.014a2 2 0 0 1-.853.505l-2.873.84a.5.5 0 0 1-.62-.62l.84-2.873a2 2 0 0 1 .506-.852z"/>',
        'buscar' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'basura' => '<path d="M3 6h18M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2M10 11v6M14 11v6"/>',
        'flecha' => '<path d="m9 18 6-6-6-6"/>',
    ];
    // Un solo tamaño (16px); quien necesite otro lo indica con w-* y h-*.
    $clases = $attributes->get('class', '');
    $tamano = str_contains($clases, 'w-') ? '' : 'w-4 h-4';
@endphp
<svg {{ $attributes->merge(['class' => "inline-block shrink-0 align-[-0.2em] {$tamano}"]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">{!! $trazos[$nombre] !!}</svg>
