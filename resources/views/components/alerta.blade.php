@props(['tipo' => 'info', 'titulo' => null, 'descartable' => false])
@php
    $estilos = [
        'exito' => ['caja' => 'bg-marca-50 ring-marca-200 text-marca-900', 'icono' => 'check-circulo', 'color' => 'text-marca-600'],
        'error' => ['caja' => 'bg-red-50 ring-red-200 text-red-900', 'icono' => 'alerta', 'color' => 'text-red-600'],
        'aviso' => ['caja' => 'bg-acento-50 ring-acento-200 text-acento-900', 'icono' => 'alerta', 'color' => 'text-acento-600'],
        'info' => ['caja' => 'bg-sky-50 ring-sky-200 text-sky-900', 'icono' => 'info', 'color' => 'text-sky-600'],
    ][$tipo] ?? null;
@endphp
<div role="{{ $tipo === 'error' ? 'alert' : 'status' }}" data-alerta="{{ $tipo }}"
    {{ $attributes->merge(['class' => 'animate-aparecer flex gap-3 rounded-xl p-4 text-sm ring-1 ring-inset '.$estilos['caja']]) }}>
    <x-icono :nombre="$estilos['icono']" clase="size-5 shrink-0 {{ $estilos['color'] }}" />
    <div class="min-w-0 flex-1">
        @if ($titulo)<p class="font-semibold">{{ $titulo }}</p>@endif
        <div class="{{ $titulo ? 'mt-1 opacity-90' : '' }}">{{ $slot }}</div>
    </div>
    @if ($descartable)
        <button type="button" data-alerta-cerrar class="-m-1 self-start rounded-md p-1 opacity-60 hover:opacity-100" aria-label="Cerrar aviso">
            <x-icono nombre="cerrar" clase="size-4" />
        </button>
    @endif
</div>
