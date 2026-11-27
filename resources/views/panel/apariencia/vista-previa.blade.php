{{--
    Vista previa de la vitrina dentro del panel. Usa las mismas clases y
    atributos data-* que la vitrina real, así que el CSS es el mismo.
    contenido.js la actualiza al escribir: cambia atributos, variables CSS
    y textContent; nunca inserta HTML.
--}}
@php
    $plantillaPrevia = $tema->plantilla->value;
    $portadaPrevia = $plantillaPrevia === 'minimalista' ? 'minimalista' : $p->portadaEstilo;
    $nombre = $tiendaActiva->nombre;
    $inicial = mb_strtoupper(mb_substr($nombre, 0, 1));
    $subtituloDefecto = 'Encuentre lo que busca y páguelo en quetzales, con IVA incluido.';
    $ventajasVisibles = $p->muestra('ventajas') ? $p->ventajas : [];
    $claseFoto = $p->claseFoto($tema->plantilla);
@endphp
<div data-vista-previa aria-hidden="true"
    data-plantilla="{{ $plantillaPrevia }}" data-tipografia="{{ $p->tipografiaEfectiva($tema->plantilla) }}"
    data-esquinas="{{ $p->esquinas }}" data-fondo="{{ $p->fondo }}"
    class="pointer-events-none overflow-hidden rounded-xl bg-fondo-tienda text-stone-900 shadow-suave ring-1 ring-stone-200 select-none">

    <p data-vp-anuncio class="bg-tienda px-3 py-1 text-center text-[10px] font-medium text-tienda-texto" @if (! $p->anuncio) hidden @endif>{{ $p->anuncio }}</p>

    <div data-vp-cabecera="clara" class="flex items-center gap-2 border-b border-stone-200/70 bg-white px-3 py-2.5" @if ($plantillaPrevia === 'moderna') hidden @endif>
        <span class="grid size-6 place-items-center rounded-control bg-tienda text-[11px] font-bold text-tienda-texto">{{ $inicial }}</span>
        <span class="truncate text-xs font-semibold">{{ $nombre }}</span>
        <x-icono nombre="bolsa" clase="ml-auto size-4 text-stone-600" />
    </div>
    <div data-vp-cabecera="color" class="flex items-center gap-2 bg-tienda px-3 py-2.5 text-tienda-texto" @if ($plantillaPrevia !== 'moderna') hidden @endif>
        <span class="grid size-6 place-items-center rounded-control bg-tienda-texto/15 text-[11px] font-bold">{{ $inicial }}</span>
        <span class="truncate text-xs font-semibold">{{ $nombre }}</span>
        <x-icono nombre="bolsa" clase="ml-auto size-4" />
    </div>

    {{-- Portada suave --}}
    <div data-vp-portada="suave" class="tejido-suave m-3 rounded-caja bg-tienda/6 px-4 py-5 ring-1 ring-tienda/10" @if ($portadaPrevia !== 'suave') hidden @endif>
        <p data-vp-texto="portada_antetitulo" data-defecto="" class="text-[9px] font-semibold tracking-[0.18em] text-tienda-tinta uppercase" @if (! $p->portadaAntetitulo) hidden @endif>{{ $p->portadaAntetitulo }}</p>
        <h3 data-vp-texto="portada_titulo" data-defecto="{{ $nombre }}" class="mt-1 text-lg leading-tight font-bold tracking-tight text-balance">{{ $p->portadaTitulo ?? $nombre }}</h3>
        <p data-vp-texto="portada_subtitulo" data-defecto="{{ $subtituloDefecto }}" class="mt-1.5 text-[10px] leading-snug text-stone-600">{{ $p->portadaSubtitulo ?? $subtituloDefecto }}</p>
        <span data-vp-texto="portada_boton" data-defecto="Ver productos" class="boton-tienda mt-3 inline-block px-3 py-1.5 text-[10px] font-semibold">{{ $p->portadaBoton ?? 'Ver productos' }}</span>
    </div>
    {{-- Portada intensa --}}
    <div data-vp-portada="intensa" class="tejido m-3 rounded-caja bg-tienda px-4 py-5 text-tienda-texto" @if ($portadaPrevia !== 'intensa') hidden @endif>
        <p data-vp-texto="portada_antetitulo" data-defecto="" class="text-[9px] font-semibold tracking-[0.18em] uppercase opacity-85" @if (! $p->portadaAntetitulo) hidden @endif>{{ $p->portadaAntetitulo }}</p>
        <h3 data-vp-texto="portada_titulo" data-defecto="{{ $nombre }}" class="mt-1 text-lg leading-tight font-bold tracking-tight text-balance">{{ $p->portadaTitulo ?? $nombre }}</h3>
        <p data-vp-texto="portada_subtitulo" data-defecto="{{ $subtituloDefecto }}" class="mt-1.5 text-[10px] leading-snug opacity-90">{{ $p->portadaSubtitulo ?? $subtituloDefecto }}</p>
        <span data-vp-texto="portada_boton" data-defecto="Ver productos" class="boton-tienda-secundario mt-3 inline-block px-3 py-1.5 text-[10px] font-semibold">{{ $p->portadaBoton ?? 'Ver productos' }}</span>
    </div>
    {{-- Portada minimalista --}}
    <div data-vp-portada="minimalista" class="px-4 py-6 text-center" @if ($portadaPrevia !== 'minimalista') hidden @endif>
        <p data-vp-texto="portada_antetitulo" data-defecto="" class="text-[8px] font-semibold tracking-[0.25em] text-stone-500 uppercase" @if (! $p->portadaAntetitulo) hidden @endif>{{ $p->portadaAntetitulo }}</p>
        <h3 data-vp-texto="portada_titulo" data-defecto="{{ $nombre }}" class="mt-1 text-xl leading-tight">{{ $p->portadaTitulo ?? $nombre }}</h3>
        <span class="mx-auto mt-2.5 block h-px w-8 bg-tienda"></span>
        <span data-vp-texto="portada_boton" data-defecto="Descubrir la colección" class="mt-3 inline-block text-[8px] font-semibold tracking-[0.25em] text-stone-700 uppercase">{{ $p->portadaBoton ?? 'Descubrir la colección' }}</span>
    </div>

    <ul data-vp-ventajas class="mx-3 grid grid-cols-2 gap-1.5" @if ($ventajasVisibles === []) hidden @endif>
        @foreach ($ventajasVisibles as $ventaja)
            <li class="flex items-center gap-1.5 rounded-caja bg-white/80 px-2 py-1.5 text-[9px] font-medium text-stone-700 ring-1 ring-stone-200/70">
                <span class="grid size-5 shrink-0 place-items-center rounded-full bg-tienda/10 text-tienda-tinta"><x-icono :nombre="$ventaja['icono']" clase="size-3.5" /></span>
                <span>{{ $ventaja['texto'] }}</span>
            </li>
        @endforeach
    </ul>

    <div class="mx-3 mt-3 mb-4 grid grid-cols-2 gap-2">
        @foreach ([['Producto de ejemplo', 'Q185.00', true], ['Otro producto', 'Q95.00', false]] as [$producto, $precio, $oferta])
            <div class="overflow-hidden rounded-caja bg-white ring-1 ring-stone-200/70">
                <div data-vp-foto class="relative {{ $claseFoto }} bg-stone-200/70">
                    @if ($oferta)<span class="absolute top-1.5 left-1.5 rounded-full bg-tienda-secundario px-1.5 py-0.5 text-[8px] font-semibold text-tienda-secundario-texto">Oferta</span>@endif
                </div>
                <div class="p-2">
                    <p class="text-[10px] font-semibold">{{ $producto }}</p>
                    <p data-vp-descripcion class="text-[9px] text-stone-500" @unless ($p->mostrarDescripcion) hidden @endunless>Hecho en Guatemala</p>
                    <p class="mt-0.5 text-[10px] font-bold text-tienda-tinta">{{ $precio }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div data-vp-pie="claro" class="flex items-center justify-between border-t border-stone-200/80 bg-white px-3 py-3 text-[9px] text-stone-500" @if ($p->pie !== 'claro') hidden @endif>
        <span class="font-semibold text-stone-800">{{ $nombre }}</span><span>Envíos · Cambios · Contacto</span>
    </div>
    <div data-vp-pie="tenue" class="flex items-center justify-between border-t border-tienda/10 bg-tienda/5 px-3 py-3 text-[9px] text-stone-500" @if ($p->pie !== 'tenue') hidden @endif>
        <span class="font-semibold text-stone-800">{{ $nombre }}</span><span>Envíos · Cambios · Contacto</span>
    </div>
    <div data-vp-pie="oscuro" class="flex items-center justify-between bg-stone-900 px-3 py-3 text-[9px] text-stone-400" @if ($p->pie !== 'oscuro') hidden @endif>
        <span class="font-semibold text-white">{{ $nombre }}</span><span>Envíos · Cambios · Contacto</span>
    </div>
</div>
