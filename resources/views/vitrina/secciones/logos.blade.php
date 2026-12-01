@php
    $grises = (bool) $b->a('grises');
@endphp
<x-vitrina.seccion :bloque="$b" class="py-12! sm:py-16!">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        @if ($b->texto('titulo') !== '')
            <p class="revelar text-center text-xs font-semibold tracking-[0.2em] uppercase opacity-60">{{ $b->texto('titulo') }}</p>
        @endif
        <ul class="revelar mt-8 flex flex-wrap items-center justify-center gap-x-12 gap-y-8 sm:gap-x-16">
            @foreach ($b->lista('elementos') as $logo)
                @php
                    $url = $logo['enlace'] !== '' ? $enlaces->url($logo['enlace']) : null;
                @endphp
                <li>
                    <{{ $url ? 'a' : 'span' }} @if ($url) href="{{ $url }}" @if ($enlaces->esExterno($logo['enlace'])) target="_blank" rel="noopener noreferrer" @endif @endif
                        @class(['block transition duration-300', 'opacity-60 grayscale hover:opacity-100 hover:grayscale-0' => $grises])>
                        @if ($logo['imagen'])
                            <img src="{{ $almacen->url($logo['imagen'], 400) }}" alt="{{ $logo['nombre'] }}" loading="lazy" decoding="async" class="h-10 w-auto max-w-40 object-contain sm:h-12">
                        @else
                            <span class="font-titulos text-xl font-semibold tracking-tight sm:text-2xl">{{ $logo['nombre'] }}</span>
                        @endif
                    </{{ $url ? 'a' : 'span' }}>
                </li>
            @endforeach
        </ul>
    </div>
</x-vitrina.seccion>
