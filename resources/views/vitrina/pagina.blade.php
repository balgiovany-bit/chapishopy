<x-layouts.vitrina :titulo="$pagina->meta_titulo ?: $pagina->titulo" :descripcion="$pagina->meta_descripcion"
    :canonica="route('vitrina.pagina', ['pagina' => $pagina->slug])">
    <article class="mx-auto max-w-3xl px-5 sm:px-8">
        <h1 class="{{ $tema->plantilla->value === 'minimalista' ? 'text-center font-titulos text-4xl' : 'text-3xl font-bold tracking-tight sm:text-4xl' }} text-stone-900">{{ $pagina->titulo }}</h1>
        <div class="contenido-pagina mt-8">
            {{--
                Única salida sin escapar de la vitrina, autorizada por CLAUDE.md §6:
                es la salida de RenderizadorMarkdown, que escapa todo HTML escrito
                por el comercio y bloquea los enlaces inseguros.
            --}}
            {!! $html !!}
        </div>
    </article>
</x-layouts.vitrina>
