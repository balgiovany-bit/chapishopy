@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades'])
{{-- Plantilla clásica: barra de aviso, encabezado blanco con buscador y menú de categorías. --}}
<div class="flex min-h-screen flex-col bg-stone-50">
    <div class="bg-tienda text-tienda-texto">
        <p class="mx-auto max-w-7xl truncate px-5 py-2 text-center text-xs font-medium sm:px-8">Precios en quetzales con IVA incluido · Compra segura en {{ $tienda->nombre }}</p>
    </div>

    <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-18 max-w-7xl items-center gap-4 px-5 sm:px-8">
            <x-vitrina.logo :tienda="$tienda" :tema="$tema" class="mr-auto md:mr-0" />
            <x-vitrina.buscador class="mx-auto hidden w-full max-w-md md:block" />
            <x-vitrina.boton-carrito :unidades="$unidades" />
        </div>
        <div class="border-t border-stone-100 md:hidden">
            <x-vitrina.buscador id="buscar-vitrina-movil" class="px-5 py-2.5" />
        </div>
        @if ($categorias->isNotEmpty())
            <nav class="border-t border-stone-100" aria-label="Categorías">
                <ul class="mx-auto flex max-w-7xl gap-1 overflow-x-auto px-3 py-1.5 text-sm font-medium text-stone-600 sm:px-6">
                    <li><a href="{{ route('vitrina.portada') }}" class="block rounded-lg px-3 py-2 whitespace-nowrap hover:bg-stone-100 hover:text-stone-900 {{ request()->routeIs('vitrina.portada') ? 'text-tienda-tinta' : '' }}">Inicio</a></li>
                    @foreach ($categorias as $categoria)
                        <li><a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                            class="block rounded-lg px-3 py-2 whitespace-nowrap hover:bg-stone-100 hover:text-stone-900 {{ request()->route('categoria') === $categoria->slug ? 'text-tienda-tinta' : '' }}">{{ $categoria->nombre }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </header>

    <main id="contenido" class="flex-1 py-8 sm:py-10">{{ $slot }}</main>

    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" />
</div>
