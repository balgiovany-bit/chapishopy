@php
    $imagen = $b->a('imagen') ? $almacen->url($b->a('imagen'), 1600) : null;
    $caja = $b->a('ancho') === 'caja';
    $centro = $b->a('alineacion') === 'centro';
    // Clases completas escritas aquí para que Tailwind las genere; la elección sale de listas blancas.
    $altura = match ($b->a('altura')) {
        'baja' => 'min-h-[14rem] sm:min-h-[17rem]',
        'alta' => 'min-h-[24rem] sm:min-h-[30rem]',
        // Con tope: en un monitor grande, «pantalla completa» era un muro de color.
        'completa' => 'min-h-[min(calc(100svh-4rem),40rem)]',
        default => 'min-h-[18rem] sm:min-h-[23rem]',
    };
    $vertical = in_array($b->a('vertical'), ['abajo', 'arriba'], true) ? $b->a('vertical') : 'centro';
    $velo = [0 => 'bg-black/0', 10 => 'bg-black/10', 20 => 'bg-black/20', 30 => 'bg-black/30', 40 => 'bg-black/40', 50 => 'bg-black/50', 60 => 'bg-black/60', 70 => 'bg-black/70', 80 => 'bg-black/80'][$b->a('oscurecer')] ?? 'bg-black/40';
    $esquema = $imagen ? 'oscuro' : $b->a('esquema');
@endphp
<x-vitrina.seccion :bloque="$b" :esquema="$esquema" :espacio="false" :pegada="$primero && ! $caja" @class(['bg-transparent!' => $caja])>
    <div @class(['mx-auto max-w-7xl px-5 pt-4 sm:px-8 sm:pt-6' => $caja])>
        <div @class([
            'relative isolate flex overflow-hidden', $altura,
            'rounded-caja' => $caja,
            'bg-stone-900 text-white' => $imagen,
            'bg-tienda text-tienda-texto' => ! $imagen && $esquema === 'color',
            'bg-tienda-secundario text-tienda-secundario-texto' => ! $imagen && $esquema === 'acento',
            'bg-stone-950 text-white' => ! $imagen && $esquema === 'oscuro',
            'bg-tienda/8 text-stone-900' => ! $imagen && in_array($esquema, ['tenue', 'claro', 'blanco'], true),
        ])>
            @if ($imagen)
                <img src="{{ $imagen }}" alt="" class="portada-imagen absolute inset-0 -z-20 size-full object-cover" @if ($primero) fetchpriority="high" @else loading="lazy" @endif decoding="async">
                <div class="absolute inset-0 -z-10 {{ $velo }}" aria-hidden="true"></div>
                <div class="absolute inset-x-0 bottom-0 -z-10 h-2/3 bg-linear-to-t from-black/45 to-transparent" aria-hidden="true"></div>
            @else
                <div @class(['absolute inset-0 -z-10', 'tejido' => in_array($esquema, ['color', 'oscuro', 'acento'], true), 'tejido-suave' => ! in_array($esquema, ['color', 'oscuro', 'acento'], true)]) aria-hidden="true"></div>
                <div class="destello absolute -top-32 -right-20 -z-10 size-[28rem] rounded-full bg-tienda-secundario/35 blur-3xl" aria-hidden="true"></div>
                <div class="destello absolute -bottom-40 -left-24 -z-10 size-[24rem] rounded-full bg-white/20 blur-3xl" aria-hidden="true"></div>
            @endif

            <div data-texto-vertical="{{ $vertical }}" @class([
                'mx-auto flex w-full max-w-7xl px-6 py-10 sm:px-12 sm:py-14',
                'items-center' => $vertical === 'centro',
                'items-end' => $vertical === 'abajo',
                'items-start' => $vertical === 'arriba',
                'justify-center text-center' => $centro,
            ])>
                <div @class(['revelar max-w-2xl', 'mx-auto' => $centro])>
                    @if ($b->a('mostrar_logo') && $tema->logo)
                        {{-- Placa clara: el logo se ve igual sobre una foto o sobre cualquier color. --}}
                        <span data-logo-portada @class(['mb-6 inline-flex rounded-caja bg-white/95 p-3 shadow-elevada ring-1 ring-black/5 sm:p-4', 'mx-auto' => $centro])>
                            <img src="{{ $almacen->url($tema->logo, 800) }}" alt="{{ $tiendaPublica->nombre }}" class="h-20 max-w-64 w-auto object-contain sm:h-28 sm:max-w-80" decoding="async">
                        </span>
                    @endif
                    @if ($b->texto('antetitulo') !== '')
                        <p class="inline-flex items-center rounded-full bg-white/10 px-3.5 py-1.5 text-[11px] font-semibold tracking-[0.2em] uppercase ring-1 ring-current/20 backdrop-blur">{{ $b->texto('antetitulo') }}</p>
                    @endif
                    @if ($primero)
                        <h1 class="font-titulos mt-5 text-3xl leading-[1.1] font-semibold tracking-tight text-balance sm:text-5xl">{{ $b->texto('titulo') ?: $tiendaPublica->nombre }}</h1>
                    @else
                        <h2 class="font-titulos mt-5 text-3xl leading-[1.1] font-semibold tracking-tight text-balance sm:text-5xl">{{ $b->texto('titulo') ?: $tiendaPublica->nombre }}</h2>
                    @endif
                    @if ($b->texto('subtitulo') !== '')
                        <p @class(['mt-4 max-w-xl text-base leading-relaxed text-pretty whitespace-pre-line opacity-85 sm:text-lg', 'mx-auto' => $centro])>{{ $b->texto('subtitulo') }}</p>
                    @endif
                    <div @class(['mt-6 flex flex-wrap gap-3', 'justify-center' => $centro])>
                        <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" class="px-6 py-3 text-base" />
                        <x-vitrina.boton-seccion :enlace="$b->texto('boton2_enlace')" :texto="$b->texto('boton2_texto')" :enlaces="$enlaces" variante="contorno" class="px-6 py-3 text-base" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-vitrina.seccion>
