@props(['tienda', 'tema', 'categorias', 'paginas', 'unidades'])
{{-- Plantilla moderna: encabezado de color, menú desplegable y tarjetas redondeadas. --}}
<div class="flex min-h-screen flex-col bg-white">
    <header class="sticky top-0 z-30 bg-tienda text-tienda-texto shadow-suave">
        <div class="mx-auto flex h-18 max-w-7xl items-center gap-3 px-5 sm:px-8">
            <x-vitrina.logo :tienda="$tienda" :tema="$tema" claro class="mr-auto lg:mr-6" />

            @if ($categorias->isNotEmpty())
                <nav class="hidden items-center gap-1 text-sm font-semibold lg:flex" aria-label="Categorías">
                    @foreach ($categorias->take(5) as $categoria)
                        <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                            class="rounded-full px-3.5 py-2 transition hover:bg-tienda-texto/15 {{ request()->route('categoria') === $categoria->slug ? 'bg-tienda-texto/15' : '' }}">{{ $categoria->nombre }}</a>
                    @endforeach
                </nav>
            @endif

            <x-vitrina.buscador claro class="ml-auto hidden w-64 md:block" />

            @if ($categorias->isNotEmpty())
                <div class="relative lg:hidden" data-desplegable>
                    <button type="button" data-desplegable-boton aria-expanded="false" class="rounded-full p-2.5 transition hover:bg-tienda-texto/15" aria-label="Categorías">
                        <x-icono nombre="menu" clase="size-6" />
                    </button>
                    <div data-desplegable-contenido hidden class="absolute right-0 mt-2 w-64 overflow-hidden rounded-2xl bg-white py-2 text-stone-800 shadow-elevada ring-1 ring-stone-900/5">
                        @foreach ($categorias as $categoria)
                            <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="block px-4 py-2.5 text-sm font-medium hover:bg-stone-50">{{ $categoria->nombre }}</a>
                        @endforeach
                    </div>
                </div>
            @endif

            <x-vitrina.boton-carrito :unidades="$unidades" claro />
        </div>
        <div class="px-5 pb-3 md:hidden">
            <x-vitrina.buscador id="buscar-vitrina-movil" claro />
        </div>
    </header>

    <main id="contenido" class="flex-1 py-8 sm:py-12">{{ $slot }}</main>

    <div class="h-1.5 bg-tienda-secundario" aria-hidden="true"></div>
    <x-vitrina.pie :tienda="$tienda" :tema="$tema" :paginas="$paginas" :categorias="$categorias" />
</div>
