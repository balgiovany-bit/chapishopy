@props(['producto', 'estilo' => 'clasica'])
@php
    // Solo transforma lo ya cargado por CatalogoVitrina (variantesActivas e imagenes): no consulta.
    $imagen = $producto->imagenes->first();
    $agotado = $producto->agotado();
    $comparacion = $producto->precioComparacionDesde();
    $url = route('vitrina.producto', ['producto' => $producto->slug]);

    $caja = match ($estilo) {
        'moderna' => 'rounded-3xl bg-white shadow-suave ring-1 ring-stone-900/5 transition duration-300 hover:-translate-y-1 hover:shadow-elevada',
        'minimalista' => '',
        default => 'tarjeta overflow-hidden transition hover:ring-stone-300',
    };
    $marco = match ($estilo) {
        'moderna' => 'aspect-4/5 rounded-t-3xl',
        'minimalista' => 'aspect-3/4',
        default => 'aspect-square',
    };
    $cuerpo = match ($estilo) {
        'moderna' => 'p-5',
        'minimalista' => 'pt-4 text-center',
        default => 'p-4',
    };
    $nombre = match ($estilo) {
        'moderna' => 'text-base font-semibold text-stone-900',
        'minimalista' => 'text-xs font-medium tracking-[0.18em] text-stone-800 uppercase',
        default => 'text-sm font-semibold text-stone-900',
    };
@endphp
<article {{ $attributes->merge(['class' => 'group relative flex flex-col '.$caja]) }}>
    <a href="{{ $url }}" class="flex flex-1 flex-col focus-visible:outline-offset-4">
        <div class="relative overflow-hidden bg-stone-100 {{ $marco }}">
            <x-imagen :public-id="$imagen?->public_id" :ancho="600" :alt="$imagen?->texto_alternativo ?? $producto->nombre"
                class="size-full transition duration-500 group-hover:scale-[1.04] {{ $agotado ? 'opacity-60 grayscale' : '' }}" />
            @if ($agotado)
                <span class="absolute top-3 left-3 rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-stone-700 shadow-suave">Agotado</span>
            @elseif ($comparacion)
                <span class="absolute top-3 left-3 rounded-full bg-tienda-secundario px-2.5 py-1 text-xs font-semibold text-tienda-secundario-texto shadow-suave">Oferta</span>
            @endif
        </div>
        <div class="flex flex-1 flex-col gap-1.5 {{ $cuerpo }}">
            <h3 class="line-clamp-2 {{ $nombre }}">{{ $producto->nombre }}</h3>
            @if ($producto->descripcion_corta && $estilo !== 'minimalista')
                <p class="line-clamp-1 text-xs text-stone-500">{{ $producto->descripcion_corta }}</p>
            @endif
            <x-vitrina.precio :precio="$producto->precioDesde()" :comparacion="$comparacion" :desde="$producto->tienePreciosDistintos()"
                class="mt-auto pt-1 text-sm {{ $estilo === 'minimalista' ? 'justify-center' : '' }}" />
        </div>
    </a>
</article>
