@php
    $fotos = $b->lista('elementos');
    $mosaico = $b->a('estilo') === 'mosaico' && count($fotos) >= 3;
@endphp
<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" centro class="mb-10" />
        <div @class(['grid gap-3 sm:gap-4', 'grid-cols-2 lg:grid-cols-4 lg:auto-rows-[16rem]' => $mosaico, 'grid-cols-2 lg:grid-cols-4' => ! $mosaico])>
            @foreach ($fotos as $indice => $f)
                @php
                    $url = $f['enlace'] !== '' ? $enlaces->url($f['enlace']) : null;
                    $externo = $enlaces->esExterno($f['enlace']);
                    $grande = $mosaico && $indice === 0;
                @endphp
                <{{ $url ? 'a' : 'div' }} @if ($url) href="{{ $url }}" @if ($externo) target="_blank" rel="noopener noreferrer" @endif @endif
                    @class([
                        'revelar group relative isolate flex items-end overflow-hidden rounded-caja bg-tienda p-4 text-white',
                        'col-span-2 row-span-2 aspect-square lg:aspect-auto' => $grande,
                        'aspect-square lg:aspect-auto' => $mosaico && ! $grande,
                        'aspect-square' => ! $mosaico,
                    ])>
                    @if ($f['imagen'])
                        <img src="{{ $almacen->url($f['imagen'], $grande ? 1600 : 800) }}" alt="{{ $f['texto'] }}" loading="lazy" decoding="async"
                            class="absolute inset-0 -z-20 size-full object-cover transition duration-700 group-hover:scale-105">
                    @else
                        <div class="tejido absolute inset-0 -z-20" aria-hidden="true"></div>
                    @endif
                    @if ($f['texto'] !== '')
                        <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/55 to-transparent" aria-hidden="true"></div>
                        <span @class(['font-titulos font-semibold tracking-tight', 'text-2xl sm:text-3xl' => $grande, 'text-lg' => ! $grande])>{{ $f['texto'] }}</span>
                    @endif
                </{{ $url ? 'a' : 'div' }}>
            @endforeach
        </div>
    </div>
</x-vitrina.seccion>
