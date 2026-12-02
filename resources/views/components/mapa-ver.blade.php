@props(['latitud', 'longitud', 'alto' => 'h-48'])
{{--
    Muestra un punto en el mapa (se arma al entrar en pantalla) y el enlace
    para abrirlo en OpenStreetMap, que también sirve sin JavaScript y al imprimir.
--}}
@php
    $enlace = 'https://www.openstreetmap.org/?mlat='.$latitud.'&mlon='.$longitud.'#map=17/'.$latitud.'/'.$longitud;
@endphp
<div {{ $attributes->merge(['class' => 'space-y-2']) }}>
    <div data-mapa-ver data-latitud="{{ $latitud }}" data-longitud="{{ $longitud }}"
        class="relative z-0 {{ $alto }} w-full overflow-hidden rounded-xl bg-stone-100 ring-1 ring-stone-200 print:hidden"></div>
    <a href="{{ $enlace }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-sm font-medium underline-offset-2 hover:underline">
        <x-icono nombre="mundo" clase="size-4" /> Abrir en el mapa
    </a>
</div>
