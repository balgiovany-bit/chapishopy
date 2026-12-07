@props(['texto' => 'Guía de esta pantalla'])
{{-- Repite el recorrido guiado. Oculto hasta que recorrido.js encuentra pasos en la página. --}}
<button type="button" data-recorrido-repetir hidden {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-medium text-stone-500 hover:bg-stone-100 hover:text-stone-800']) }}>
    <x-icono nombre="pregunta" clase="size-4.5" />
    <span>{{ $texto }}</span>
</button>
