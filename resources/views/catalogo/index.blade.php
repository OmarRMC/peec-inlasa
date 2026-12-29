<x-app-layout>
    <div class="max-w-7xl mx-auto space-y-4">
        <h1 class="text-lg font-bold text-gray-800">Programas y paquetes</h1>
        <div id="catalogo">
            @include('catalogo.contenido')
        </div>
    </div>

    @include('catalogo.estilos')

    <div id="panel-catalogo" class="fixed inset-0 z-50">
        <div class="absolute inset-0 bg-gray-900/40" data-cerrar></div>
        <div role="dialog" aria-modal="true" tabindex="-1"
            class="absolute inset-y-0 right-0 w-full max-w-md overflow-y-auto bg-white shadow-xl p-5"></div>
    </div>

    @push('scripts')
        <script>
            @include('catalogo.script')
        </script>
    @endpush
</x-app-layout>
