@props(['monto', 'moneda' => 'Q'])
@php
    // Formato sin pasar por float: el monto llega como cadena DECIMAL(12,2).
    [$entero, $decimales] = array_pad(explode('.', (string) $monto, 2), 2, '00');
    $negativo = str_starts_with($entero, '-');
    $entero = ltrim($entero, '-');
    $entero = strrev(implode(',', str_split(strrev($entero), 3)));
    $decimales = str_pad(substr($decimales, 0, 2), 2, '0');
@endphp
<span {{ $attributes->merge(['class' => 'tabular-nums']) }}>{{ $negativo ? '-' : '' }}{{ $moneda }}{{ $entero }}.{{ $decimales }}</span>
