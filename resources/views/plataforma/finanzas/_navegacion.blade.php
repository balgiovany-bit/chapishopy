{{-- Pestañas de finanzas. --}}
@php
    $pestanas = [
        ['plataforma.finanzas.index', 'Balance', 'grafica', 'plataforma.finanzas.index'],
        ['plataforma.finanzas.cobros.index', 'Cobros', 'tarjeta', 'plataforma.finanzas.cobros.*'],
        ['plataforma.finanzas.gastos.index', 'Gastos', 'documento', 'plataforma.finanzas.gastos.*'],
        ['plataforma.finanzas.simulador', 'Diagnóstico de ofertas', 'etiqueta', 'plataforma.finanzas.simulador'],
    ];
@endphp
<nav class="mt-6 flex gap-1 overflow-x-auto border-b border-stone-200" aria-label="Secciones de finanzas">
    @foreach ($pestanas as [$ruta, $texto, $icono, $patron])
        @php $activa = request()->routeIs($patron); @endphp
        <a href="{{ route($ruta) }}" @if ($activa) aria-current="page" @endif
            @class([
                '-mb-px flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-semibold transition',
                'border-marca-600 text-marca-700' => $activa,
                'border-transparent text-stone-500 hover:text-stone-800' => ! $activa,
            ])>
            <x-icono :nombre="$icono" clase="size-4" />{{ $texto }}
        </a>
    @endforeach
</nav>
