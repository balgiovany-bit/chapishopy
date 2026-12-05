@props(['titulo' => null, 'descripcion' => null, 'canonica' => null, 'vistaPrevia' => false, 'encabezadoTransparente' => false])
{{--
    Layout de la vitrina pública. La apariencia de la tienda entra solo de tres
    formas: variables CSS con valores ya validados (en un <style> con nonce),
    atributos data-* con valores de listas blancas (TemaVitrina::atributos) y
    una plantilla elegida por un enum. Los textos del comercio se imprimen
    escapados. Nada que escriba el comercio se ejecuta.
    Las variables $categoriasNav, $paginasNav, $menuNav y $unidadesCarrito las agrega
    CompositorVitrina.
--}}
@php
    $personalizacion = $tema->personalizacion;
    $atributos = $tema->atributos();
    $whatsapp = $personalizacion->whatsappFlotante
        ? App\Servicios\Vitrina\EnlaceWhatsApp::para($tiendaPublica, 'Hola, tengo una consulta sobre '.$tiendaPublica->nombre.'.')
        : null;
    // El logo de la tienda también es su ícono (cuadrado, para que no se deforme).
    $almacen = app(App\Servicios\Catalogo\Imagenes\AlmacenImagenes::class);
    $icono = $tema->logo ? $almacen->icono($tema->logo, 64) : null;
    $iconoTactil = $icono ? $almacen->icono($tema->logo, 180, '#FFFFFF') : null;
@endphp
<x-layouts.base :titulo="$titulo" modulo="vitrina" :indexable="! $vistaPrevia" :descripcion="$descripcion ?? ($tiendaPublica->descripcion ?: $tiendaPublica->nombre)"
    :sufijo="$tiendaPublica->nombre" :color-tema="$tema->primario" :fuentes="$tema->fuentes()" :icono="$icono" :icono-tactil="$iconoTactil"
    :data-vista-previa="$vistaPrevia ? 'si' : null"
    data-plantilla="{{ $atributos['data-plantilla'] }}" data-tipografia="{{ $atributos['data-tipografia'] }}"
    data-esquinas="{{ $atributos['data-esquinas'] }}" data-fondo="{{ $atributos['data-fondo'] }}"
    data-portada="{{ $atributos['data-portada'] }}" data-pie="{{ $atributos['data-pie'] }}" data-botones="{{ $atributos['data-botones'] }}"
    data-titulos="{{ $atributos['data-titulos'] }}" data-iconos="{{ $atributos['data-iconos'] }}" data-iconos-fondo="{{ $atributos['data-iconos-fondo'] }}"
    class="bg-fondo-tienda text-stone-900">
    <x-slot:cabeza>
        @if ($canonica)<link rel="canonical" href="{{ $canonica }}">@endif
        <meta property="og:site_name" content="{{ $tiendaPublica->nombre }}">
        <meta property="og:title" content="{{ $titulo ?? $tiendaPublica->nombre }}">
        <style nonce="{{ Vite::cspNonce() }}">:root { {{ $tema->declaracionesCss() }} }</style>
        {{-- Antes de pintar: con JavaScript, las secciones aparecen al desplazarse sin parpadear.
             En la vista previa del editor no: se recarga con cada cambio. --}}
        @unless ($vistaPrevia)
            <script nonce="{{ Vite::cspNonce() }}">document.documentElement.classList.add('con-js');</script>
        @endunless
    </x-slot:cabeza>

    @php($anuncios = $personalizacion->anuncios())
    @if ($anuncios !== [])
        {{-- Con varios mensajes, vitrina.js los turna; sin JavaScript se ve el primero. --}}
        <div data-anuncio class="{{ $personalizacion->claseAnuncio() }}">
            <div class="mx-auto max-w-7xl px-5 py-2 text-center text-xs font-medium sm:px-8" @if (count($anuncios) > 1) data-anuncios-rotan @endif>
                @foreach ($anuncios as $i => $texto)
                    <p data-anuncio-texto @if ($i > 0) hidden @endif>{{ $texto }}</p>
                @endforeach
            </div>
        </div>
    @endif

    <x-dynamic-component :component="$tema->plantilla->componente()"
        :tienda="$tiendaPublica" :tema="$tema" :categorias="$categoriasNav" :paginas="$paginasNav" :unidades="$unidadesCarrito" :menu="$menuNav"
        :transparente="$encabezadoTransparente">
        <x-alertas-sesion class="mx-auto mb-6 max-w-7xl px-5 sm:px-8" />
        {{ $slot }}
    </x-dynamic-component>

    @if ($whatsapp)
        <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" data-whatsapp-flotante
            class="fixed right-5 bottom-5 z-40 inline-flex items-center gap-2 rounded-full bg-[#1f8f4e] py-3 pr-5 pl-4 text-sm font-semibold text-white shadow-elevada transition hover:-translate-y-0.5 hover:bg-[#1a7a43] sm:right-6 sm:bottom-6">
            <x-icono nombre="whatsapp" clase="size-5" />
            <span>Escríbanos</span>
        </a>
    @endif

    @if ($personalizacion->redesFlotantes && $personalizacion->redes !== [])
        {{-- A la izquierda, para no chocar con WhatsApp ni con el aviso del carrito. Sin JavaScript. --}}
        <details data-redes-flotantes class="group fixed bottom-5 left-5 z-40 sm:bottom-6 sm:left-6">
            <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-full bg-tienda py-3 pr-5 pl-4 text-sm font-semibold text-tienda-texto shadow-elevada transition hover:-translate-y-0.5 [&::-webkit-details-marker]:hidden">
                <x-icono nombre="corazon" clase="size-5" />
                <span>Síganos</span>
            </summary>
            <ul class="absolute bottom-full left-0 mb-3 flex flex-col gap-2" aria-label="Redes sociales de {{ $tiendaPublica->nombre }}">
                @foreach ($personalizacion->redes as $red => $enlace)
                    <li>
                        <a href="{{ $enlace }}" target="_blank" rel="noopener noreferrer me"
                            class="grid size-12 place-items-center rounded-full bg-white text-stone-800 shadow-elevada ring-1 ring-stone-200 transition hover:text-tienda-tinta hover:ring-tienda/40"
                            aria-label="{{ App\Servicios\Vitrina\PersonalizacionVitrina::REDES[$red][0] }} de {{ $tiendaPublica->nombre }}">
                            <x-icono :nombre="$red" clase="size-5" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    {{-- Aviso flotante del carrito (lo usa vitrina.js al agregar sin recargar). --}}
    <div data-aviso-carrito hidden role="status" aria-live="polite"
        class="fixed inset-x-4 bottom-4 z-50 mx-auto flex max-w-md items-center justify-between gap-4 rounded-2xl bg-stone-900 px-5 py-4 text-sm text-white shadow-elevada animate-aparecer sm:inset-x-auto sm:right-6 sm:bottom-6">
        <span class="flex items-center gap-2">
            <x-icono nombre="check-circulo" clase="size-5 shrink-0 text-tienda-secundario" />
            <span data-aviso-carrito-texto>Producto agregado al carrito.</span>
        </span>
        <a href="{{ route('vitrina.carrito.show') }}" class="shrink-0 font-semibold underline-offset-4 hover:underline">Ver carrito</a>
    </div>
</x-layouts.base>
