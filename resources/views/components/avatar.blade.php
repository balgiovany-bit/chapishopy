@props(['nombre', 'tamano' => 'size-9', 'oscuro' => false])
@php
    $partes = preg_split('/\s+/', trim($nombre)) ?: [];
    $iniciales = mb_strtoupper(mb_substr($partes[0] ?? '?', 0, 1).mb_substr($partes[1] ?? '', 0, 1));
@endphp
<span {{ $attributes->merge(['class' => "grid {$tamano} shrink-0 place-items-center rounded-full text-xs font-semibold ".($oscuro ? 'bg-acento-400 text-stone-950' : 'bg-marca-100 text-marca-800 ring-1 ring-marca-200')]) }} aria-hidden="true">{{ $iniciales }}</span>
