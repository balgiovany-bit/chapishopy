@props(['enlace' => '', 'texto' => '', 'enlaces', 'variante' => 'principal'])
@php
    // Sin texto o sin destino que resuelva (una categoría borrada, por ejemplo), no hay botón.
    $url = $texto !== '' ? $enlaces->url((string) $enlace) : null;
@endphp
@if ($url)
    <a href="{{ $url }}" @if ($enlaces->esExterno((string) $enlace)) target="_blank" rel="noopener noreferrer" @endif
        {{ $attributes->merge(['class' => 'group '.($variante === 'contorno' ? 'boton-seccion-contorno' : 'boton-seccion')]) }}>
        <span>{{ $texto }}</span>
        @if ($variante === 'principal')
            <x-icono nombre="flecha-derecha" clase="size-4 transition-transform group-hover:translate-x-0.5" />
        @endif
    </a>
@endif
