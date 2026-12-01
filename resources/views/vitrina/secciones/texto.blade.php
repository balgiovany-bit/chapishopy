@php
    $centro = $b->a('alineacion') === 'centro';
    $grande = $b->a('tamano') === 'grande';
@endphp
<x-vitrina.seccion :bloque="$b" @class(['py-20! sm:py-32!' => $grande])>
    <div @class(['revelar mx-auto max-w-4xl px-5 sm:px-8', 'text-center' => $centro])>
        @if ($b->texto('antetitulo') !== '')
            <p class="antetitulo-seccion text-xs font-semibold tracking-[0.2em] uppercase">{{ $b->texto('antetitulo') }}</p>
        @endif
        @if ($b->texto('titulo') !== '')
            <h2 @class([
                'font-titulos mt-3 font-semibold tracking-tight text-balance',
                'text-4xl leading-[1.05] sm:text-6xl' => $grande,
                'text-3xl sm:text-4xl' => ! $grande,
            ])>{{ $b->texto('titulo') }}</h2>
        @endif
        @if ($b->texto('texto') !== '')
            <p @class([
                'mt-6 leading-relaxed text-pretty whitespace-pre-line opacity-80',
                'text-lg sm:text-2xl' => $grande,
                'text-base sm:text-lg' => ! $grande,
                'mx-auto max-w-3xl' => $centro,
                'max-w-3xl' => ! $centro,
            ])>{{ $b->texto('texto') }}</p>
        @endif
        <div class="mt-8">
            <x-vitrina.boton-seccion :enlace="$b->texto('boton_enlace')" :texto="$b->texto('boton_texto')" :enlaces="$enlaces" />
        </div>
    </div>
</x-vitrina.seccion>
