@php
    $imagen = $b->a('imagen') ? $almacen->url($b->a('imagen'), 1600) : null;
@endphp
<x-vitrina.seccion :bloque="$b" :espacio="false" class="bg-transparent! py-10 sm:py-14">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <div @class([
            'revelar relative isolate grid overflow-hidden rounded-caja',
            'lg:grid-cols-2' => $imagen,
            'bg-stone-950 text-white' => $b->a('esquema') === 'oscuro',
            'bg-tienda text-tienda-texto' => $b->a('esquema') === 'color',
            'bg-tienda-secundario text-tienda-secundario-texto' => $b->a('esquema') === 'acento',
            'bg-tienda/8 text-stone-900' => in_array($b->a('esquema'), ['claro', 'tenue'], true),
            'bg-white text-stone-900 ring-1 ring-stone-200' => $b->a('esquema') === 'blanco',
        ]) data-esquema="{{ $b->a('esquema') }}">
            <div class="destello absolute -top-24 -left-24 -z-10 size-96 rounded-full bg-tienda-secundario/30 blur-3xl" aria-hidden="true"></div>
            <div class="relative px-7 py-12 sm:px-14 sm:py-16">
                @if ($b->texto('antetitulo') !== '')
                    <p class="inline-flex rounded-full px-3.5 py-1.5 text-[11px] font-semibold tracking-[0.2em] uppercase ring-1 ring-current/25">{{ $b->texto('antetitulo') }}</p>
                @endif
                <h2 class="font-titulos mt-5 text-3xl font-semibold tracking-tight text-balance sm:text-5xl">{{ $b->texto('titulo') }}</h2>
                @if ($b->texto('texto') !== '')
                    <p class="mt-4 max-w-xl text-base leading-relaxed whitespace-pre-line opacity-80 sm:text-lg">{{ $b->texto('texto') }}</p>
                @endif

                @if ($datos['fin'])
                    <div class="mt-8 flex gap-3 sm:gap-4" data-cuenta-regresiva="{{ $datos['fin'] }}" role="timer" aria-live="off">
                        @foreach (['dias' => 'Días', 'horas' => 'Horas', 'minutos' => 'Min', 'segundos' => 'Seg'] as $unidad => $etiqueta)
                            <div class="min-w-16 rounded-2xl bg-current/8 px-3 py-3 text-center ring-1 ring-current/15 sm:min-w-20">
                                <span class="block font-titulos text-3xl font-semibold tabular-nums sm:text-4xl" data-unidad="{{ $unidad }}">--</span>
                                <span class="mt-1 block text-[11px] font-semibold tracking-widest uppercase opacity-70">{{ $etiqueta }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="mt-8">
                    <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" class="px-7 py-3.5 text-base" />
                </div>
            </div>
            @if ($imagen)
                <div class="relative min-h-64">
                    <img src="{{ $imagen }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                </div>
            @endif
        </div>
    </div>
</x-vitrina.seccion>
