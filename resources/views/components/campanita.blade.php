@props(['href', 'pendientes' => 0, 'oscuro' => false])
@php
    $etiqueta = match (true) {
        $pendientes === 0 => 'Notificaciones',
        $pendientes === 1 => '1 notificación sin leer',
        default => "{$pendientes} notificaciones sin leer",
    };
@endphp
{{-- La campanita: enlace a la lista de avisos, con el número de no leídos. --}}
<a href="{{ $href }}" data-campanita title="{{ $etiqueta }}" aria-label="{{ $etiqueta }}"
    {{ $attributes->merge(['class' => 'relative inline-grid place-items-center rounded-lg p-2 '.($oscuro ? 'text-stone-400 hover:bg-white/5 hover:text-white' : 'text-stone-500 hover:bg-stone-100 hover:text-stone-800')]) }}>
    <x-icono nombre="campana" />
    @if ($pendientes > 0)
        <span class="absolute -top-0.5 -right-0.5 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-red-600 px-1 text-[10px] leading-none font-bold text-white tabular-nums ring-2 {{ $oscuro ? 'ring-stone-950' : 'ring-white' }}" aria-hidden="true">{{ $pendientes > 99 ? '99+' : $pendientes }}</span>
    @endif
</a>
