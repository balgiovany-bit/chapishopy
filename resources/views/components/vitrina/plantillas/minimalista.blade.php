@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades', 'menu'])
{{-- Plantilla minimalista: logo centrado, menú en versalitas y mucho espacio en blanco. --}}
<div class="flex min-h-screen flex-col">
    @php($hayMenu = ($menu['propio'] ? $menu['elementos'] !== [] : $categorias->isNotEmpty()) || ($menu['extras'] ?? []) !== [])
    <header class="border-b border-stone-200/80">
        <div class="mx-auto grid max-w-7xl grid-cols-[1fr_auto_1fr] items-center gap-4 px-5 pt-6 pb-4 sm:px-8">
            <div class="flex items-center">
                @if ($hayMenu)
                    <x-vitrina.menu-movil :menu="$menu" :categorias="$categorias" izquierda class="md:hidden" />
                @endif
                <div class="relative" data-desplegable>
                    <button type="button" data-desplegable-boton aria-expanded="false" class="rounded-full p-2 text-stone-700 transition hover:bg-stone-100" aria-label="Buscar">
                        <x-icono nombre="lupa" clase="size-5" />
                    </button>
                    <div data-desplegable-contenido hidden class="absolute left-0 z-30 mt-2 w-[min(20rem,80vw)] rounded-2xl bg-white p-3 shadow-elevada ring-1 ring-stone-900/5">
                        <x-vitrina.buscador />
                    </div>
                </div>
            </div>
            <x-vitrina.logo :tienda="$tienda" :tema="$tema" grande class="justify-center font-titulos" />
            <div class="flex items-center justify-end gap-2">
                <x-vitrina.boton-menu :menu="$menu" class="hidden sm:inline-flex" />
                <x-vitrina.boton-cuenta />
                <x-vitrina.boton-carrito :unidades="$unidades" />
            </div>
        </div>
        @if ($hayMenu)
            <nav class="hidden md:block" aria-label="Menú" data-menu-estilo="{{ $menu['estilo'] }}">
                <ul @class([
                    'mx-auto flex max-w-7xl items-center justify-start overflow-x-auto px-5 md:flex-wrap md:overflow-visible pb-4 sm:justify-center sm:px-8',
                    'gap-6 text-[11px] font-semibold tracking-[0.2em] text-stone-500 uppercase' => $menu['estilo'] === 'simple',
                    'gap-2 text-sm font-medium text-stone-600' => $menu['estilo'] !== 'simple',
                ])>
                    <x-vitrina.menu :menu="$menu" :categorias="$categorias" variante="minimalista" en-lista />
                </ul>
            </nav>
        @endif
        @if ($menu['boton'])
            <div class="flex justify-center px-5 pb-4 sm:hidden"><x-vitrina.boton-menu :menu="$menu" /></div>
        @endif
    </header>

    <main id="contenido" class="flex-1 py-10 sm:py-16">{{ $slot }}</main>

    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" />
</div>
