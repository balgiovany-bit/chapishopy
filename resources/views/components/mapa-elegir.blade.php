@props(['latitud' => null, 'longitud' => null, 'etiqueta' => 'Ubicación en el mapa', 'ayuda' => null, 'vitrina' => false])
{{--
    Marcar un punto en el mapa (resources/js/comun/mapa.js). Sin JavaScript el
    mapa no aparece y el formulario funciona igual, sin ubicación. El servidor
    valida que el punto esté en Guatemala.
--}}
@php
    $latitud = old('latitud', $latitud);
    $longitud = old('longitud', $longitud);
    $claseBoton = $vitrina ? 'boton boton-tienda-contorno py-1.5 text-xs' : 'boton boton-secundario boton-chico';
@endphp
<div {{ $attributes->merge(['class' => 'space-y-2']) }} data-mapa-elegir>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <p class="etiqueta">{{ $etiqueta }} <span class="font-normal text-stone-400">(opcional)</span></p>
        <div class="flex gap-2">
            <button type="button" class="{{ $claseBoton }}" data-mapa-mi-ubicacion hidden>Usar mi ubicación</button>
            <button type="button" class="{{ $claseBoton }}" data-mapa-quitar hidden>Quitar el punto</button>
        </div>
    </div>
    @if ($ayuda)<p class="text-xs text-stone-500">{{ $ayuda }}</p>@endif
    <div data-mapa-lienzo hidden class="relative z-0 h-64 w-full overflow-hidden rounded-xl ring-1 ring-stone-200 sm:h-72"></div>
    <p class="text-xs text-stone-500" data-mapa-estado aria-live="polite"></p>
    <input type="hidden" name="latitud" value="{{ $latitud }}" data-mapa-latitud>
    <input type="hidden" name="longitud" value="{{ $longitud }}" data-mapa-longitud>
    @if ($errors->has('latitud'))
        <p class="error-campo">{{ $errors->first('latitud') }}</p>
    @elseif ($errors->has('longitud'))
        <p class="error-campo">{{ $errors->first('longitud') }}</p>
    @endif
</div>
