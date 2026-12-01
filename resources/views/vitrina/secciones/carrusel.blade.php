@php
    $diapositivas = $b->lista('diapositivas');
    $total = count($diapositivas);
    $centro = $b->a('alineacion') === 'centro';
    $altura = match ($b->a('altura')) {
        'baja' => 'min-h-[14rem] sm:min-h-[17rem]',
        'alta' => 'min-h-[24rem] sm:min-h-[30rem]',
        'completa' => 'min-h-[min(calc(100svh-4rem),40rem)]',
        default => 'min-h-[18rem] sm:min-h-[23rem]',
    };
    $vertical = in_array($b->a('vertical'), ['abajo', 'arriba'], true) ? $b->a('vertical') : 'centro';
    $velo = [0 => 'bg-black/0', 10 => 'bg-black/10', 20 => 'bg-black/20', 30 => 'bg-black/30', 40 => 'bg-black/40', 50 => 'bg-black/50', 60 => 'bg-black/60', 70 => 'bg-black/70', 80 => 'bg-black/80'][$b->a('oscurecer')] ?? 'bg-black/40';
@endphp
<x-vitrina.seccion :bloque="$b" esquema="oscuro" :espacio="false" :pegada="$primero">
    <div class="relative" data-carrusel data-automatico="{{ $b->a('automatico') && $total > 1 ? 'si' : 'no' }}" data-segundos="{{ $b->a('segundos') }}"
        aria-roledescription="carrusel" aria-label="Novedades de {{ $tiendaPublica->nombre }}">
        <div class="carrusel-pista" data-carrusel-pista tabindex="0">
            @foreach ($diapositivas as $indice => $d)
                @php
                    $imagen = $d['imagen'] ? $almacen->url($d['imagen'], 1600) : null;
                @endphp
                <div class="relative isolate flex w-full shrink-0 snap-start overflow-hidden bg-stone-900 text-white {{ $altura }}"
                    role="group" aria-roledescription="diapositiva" aria-label="{{ $indice + 1 }} de {{ $total }}" data-diapositiva>
                    @if ($imagen)
                        <img src="{{ $imagen }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" @if ($indice > 0 || ! $primero) loading="lazy" @endif decoding="async">
                        <div class="absolute inset-0 -z-10 {{ $velo }}" aria-hidden="true"></div>
                    @else
                        <div class="tejido absolute inset-0 -z-20 bg-tienda" aria-hidden="true"></div>
                        <div class="destello absolute -top-32 -right-20 -z-10 size-[28rem] rounded-full bg-tienda-secundario/40 blur-3xl" aria-hidden="true"></div>
                    @endif
                    <div class="absolute inset-x-0 bottom-0 -z-10 h-2/3 bg-linear-to-t from-black/45 to-transparent" aria-hidden="true"></div>
                    <div data-texto-vertical="{{ $vertical }}" @class([
                        'mx-auto flex w-full max-w-7xl px-6 pt-12 pb-20 sm:px-12 sm:pt-16 sm:pb-24',
                        'items-center' => $vertical === 'centro',
                        'items-end' => $vertical === 'abajo',
                        'items-start' => $vertical === 'arriba',
                        'justify-center text-center' => $centro,
                    ])>
                        <div @class(['max-w-2xl', 'mx-auto' => $centro])>
                            @if ($d['antetitulo'] !== '')
                                <p class="inline-flex rounded-full bg-white/10 px-3.5 py-1.5 text-[11px] font-semibold tracking-[0.2em] uppercase ring-1 ring-white/25 backdrop-blur">{{ $d['antetitulo'] }}</p>
                            @endif
                            @if ($d['titulo'] !== '')
                                @if ($primero && $indice === 0)
                                    <h1 class="font-titulos mt-5 text-3xl leading-[1.1] font-semibold tracking-tight text-balance sm:text-5xl">{{ $d['titulo'] }}</h1>
                                @else
                                    <h2 class="font-titulos mt-5 text-3xl leading-[1.1] font-semibold tracking-tight text-balance sm:text-5xl">{{ $d['titulo'] }}</h2>
                                @endif
                            @endif
                            @if ($d['subtitulo'] !== '')
                                <p class="mt-4 text-base leading-relaxed text-pretty opacity-85 sm:text-lg">{{ $d['subtitulo'] }}</p>
                            @endif
                            <div @class(['mt-8 flex', 'justify-center' => $centro])>
                                <x-vitrina.boton-seccion :enlace="$d['boton_enlace']" :texto="$d['boton_texto']" :enlaces="$enlaces" class="px-7 py-3.5 text-base" />
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($total > 1)
            <div class="pointer-events-none absolute inset-x-0 bottom-6 flex items-center justify-center gap-2">
                @foreach ($diapositivas as $indice => $d)
                    <button type="button" data-carrusel-punto="{{ $indice }}" aria-label="Ir a la diapositiva {{ $indice + 1 }}" @if ($indice === 0) aria-current="true" @endif
                        class="pointer-events-auto h-2 w-2 rounded-full bg-white/50 transition-all aria-[current=true]:w-7 aria-[current=true]:bg-white"></button>
                @endforeach
            </div>
            <button type="button" data-carrusel-anterior aria-label="Diapositiva anterior"
                class="absolute top-1/2 left-4 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/30 sm:grid">
                <x-icono nombre="chevron-izquierda" clase="size-5" />
            </button>
            <button type="button" data-carrusel-siguiente aria-label="Diapositiva siguiente"
                class="absolute top-1/2 right-4 hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-white/15 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/30 sm:grid">
                <x-icono nombre="chevron-derecha" clase="size-5" />
            </button>
        @endif
    </div>
</x-vitrina.seccion>
