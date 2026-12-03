@props(['producto', 'estilo' => 'clasica'])
@php
    // Solo transforma lo ya cargado por CatalogoVitrina (variantesActivas e imagenes): no consulta.
    $imagen = $producto->imagenes->first();
    $segunda = $producto->imagenes->get(1);
    $agotado = $producto->agotado();
    $comparacion = $producto->precioComparacionDesde();
    // Porcentaje solo para mostrar, con bcmath: el cobro lo recalcula el servidor.
    $precio = $producto->precioDesde();
    $descuento = $comparacion !== null && $precio !== null ? (int) bcdiv(bcmul(bcsub($comparacion, $precio, 2), '100', 2), $comparacion, 0) : 0;
    $nuevo = $producto->created_at !== null && $producto->created_at->gt(now()->subDays(21));
    $url = route('vitrina.producto', ['producto' => $producto->slug]);
    $personalizacion = $tema->personalizacion;

    // Las clases salen de match sobre valores de lista blanca, nunca de la base.
    // El marco lo elige el comercio (o la plantilla); la letra del nombre sigue a la plantilla.
    $tarjeta = $personalizacion->tarjetaEfectiva($estilo);
    $caja = match ($tarjeta) {
        'sombra' => 'rounded-caja bg-white shadow-suave ring-1 ring-stone-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-elevada',
        'plana' => '',
        default => 'overflow-hidden rounded-caja bg-white ring-1 ring-stone-200/70 transition hover:shadow-suave hover:ring-stone-300',
    };
    $marco = $personalizacion->claseFoto($tema->plantilla).match ($tarjeta) { 'sombra' => ' rounded-t-caja', 'plana' => ' rounded-caja', default => '' };
    $cuerpo = match ($tarjeta) {
        'sombra' => 'p-5',
        'plana' => 'pt-4',
        default => 'p-4',
    }.($estilo === 'minimalista' ? ' text-center' : '');
    $nombre = match ($estilo) {
        'moderna' => 'text-base font-semibold text-stone-900',
        'minimalista' => 'text-xs font-medium tracking-[0.18em] text-stone-800 uppercase',
        default => 'text-sm font-semibold text-stone-900',
    };
@endphp
<article data-tarjeta="{{ $tarjeta }}" {{ $attributes->merge(['class' => 'group relative flex flex-col '.$caja]) }}>
    <a href="{{ $url }}" class="flex flex-1 flex-col focus-visible:outline-offset-4">
        <div class="relative overflow-hidden bg-stone-100 {{ $marco }}">
            <x-imagen :public-id="$imagen?->public_id" :ancho="600" :alt="$imagen?->texto_alternativo ?? $producto->nombre"
                class="size-full transition duration-700 ease-out group-hover:scale-[1.04] {{ $agotado ? 'opacity-60 grayscale' : '' }} {{ $segunda && ! $agotado ? 'group-hover:opacity-0' : '' }}" />
            @if ($segunda && ! $agotado)
                {{-- Segunda foto: aparece al pasar el puntero. --}}
                <x-imagen :public-id="$segunda->public_id" :ancho="600" alt="" class="absolute inset-0 size-full opacity-0 transition duration-700 ease-out group-hover:scale-[1.04] group-hover:opacity-100" />
            @endif
            <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
                @if ($agotado)
                    <span class="rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-stone-700 shadow-suave">Agotado</span>
                @elseif ($comparacion)
                    <span class="rounded-full {{ $personalizacion->claseEtiquetaOferta() }} px-2.5 py-1 text-xs font-bold shadow-suave">{{ $descuento > 0 ? '−'.$descuento.' %' : 'Oferta' }}</span>
                @endif
                @if ($nuevo && ! $agotado)
                    <span class="rounded-full bg-stone-900/85 px-2.5 py-1 text-xs font-semibold text-white shadow-suave backdrop-blur">Nuevo</span>
                @endif
                @if ($producto->solo_vitrina)
                    <span class="rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-stone-900 shadow-suave ring-1 ring-stone-900/10">Se compra en tienda</span>
                @endif
            </div>
        </div>
        <div class="flex flex-1 flex-col gap-1.5 {{ $cuerpo }}">
            <h3 class="line-clamp-2 {{ $nombre }}">{{ $producto->nombre }}</h3>
            @if ($producto->descripcion_corta && $personalizacion->mostrarDescripcion)
                <p class="line-clamp-2 text-xs leading-relaxed text-stone-500">{{ $producto->descripcion_corta }}</p>
            @endif
            <x-vitrina.precio :precio="$producto->precioDesde()" :comparacion="$comparacion" :desde="$producto->tienePreciosDistintos()"
                class="mt-auto pt-1 text-sm {{ $estilo === 'minimalista' ? 'justify-center' : '' }}" />
        </div>
    </a>
</article>
