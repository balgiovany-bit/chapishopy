<x-layouts.base :titulo="'Vista previa: '.$titulo" modulo="contenido" class="bg-white text-stone-900">
    <main id="contenido" class="px-5 py-6">
        <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $titulo }}</h1>
        @if ($html === '')
            <p class="mt-6 text-sm text-stone-500">Escriba el contenido y aquí verá cómo queda.</p>
        @else
            <div class="contenido-pagina mt-6">
                {{-- Salida de RenderizadorMarkdown: todo HTML escrito por el comercio llega escapado. --}}
                {!! $html !!}
            </div>
        @endif
    </main>
</x-layouts.base>
