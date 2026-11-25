<x-layouts.panel :titulo="'Vista previa: '.$titulo" modulo="contenido">
    <x-alerta tipo="info" titulo="Vista previa" class="mb-6">
        Así se verá el texto en su vitrina, con los colores de su tienda. No se guardó nada: vuelva a la pestaña del formulario para guardar.
    </x-alerta>
    <article class="tarjeta mx-auto max-w-3xl p-8 sm:p-10">
        <h1 class="text-3xl font-bold tracking-tight text-stone-900">{{ $titulo }}</h1>
        <div class="contenido-pagina mt-8">
            {{-- Salida de RenderizadorMarkdown: todo HTML escrito por el comercio llega escapado. --}}
            {!! $html !!}
        </div>
    </article>
</x-layouts.panel>
