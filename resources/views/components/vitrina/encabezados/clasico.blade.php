@props(['tienda', 'tema', 'categorias', 'unidades', 'menu'])
{{-- Encabezado claro: logo a la izquierda, buscador al centro y menú de categorías debajo. --}}
@php($hayMenu = ($menu['propio'] ? $menu['elementos'] !== [] : $categorias->isNotEmpty()) || ($menu['extras'] ?? []) !== [])
@php($fijo = $tema->personalizacion->encabezadoFijo($tema->plantilla))
<header data-encabezado="clasico" @class(['border-b border-stone-200 bg-white/95 backdrop-blur', 'sticky top-0 z-30' => $fijo, 'relative z-30' => ! $fijo])>
    <div class="mx-auto flex min-h-18 max-w-7xl items-center gap-4 px-5 py-2 sm:px-8">
        <x-vitrina.logo :tienda="$tienda" :tema="$tema" class="mr-auto md:mr-0" />
        <x-vitrina.buscador class="mx-auto hidden w-full max-w-md md:block" />
        <x-vitrina.boton-menu :menu="$menu" />
        @if ($hayMenu)
            <x-vitrina.menu-movil :menu="$menu" :categorias="$categorias" con-inicio class="md:hidden" />
        @endif
        <x-vitrina.boton-cuenta />
        <x-vitrina.boton-carrito :unidades="$unidades" />
    </div>
    <div class="border-t border-stone-100 md:hidden">
        <x-vitrina.buscador id="buscar-vitrina-movil" class="px-5 py-2.5" />
    </div>
    @if ($hayMenu)
        <nav class="hidden border-t border-stone-100 md:block" aria-label="Menú" data-menu-estilo="{{ $menu['estilo'] }}">
            <ul class="mx-auto flex max-w-7xl items-center gap-1 overflow-x-auto px-3 md:flex-wrap md:overflow-visible py-1.5 text-sm font-medium text-stone-600 sm:px-6">
                <x-vitrina.menu :menu="$menu" :categorias="$categorias" variante="clasica" con-inicio en-lista />
            </ul>
        </nav>
    @endif
</header>
