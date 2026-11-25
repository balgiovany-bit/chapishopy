@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="mt-12 flex items-center justify-center gap-1.5">
        @if ($paginator->onFirstPage())
            <span class="grid size-10 place-items-center rounded-full text-stone-300" aria-disabled="true"><x-icono nombre="chevron-izquierda" clase="size-5" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-10 place-items-center rounded-full text-stone-600 hover:bg-stone-100" aria-label="Página anterior"><x-icono nombre="chevron-izquierda" clase="size-5" /></a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1 text-sm text-stone-400">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-tienda text-sm font-semibold text-tienda-texto">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="grid size-10 place-items-center rounded-full text-sm font-medium text-stone-600 hover:bg-stone-100" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-10 place-items-center rounded-full text-stone-600 hover:bg-stone-100" aria-label="Página siguiente"><x-icono nombre="chevron-derecha" clase="size-5" /></a>
        @else
            <span class="grid size-10 place-items-center rounded-full text-stone-300" aria-disabled="true"><x-icono nombre="chevron-derecha" clase="size-5" /></span>
        @endif
    </nav>
@endif
