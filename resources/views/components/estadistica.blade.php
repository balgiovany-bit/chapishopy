@props(['etiqueta', 'valor', 'icono' => 'grafica', 'detalle' => null, 'tono' => 'marca'])
@php
    $tonos = [
        'marca' => 'bg-marca-50 text-marca-700 ring-marca-100',
        'acento' => 'bg-acento-50 text-acento-700 ring-acento-100',
        'peligro' => 'bg-red-50 text-red-600 ring-red-100',
        'neutro' => 'bg-stone-100 text-stone-600 ring-stone-200',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'tarjeta p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-stone-600">{{ $etiqueta }}</p>
        <span class="grid size-9 place-items-center rounded-lg ring-1 {{ $tonos[$tono] ?? $tonos['marca'] }}">
            <x-icono :nombre="$icono" clase="size-5" />
        </span>
    </div>
    <p class="mt-3 text-3xl font-bold tracking-tight text-stone-900 tabular-nums">{{ $valor }}</p>
    @if ($detalle)
        <p class="mt-1 text-xs text-stone-500">{{ $detalle }}</p>
    @endif
</div>
