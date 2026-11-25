@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades'])
{{-- Plantilla minimalista: logo centrado, menú en versalitas y mucho espacio en blanco. --}}
<div class="flex min-h-screen flex-col bg-white">
    <header class="border-b border-stone-200 bg-white">
        <div class="mx-auto grid max-w-7xl grid-cols-[1fr_auto_1fr] items-center gap-4 px-5 pt-6 pb-4 sm:px-8">
            <div class="flex items-center">
                <div class="relative" data-desplegable>
                    <button type="button" data-desplegable-boton aria-expanded="false" class="rounded-full p-2 text-stone-700 transition hover:bg-stone-100" aria-label="Buscar">
                        <x-icono nombre="lupa" clase="size-5" />
                    </button>
                    <div data-desplegable-contenido hidden class="absolute left-0 z-30 mt-2 w-[min(20rem,80vw)] rounded-2xl bg-white p-3 shadow-elevada ring-1 ring-stone-900/5">
                        <x-vitrina.buscador />
                    </div>
                </div>
            </div>
            <x-vitrina.logo :tienda="$tienda" :tema="$tema" grande class="justify-center font-serif" />
            <div class="flex justify-end">
                <x-vitrina.boton-carrito :unidades="$unidades" />
            </div>
        </div>
        @if ($categorias->isNotEmpty())
            <nav aria-label="Categorías">
                <ul class="mx-auto flex max-w-7xl justify-start gap-6 overflow-x-auto px-5 pb-4 text-[11px] font-semibold tracking-[0.2em] text-stone-500 uppercase sm:justify-center sm:px-8">
                    @foreach ($categorias as $categoria)
                        <li><a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                            class="whitespace-nowrap pb-1 transition hover:text-stone-900 {{ request()->route('categoria') === $categoria->slug ? 'border-b border-tienda text-stone-900' : '' }}">{{ $categoria->nombre }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </header>

    <main id="contenido" class="flex-1 py-10 sm:py-16">{{ $slot }}</main>

    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" :oscuro="false" />
</div>
