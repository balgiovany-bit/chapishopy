@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="flex items-center justify-between gap-4 border-t border-stone-200 px-4 py-3 sm:px-6">
        <p class="hidden text-sm text-stone-600 sm:block">
            Mostrando <span class="font-semibold text-stone-900">{{ $paginator->firstItem() }}</span>
            a <span class="font-semibold text-stone-900">{{ $paginator->lastItem() }}</span>
            de <span class="font-semibold text-stone-900">{{ $paginator->total() }}</span>
        </p>
        <div class="flex flex-1 items-center justify-between gap-1 sm:flex-none sm:justify-end">
            @if ($paginator->onFirstPage())
                <span class="boton boton-secundario boton-chico opacity-50" aria-disabled="true"><x-icono nombre="chevron-izquierda" clase="size-4" /> Anterior</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="boton boton-secundario boton-chico"><x-icono nombre="chevron-izquierda" clase="size-4" /> Anterior</a>
            @endif

            <div class="hidden items-center gap-1 md:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="px-2 text-sm text-stone-400">{{ $element }}</span>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="grid size-8 place-items-center rounded-lg bg-marca-700 text-xs font-semibold text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="grid size-8 place-items-center rounded-lg text-xs font-medium text-stone-600 hover:bg-stone-100" aria-label="Ir a la página {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="boton boton-secundario boton-chico">Siguiente <x-icono nombre="chevron-derecha" clase="size-4" /></a>
            @else
                <span class="boton boton-secundario boton-chico opacity-50" aria-disabled="true">Siguiente <x-icono nombre="chevron-derecha" clase="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
