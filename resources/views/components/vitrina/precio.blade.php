@props(['precio' => null, 'comparacion' => null, 'desde' => false])
{{-- Precio informativo: el monto que cuenta lo calcula el servidor al cobrar. --}}
@if ($precio !== null)
    <p {{ $attributes->merge(['class' => 'flex flex-wrap items-baseline gap-x-2']) }}>
        @if ($desde)<span class="text-xs font-normal text-stone-500">Desde</span>@endif
        <x-dinero :monto="$precio" class="font-semibold text-tienda-tinta" />
        @if ($comparacion)
            <span class="sr-only">Antes</span>
            <x-dinero :monto="$comparacion" class="text-xs font-normal text-stone-400 line-through" />
        @endif
    </p>
@endif
