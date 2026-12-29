<style>
    /* Panel lateral: entra desde la derecha */
    #panel-catalogo { visibility: hidden; transition: visibility 0s .25s; }
    #panel-catalogo.abierto { visibility: visible; transition: none; }
    #panel-catalogo > [data-cerrar] { opacity: 0; transition: opacity .25s ease; }
    #panel-catalogo > [role="dialog"] { transform: translateX(100%); transition: transform .25s cubic-bezier(.2, .8, .2, 1); }
    #panel-catalogo.abierto > [data-cerrar] { opacity: 1; }
    #panel-catalogo.abierto > [role="dialog"] { transform: none; }

    /* Carga: barra fina y contenido atenuado */
    #catalogo { position: relative; }
    #catalogo section { transition: opacity .2s ease; }
    #catalogo.cargando section { opacity: .55; }
    #catalogo.cargando::before { content: ''; position: absolute; top: -.5rem; left: 0; height: 2px; width: 30%; background: #2563eb; border-radius: 2px; animation: barra 1s ease-in-out infinite; }

    /* Filas */
    #catalogo tbody tr { animation: aparecer .25s ease both; transition: background-color .15s ease; }
    #catalogo tbody tr:nth-child(2) { animation-delay: .02s; }
    #catalogo tbody tr:nth-child(3) { animation-delay: .04s; }
    #catalogo tbody tr:nth-child(4) { animation-delay: .06s; }
    #catalogo tbody tr:nth-child(n+5) { animation-delay: .08s; }
    #catalogo tbody tr[data-id] { cursor: pointer; }
    #catalogo tbody tr[data-id]:hover { background-color: #f8fafc; }
    #catalogo tbody tr.resaltar { animation: resaltar 1.6s ease; }

    /* Celular: cada paquete es una tarjeta, sin desplazamiento lateral */
    @media (max-width: 639px) {
        #catalogo .tabla-paquetes table, #catalogo .tabla-paquetes tbody { display: block; width: 100% !important; }
        #catalogo .tabla-paquetes thead, #catalogo .tabla-paquetes .col-extra { display: none; }
        #catalogo .tabla-paquetes tr { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem 1rem; padding: .75rem; }
        #catalogo .tabla-paquetes td { display: block; padding: 0 !important; border: 0; box-shadow: none; }
        #catalogo .tabla-paquetes .col-nombre, #catalogo .tabla-paquetes td[colspan] { flex-basis: 100%; }
        #catalogo .tabla-paquetes td[data-label]::before { content: attr(data-label) ' '; font-size: .75rem; color: #6b7280; }
        #catalogo .tabla-paquetes td:last-child { margin-left: auto; }
    }

    /* Árbol */
    #catalogo summary { list-style: none; display: flex; align-items: center; gap: .4rem; }
    #catalogo summary::-webkit-details-marker { display: none; }
    #catalogo summary .flecha { transition: transform .2s ease; }
    #catalogo details[open] > summary .flecha { transform: rotate(90deg); }
    #catalogo details[open] > div { animation: aparecer .2s ease both; }
    #catalogo [role="navigation"] a { transition: background-color .15s ease; }

    /* Botones */
    #catalogo a, #catalogo button, #panel-catalogo button { transition: background-color .15s ease, color .15s ease, transform .1s ease; }
    #catalogo button:active, #catalogo a[data-panel]:active, #panel-catalogo button:active { transform: scale(.96); }
    #panel-catalogo button.ocupado { opacity: .7; pointer-events: none; }
    #panel-catalogo button.ocupado::after { content: ''; display: inline-block; width: .8em; height: .8em; margin-left: .5em; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: girar .6s linear infinite; }

    /* Panel de paquete: ensayos numerados, interruptores y fichas */
    .lista-ensayos { counter-reset: ensayo; }
    .ensayo { counter-increment: ensayo; animation: aparecer .2s ease both; transition: border-color .15s ease, background-color .15s ease; }
    .ensayo:focus-within { border-color: #93c5fd; }
    .ensayo:has([data-ensayo-activo]:not(:checked)) { background-color: #f9fafb; }
    .ensayo:has([data-ensayo-activo]:not(:checked)) input:not([type]) { color: #9ca3af; }
    .ensayo-numero::before { content: counter(ensayo); display: flex; align-items: center; justify-content: center; width: 1.5rem; height: 1.5rem; border-radius: 9999px; background: #eff6ff; color: #2563eb; font-size: .75rem; font-weight: 700; }

    #panel-catalogo input.interruptor { appearance: none; width: 2.25rem; height: 1.25rem; padding: 0; border: 0; border-radius: 9999px; background: #d1d5db; cursor: pointer; position: relative; transition: background-color .2s ease; }
    #panel-catalogo input.interruptor::after { content: ''; position: absolute; top: .125rem; left: .125rem; width: 1rem; height: 1rem; border-radius: 9999px; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .2); transition: transform .2s ease; }
    #panel-catalogo input.interruptor:checked { background: #22c55e; }
    #panel-catalogo input.interruptor:checked::after { transform: translateX(1rem); }
    #panel-catalogo input.interruptor:disabled { opacity: .45; cursor: not-allowed; }

    .ficha { cursor: pointer; }
    .ficha span { display: inline-block; padding: .35rem .8rem; border: 1px solid #d1d5db; border-radius: 9999px; font-size: .8125rem; color: #4b5563; transition: background-color .15s ease, border-color .15s ease; }
    .ficha input:checked + span { border-color: #2563eb; background: #eff6ff; color: #1d4ed8; font-weight: 600; }
    .ficha input:checked + span::before { content: ''; display: inline-block; width: .8em; height: .8em; margin-right: .35em; background: currentColor; -webkit-mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='3'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E") center / contain no-repeat; mask: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='3'%3E%3Cpath d='M20 6 9 17l-5-5'/%3E%3C/svg%3E") center / contain no-repeat; }
    .ficha input:focus-visible + span { outline: 2px solid #2563eb; outline-offset: 2px; }

    /* Errores junto al campo */
    #panel-catalogo .con-error:not(.interruptor) { border-color: #ef4444; background-color: #fef2f2; }
    #panel-catalogo .error-campo { margin-top: .2rem; font-size: .75rem; font-weight: 400; color: #dc2626; }
    #panel-catalogo .ensayo .error-campo { order: 9; width: 100%; padding-left: 2rem; margin: 0; }
    .ensayo-numero { display: flex; }

    @keyframes aparecer { from { opacity: 0; transform: translateY(4px); } }
    @keyframes resaltar { 0%, 40% { background-color: #dbeafe; } }
    @keyframes barra { from { left: 0; } 50% { left: 70%; } to { left: 0; } }
    @keyframes girar { to { transform: rotate(360deg); } }

    @media (prefers-reduced-motion: reduce) {
        #catalogo *, #catalogo::before, #panel-catalogo, #panel-catalogo * { animation: none !important; transition: none !important; }
    }
</style>
