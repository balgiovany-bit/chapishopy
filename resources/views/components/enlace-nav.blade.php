@props(['href', 'activo' => false, 'icono', 'oscuro' => false, 'proximamente' => false])
@php
    $clases = match (true) {
        $proximamente => $oscuro ? 'text-stone-500 cursor-default' : 'text-stone-400 cursor-default',
        $oscuro && $activo => 'bg-white/10 text-white',
        $oscuro => 'text-stone-300 hover:bg-white/5 hover:text-white',
        $activo => 'bg-marca-50 text-marca-800 ring-1 ring-marca-100',
        default => 'text-stone-600 hover:bg-stone-100 hover:text-stone-900',
    };
@endphp
@if ($proximamente)
    <span {{ $attributes->merge(['class' => 'enlace-nav '.$clases]) }} aria-disabled="true">
        <x-icono :nombre="$icono" clase="size-5 shrink-0 opacity-70" />
        <span class="flex-1">{{ $slot }}</span>
        <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold tracking-wide uppercase {{ $oscuro ? 'bg-white/5 text-stone-500' : 'bg-stone-100 text-stone-400' }}">Pronto</span>
    </span>
@else
    <a href="{{ $href }}" @if ($activo) aria-current="page" @endif {{ $attributes->merge(['class' => 'enlace-nav '.$clases]) }}>
        <x-icono :nombre="$icono" clase="size-5 shrink-0 {{ $activo ? ($oscuro ? 'text-acento-300' : 'text-marca-600') : 'opacity-80' }}" />
        <span class="flex-1">{{ $slot }}</span>
    </a>
@endif
