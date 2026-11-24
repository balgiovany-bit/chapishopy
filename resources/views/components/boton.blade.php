@props(['variante' => 'primario', 'href' => null, 'tipo' => 'submit', 'icono' => null, 'chico' => false])
@php
    $clases = 'boton boton-'.$variante.($chico ? ' boton-chico' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $clases]) }}>
        @if ($icono)<x-icono :nombre="$icono" clase="{{ $chico ? 'size-4' : 'size-4.5' }} -ml-0.5" />@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $tipo }}" {{ $attributes->merge(['class' => $clases]) }}>
        @if ($icono)<x-icono :nombre="$icono" clase="{{ $chico ? 'size-4' : 'size-4.5' }} -ml-0.5" />@endif
        {{ $slot }}
    </button>
@endif
