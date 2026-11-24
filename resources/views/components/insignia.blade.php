@props(['tono' => 'neutro', 'punto' => true])
@php
    $estilos = [
        'exito' => 'bg-marca-50 text-marca-800 ring-marca-600/20',
        'peligro' => 'bg-red-50 text-red-700 ring-red-600/20',
        'aviso' => 'bg-acento-50 text-acento-800 ring-acento-600/25',
        'info' => 'bg-sky-50 text-sky-800 ring-sky-600/20',
        'neutro' => 'bg-stone-100 text-stone-700 ring-stone-500/20',
        'oscuro' => 'bg-stone-900 text-white ring-stone-900',
    ];
    $puntos = [
        'exito' => 'bg-marca-500', 'peligro' => 'bg-red-500', 'aviso' => 'bg-acento-500',
        'info' => 'bg-sky-500', 'neutro' => 'bg-stone-400', 'oscuro' => 'bg-acento-400',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap ring-1 ring-inset '.($estilos[$tono] ?? $estilos['neutro'])]) }}>
    @if ($punto)<span class="size-1.5 rounded-full {{ $puntos[$tono] ?? $puntos['neutro'] }}" aria-hidden="true"></span>@endif
    {{ $slot }}
</span>
