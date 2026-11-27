@php
    $estilo = $tema->plantilla->value;
    $p = $tema->personalizacion;
    $urlBanner = $tema->banner ? app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class)->url($tema->banner, 1600) : null;
    $hayProductos = $novedades->isNotEmpty();
    $destinoPrincipal = $categorias->isNotEmpty() && ! $p->muestra('categorias')
        ? route('vitrina.categoria', ['categoria' => $categorias->first()->slug])
        : '#productos';

    // Textos de la portada: los del comercio o, si no escribió nada, los de la plantilla.
    $titulo = $p->portadaTitulo ?? $tiendaPublica->nombre;
    $antetitulo = $p->portadaAntetitulo ?? ($estilo === 'moderna' ? 'Bienvenido' : null);
    $subtitulo = $p->portadaSubtitulo ?? ($estilo === 'minimalista' ? null : 'Encuentre lo que busca y páguelo en quetzales, con IVA incluido.');
    $boton = $p->portadaBoton ?? ($estilo === 'minimalista' ? 'Descubrir la colección' : 'Ver productos');
    $intensa = $p->portadaEstilo === 'intensa';
@endphp
<x-layouts.vitrina :canonica="route('vitrina.portada')">
    {{-- Portada: la minimalista es siempre sobria; las otras, suave o intensa según el comercio. --}}
    @if ($estilo === 'minimalista')
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            @if ($urlBanner)
                <img src="{{ $urlBanner }}" alt="" class="aspect-21/9 w-full rounded-caja object-cover" decoding="async">
            @endif
            <div class="mx-auto max-w-2xl py-12 text-center sm:py-16">
                @if ($antetitulo)
                    <p class="text-[11px] font-semibold tracking-[0.25em] text-stone-500 uppercase">{{ $antetitulo }}</p>
                @endif
                <h1 class="mt-3 text-4xl tracking-tight text-balance text-stone-900 sm:text-5xl">{{ $titulo }}</h1>
                <div class="mx-auto mt-6 h-px w-16 bg-tienda" aria-hidden="true"></div>
                @if ($subtitulo)
                    <p class="mx-auto mt-6 max-w-xl text-base leading-relaxed text-pretty text-stone-600">{{ $subtitulo }}</p>
                @endif
                @if ($hayProductos)
                    <a href="{{ $destinoPrincipal }}" class="mt-8 inline-block text-xs font-semibold tracking-[0.25em] text-stone-700 uppercase underline-offset-8 hover:underline">{{ $boton }}</a>
                @endif
            </div>
        </section>
    @elseif ($intensa)
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="relative isolate overflow-hidden rounded-caja {{ $urlBanner ? 'bg-stone-900' : 'bg-tienda' }} text-tienda-texto">
                @if ($urlBanner)
                    <img src="{{ $urlBanner }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-85" decoding="async">
                    <div class="absolute inset-0 -z-10 bg-linear-to-r from-stone-950/70 via-stone-950/35 to-transparent" aria-hidden="true"></div>
                @else
                    <div class="tejido absolute inset-0 -z-10" aria-hidden="true"></div>
                @endif
                <div class="flex max-w-2xl flex-col justify-end gap-4 px-7 py-12 sm:min-h-96 sm:px-14 sm:py-16 {{ $urlBanner ? 'text-white' : '' }}">
                    @if ($antetitulo)
                        <p class="text-xs font-semibold tracking-[0.2em] uppercase opacity-85">{{ $antetitulo }}</p>
                    @endif
                    <h1 class="text-4xl font-bold tracking-tight text-balance sm:text-5xl">{{ $titulo }}</h1>
                    @if ($subtitulo)
                        <p class="max-w-xl text-base leading-relaxed text-pretty opacity-90">{{ $subtitulo }}</p>
                    @endif
                    @if ($hayProductos)
                        <div class="pt-2"><a href="{{ $destinoPrincipal }}" class="boton boton-tienda-secundario px-6 py-3 text-base">{{ $boton }} <x-icono nombre="flecha-derecha" clase="size-4.5" /></a></div>
                    @endif
                </div>
            </div>
        </section>
    @else
        {{-- Suave: fondo con un tinte del color de la tienda y texto oscuro; descansa la vista. --}}
        <section class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="grid overflow-hidden rounded-caja bg-tienda/6 ring-1 ring-tienda/10 {{ $urlBanner ? 'lg:grid-cols-2' : '' }}">
                <div class="relative isolate flex flex-col justify-center gap-4 px-7 py-12 sm:px-12 sm:py-16 {{ $urlBanner ? '' : 'sm:min-h-80' }}">
                    @unless ($urlBanner)
                        <div class="tejido-suave absolute inset-0 -z-10" aria-hidden="true"></div>
                    @endunless
                    @if ($antetitulo)
                        <p class="text-xs font-semibold tracking-[0.2em] text-tienda-tinta uppercase">{{ $antetitulo }}</p>
                    @endif
                    <h1 class="max-w-2xl text-4xl font-bold tracking-tight text-balance text-stone-900 sm:text-5xl">{{ $titulo }}</h1>
                    @if ($subtitulo)
                        <p class="max-w-xl text-base leading-relaxed text-pretty text-stone-600 sm:text-lg">{{ $subtitulo }}</p>
                    @endif
                    @if ($hayProductos)
                        <div class="pt-2"><a href="{{ $destinoPrincipal }}" class="boton boton-tienda px-6 py-3 text-base">{{ $boton }} <x-icono nombre="flecha-derecha" clase="size-4.5" /></a></div>
                    @endif
                </div>
                @if ($urlBanner)
                    <img src="{{ $urlBanner }}" alt="" class="aspect-16/10 size-full object-cover lg:aspect-auto" decoding="async">
                @endif
            </div>
        </section>
    @endif

    <div id="productos" class="scroll-mt-28"></div>

    @if (! $hayProductos)
        <section class="mx-auto mt-14 max-w-7xl px-5 sm:px-8">
            <x-estado-vacio icono="bolsa" titulo="Pronto habrá productos aquí" descripcion="{{ $tiendaPublica->nombre }} está preparando su catálogo. Vuelva en unos días." />
        </section>
    @endif

    {{-- Secciones en el orden que eligió el comercio. La vista sale de este switch, nunca de un texto guardado. --}}
    @foreach ($p->secciones as $seccion)
        @switch($seccion)
            @case('ventajas')
                @include('vitrina.portada.ventajas')
                @break
            @case('categorias')
                @include('vitrina.portada.categorias')
                @break
            @case('destacados')
                @include('vitrina.portada.destacados')
                @break
            @case('novedades')
                @include('vitrina.portada.novedades')
                @break
            @case('nosotros')
                @include('vitrina.portada.nosotros')
                @break
        @endswitch
    @endforeach
</x-layouts.vitrina>
