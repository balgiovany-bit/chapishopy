@props(['serie', 'porMes' => false])
{{--
    Ventas por día (o por mes) en SVG: las alturas son atributos, no estilos en
    línea, porque la CSP no los permite. Cada columna tiene su detalle al pasar
    el puntero y la tabla queda debajo para quien no ve la gráfica.
--}}
@php
    use App\Servicios\Dinero;
    $cantidad = count($serie);
    // Etiquetas del eje: unas siete, para que no se encimen.
    $cada = max(1, (int) ceil($cantidad / 7));
@endphp
<svg class="mt-4 h-48 w-full" viewBox="0 0 {{ $cantidad * 10 }} 100" preserveAspectRatio="none" role="img" aria-label="Ventas {{ $porMes ? 'por mes' : 'por día' }}; el detalle está en la tabla de abajo">
    <line x1="0" y1="100" x2="{{ $cantidad * 10 }}" y2="100" class="stroke-stone-300" stroke-width="0.6" vector-effect="non-scaling-stroke" />
    @foreach ($serie as $i => $punto)
        @php($alto = $punto['proporcion'] === 0 && $punto['pedidos'] > 0 ? 1 : $punto['proporcion'])
        <rect x="{{ $i * 10 + 1 }}" y="{{ 100 - $alto }}" width="8" height="{{ $alto }}" class="fill-marca-600 transition hover:fill-marca-800">
            <title>{{ $punto['detalle'] }}: {{ Dinero::formatear($punto['monto']) }} ({{ $punto['pedidos'] }} {{ $punto['pedidos'] === 1 ? 'pedido' : 'pedidos' }})</title>
        </rect>
        {{-- Zona sensible de toda la columna, para que el detalle salga aunque la barra sea baja. --}}
        <rect x="{{ $i * 10 }}" y="0" width="10" height="100" fill="transparent">
            <title>{{ $punto['detalle'] }}: {{ Dinero::formatear($punto['monto']) }} ({{ $punto['pedidos'] }} {{ $punto['pedidos'] === 1 ? 'pedido' : 'pedidos' }})</title>
        </rect>
    @endforeach
</svg>
<div class="mt-1 flex text-[11px] text-stone-500 tabular-nums" aria-hidden="true">
    @foreach ($serie as $i => $punto)
        <span class="flex-1 text-center">{{ $i % $cada === 0 || $i === $cantidad - 1 ? $punto['etiqueta'] : '' }}</span>
    @endforeach
</div>
<details class="mt-3 text-sm">
    <summary class="cursor-pointer text-marca-700 hover:underline">Ver como tabla</summary>
    <div class="mt-2 max-h-72 overflow-y-auto">
        <table class="w-full text-left">
            <thead class="text-xs text-stone-500"><tr><th class="py-1 font-medium">{{ $porMes ? 'Mes' : 'Día' }}</th><th class="py-1 text-right font-medium">Pedidos</th><th class="py-1 text-right font-medium">Ventas</th></tr></thead>
            <tbody class="divide-y divide-stone-100">
                @foreach ($serie as $punto)
                    <tr><td class="py-1 text-stone-700">{{ $punto['detalle'] }}</td><td class="py-1 text-right tabular-nums">{{ $punto['pedidos'] }}</td><td class="py-1 text-right tabular-nums">{{ Dinero::formatear($punto['monto']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
</details>
