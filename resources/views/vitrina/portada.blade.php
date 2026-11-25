@php
    $estilo = $tema->plantilla->value;
    $urlBanner = $tema->banner ? app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class)->url($tema->banner, 1600) : null;
    $hayProductos = $novedades->isNotEmpty();
    $destinoPrincipal = $categorias->isNotEmpty() ? route('vitrina.categoria', ['categoria' => $categorias->first()->slug]) : '#productos';
@endphp
<x-layouts.vitrina :canonica="route('vitrina.portada')">
    {{-- Portada: cada plantilla tiene su propio encabezado. --}}
    @if ($estilo === 'moderna')
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="relative isolate overflow-hidden rounded-4xl bg-tienda text-tienda-texto">
                @if ($urlBanner)
                    <img src="{{ $urlBanner }}" alt="" class="absolute inset-0 -z-10 size-full object-cover" decoding="async">
                    <div class="absolute inset-0 -z-10 bg-linear-to-r from-stone-950/75 via-stone-950/40 to-transparent" aria-hidden="true"></div>
                @else
                    <div class="tejido absolute inset-0 -z-10" aria-hidden="true"></div>
                @endif
                <div class="flex min-h-88 flex-col justify-end gap-5 p-8 sm:min-h-104 sm:p-14 {{ $urlBanner ? 'text-white' : '' }}">
                    <p class="text-xs font-semibold tracking-[0.2em] uppercase opacity-80">Bienvenido</p>
                    <h1 class="max-w-2xl text-4xl font-bold tracking-tight text-balance sm:text-6xl">{{ $tiendaPublica->nombre }}</h1>
                    @if ($hayProductos)
                        <div><a href="{{ $destinoPrincipal }}" class="boton boton-tienda-secundario rounded-full px-6 py-3 text-base">Ver productos <x-icono nombre="flecha-derecha" clase="size-4.5" /></a></div>
                    @endif
                </div>
            </div>
        </section>
    @elseif ($estilo === 'minimalista')
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            @if ($urlBanner)
                <img src="{{ $urlBanner }}" alt="" class="aspect-21/9 w-full object-cover" decoding="async">
            @endif
            <div class="mx-auto max-w-2xl py-12 text-center sm:py-16">
                <h1 class="font-serif text-4xl tracking-tight text-stone-900 sm:text-5xl">{{ $tiendaPublica->nombre }}</h1>
                <div class="mx-auto mt-6 h-px w-16 bg-tienda" aria-hidden="true"></div>
                @if ($hayProductos)
                    <a href="#productos" class="mt-8 inline-block text-xs font-semibold tracking-[0.25em] text-stone-700 uppercase underline-offset-8 hover:underline">Descubrir la colección</a>
                @endif
            </div>
        </section>
    @else
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="relative isolate overflow-hidden rounded-2xl {{ $urlBanner ? 'bg-stone-900' : 'bg-tienda' }} text-tienda-texto">
                @if ($urlBanner)
                    <img src="{{ $urlBanner }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-80" decoding="async">
                    <div class="absolute inset-0 -z-10 bg-linear-to-r from-stone-950/70 to-transparent" aria-hidden="true"></div>
                @else
                    <div class="tejido absolute inset-0 -z-10" aria-hidden="true"></div>
                @endif
                <div class="max-w-xl px-7 py-12 sm:px-12 sm:py-16 {{ $urlBanner ? 'text-white' : '' }}">
                    <h1 class="text-3xl font-bold tracking-tight text-balance sm:text-5xl">{{ $tiendaPublica->nombre }}</h1>
                    <p class="mt-4 text-base opacity-90">Encuentre lo que busca y páguelo en quetzales, con IVA incluido.</p>
                    @if ($hayProductos)
                        <a href="#productos" class="boton boton-tienda-secundario mt-7">Ver productos <x-icono nombre="flecha-derecha" clase="size-4.5" /></a>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Categorías --}}
    @if ($categorias->isNotEmpty())
        <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-categorias">
            <h2 id="titulo-categorias" class="{{ $estilo === 'minimalista' ? 'text-center font-serif text-2xl' : 'text-xl font-bold tracking-tight sm:text-2xl' }} text-stone-900">Comprar por categoría</h2>
            <div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categorias->take(8) as $categoria)
                    {{-- Con imagen, un mosaico con foto; sin imagen, una tarjeta compacta con el color de la tienda. --}}
                    <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                        class="group relative isolate flex items-end overflow-hidden p-4 {{ $estilo === 'moderna' ? 'rounded-3xl' : ($estilo === 'minimalista' ? '' : 'rounded-2xl') }} {{ $categoria->imagen_public_id ? 'aspect-4/3 bg-stone-900 text-white' : 'min-h-24 bg-tienda/10 text-stone-900 ring-1 ring-tienda/15 transition hover:bg-tienda/15' }}">
                        @if ($categoria->imagen_public_id)
                            <x-imagen :public-id="$categoria->imagen_public_id" :ancho="600" alt="" class="absolute inset-0 -z-10 size-full opacity-85 transition duration-500 group-hover:scale-105" />
                            <span class="absolute inset-0 -z-10 bg-linear-to-t from-stone-950/70 to-transparent" aria-hidden="true"></span>
                        @endif
                        <span class="flex w-full items-center justify-between gap-2 font-semibold {{ $estilo === 'minimalista' ? 'text-xs tracking-[0.18em] uppercase' : 'text-base' }}">
                            {{ $categoria->nombre }}
                            <x-icono nombre="flecha-derecha" clase="size-4 shrink-0 transition group-hover:translate-x-1" />
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div id="productos" class="scroll-mt-28"></div>

    @if ($destacados->isNotEmpty())
        <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-destacados">
            <h2 id="titulo-destacados" class="{{ $estilo === 'minimalista' ? 'text-center font-serif text-2xl' : 'text-xl font-bold tracking-tight sm:text-2xl' }} text-stone-900">Destacados</h2>
            <x-vitrina.rejilla :productos="$destacados" :estilo="$estilo" class="mt-6" />
        </section>
    @endif

    @if ($hayProductos)
        <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8" aria-labelledby="titulo-novedades">
            <h2 id="titulo-novedades" class="{{ $estilo === 'minimalista' ? 'text-center font-serif text-2xl' : 'text-xl font-bold tracking-tight sm:text-2xl' }} text-stone-900">{{ $destacados->isNotEmpty() ? 'Lo más nuevo' : 'Nuestros productos' }}</h2>
            <x-vitrina.rejilla :productos="$novedades" :estilo="$estilo" class="mt-6" />
        </section>
    @else
        <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8">
            <x-estado-vacio icono="bolsa" titulo="Pronto habrá productos aquí" descripcion="{{ $tiendaPublica->nombre }} está preparando su catálogo. Vuelva en unos días." />
        </section>
    @endif
</x-layouts.vitrina>
