@props(['serie'])
@php
    /*
     * Columnas agrupadas: cobrado contra gastos por mes. Un solo eje, en
     * quetzales. La geometría usa float solo para dibujar; los montos que se
     * leen (tooltip, etiquetas, tabla) salen de las cadenas bcmath.
     */
    $ancho = 640; $alto = 240;
    $izq = 64; $der = 8; $arriba = 16; $abajo = 28;
    $areaAncho = $ancho - $izq - $der; $areaAlto = $alto - $arriba - $abajo;

    $maximo = max(1.0, ...array_map(fn ($m) => max((float) $m['cobrado'], (float) $m['gastos']), $serie));
    $magnitud = 10 ** floor(log10($maximo / 4));
    $paso = collect([1, 2, 2.5, 5, 10])->map(fn ($f) => $f * $magnitud)->first(fn ($p) => $p * 4 >= $maximo) ?? 10 * $magnitud;
    $tope = $paso * 4;

    $n = count($serie);
    $grupo = $areaAncho / max(1, $n);
    $barra = min(24, $grupo * 0.32);
    $y = fn (float $v) => $arriba + $areaAlto - ($v / $tope) * $areaAlto;

    // Columna con las esquinas de arriba redondeadas (4 px), apoyada en la línea base.
    $columna = function (float $x, float $valor) use ($y, $barra, $arriba, $areaAlto) {
        $base = $arriba + $areaAlto;
        $techo = $y($valor);
        $alturaBarra = $base - $techo;
        if ($alturaBarra < 0.5) {
            return null;
        }
        $r = min(4, $alturaBarra, $barra / 2);

        return sprintf('M%.1f %.1fV%.1fQ%.1f %.1f %.1f %.1fH%.1fQ%.1f %.1f %.1f %.1fV%.1fZ',
            $x, $base, $techo + $r, $x, $techo, $x + $r, $techo, $x + $barra - $r, $x + $barra, $techo, $x + $barra, $techo + $r, $base);
    };
    $q = fn (string $monto) => App\Servicios\Dinero::formatear($monto);
    $etiquetaEje = fn (float $v) => 'Q'.($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1, '.', ','), '0'), '.').' mil' : number_format($v, 0, '.', ','));
@endphp
<figure {{ $attributes->merge(['class' => 'relative']) }} data-grafica>
    <figcaption class="flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-stone-600">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background:#257de0"></span>Cobrado</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm" style="background:#f47230"></span>Gastos</span>
    </figcaption>

    <svg viewBox="0 0 {{ $ancho }} {{ $alto }}" class="mt-3 h-auto w-full" role="img"
        aria-label="Cobrado contra gastos de los últimos {{ $n }} meses, en quetzales. La tabla de abajo tiene los mismos datos.">
        @foreach (range(0, 4) as $i)
            @php $valor = $paso * $i; @endphp
            <line x1="{{ $izq }}" x2="{{ $ancho - $der }}" y1="{{ $y($valor) }}" y2="{{ $y($valor) }}" stroke="{{ $i === 0 ? '#a8a29e' : '#e7e5e4' }}" stroke-width="1" />
            <text x="{{ $izq - 8 }}" y="{{ $y($valor) + 4 }}" text-anchor="end" font-size="11" fill="#666666">{{ $etiquetaEje($valor) }}</text>
        @endforeach

        @foreach ($serie as $i => $mes)
            @php
                $centro = $izq + $grupo * $i + $grupo / 2;
                $xCobrado = $centro - $barra - 1;
                $xGastos = $centro + 1;
                $ultimo = $i === $n - 1;
            @endphp
            @if ($d = $columna($xCobrado, (float) $mes['cobrado']))
                <path d="{{ $d }}" fill="#257de0" />
            @endif
            @if ($d = $columna($xGastos, (float) $mes['gastos']))
                <path d="{{ $d }}" fill="#f47230" />
            @endif
            @if ($ultimo)
                {{-- Etiqueta directa solo en el mes en curso. --}}
                <text x="{{ $xCobrado + $barra }}" y="{{ $y((float) $mes['cobrado']) - 6 }}" text-anchor="end" font-size="10" fill="#191919">{{ $q($mes['cobrado']) }}</text>
                <text x="{{ $xGastos }}" y="{{ $y((float) $mes['gastos']) - 6 }}" text-anchor="start" font-size="10" fill="#191919">{{ $q($mes['gastos']) }}</text>
            @endif
            <text x="{{ $centro }}" y="{{ $alto - 8 }}" text-anchor="middle" font-size="11" fill="#666666">{{ $mes['mes']->translatedFormat('M') }}</text>
            {{-- Zona sensible del mes entero, más grande que las columnas. --}}
            <rect x="{{ $izq + $grupo * $i }}" y="{{ $arriba }}" width="{{ $grupo }}" height="{{ $areaAlto }}" fill="transparent" tabindex="0"
                data-punto data-titulo="{{ ucfirst($mes['mes']->translatedFormat('F Y')) }}"
                data-lineas='@json(['Cobrado: '.$q($mes['cobrado']), 'Gastos: '.$q($mes['gastos']), 'Balance: '.$q($mes['balance'])])'
                aria-label="{{ ucfirst($mes['mes']->translatedFormat('F Y')) }}: cobrado {{ $q($mes['cobrado']) }}, gastos {{ $q($mes['gastos']) }}, balance {{ $q($mes['balance']) }}" />
        @endforeach
    </svg>
    <div data-tooltip hidden class="pointer-events-none absolute z-10 min-w-40 rounded-lg bg-white px-3 py-2 text-xs text-stone-700 shadow-lg ring-1 ring-stone-200"></div>

    <details class="mt-3 text-sm">
        <summary class="cursor-pointer text-xs font-semibold text-marca-700">Ver los datos en tabla</summary>
        <table class="mt-2 w-full text-left text-xs">
            <thead class="text-stone-500">
                <tr><th class="py-1.5 font-medium">Mes</th><th class="py-1.5 text-right font-medium">Cobrado</th><th class="py-1.5 text-right font-medium">Gastos</th><th class="py-1.5 text-right font-medium">Balance</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100 text-stone-800">
                @foreach ($serie as $mes)
                    <tr>
                        <td class="py-1.5">{{ ucfirst($mes['mes']->translatedFormat('F Y')) }}</td>
                        <td class="py-1.5 text-right"><x-dinero :monto="$mes['cobrado']" /></td>
                        <td class="py-1.5 text-right"><x-dinero :monto="$mes['gastos']" /></td>
                        <td @class(['py-1.5 text-right font-semibold', 'text-red-700' => bccomp($mes['balance'], '0', 2) < 0])><x-dinero :monto="$mes['balance']" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </details>
</figure>
