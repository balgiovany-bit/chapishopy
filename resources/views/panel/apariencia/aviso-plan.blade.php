{{-- Aviso de una función que el plan vigente no incluye. Se puede preparar; la vitrina no la aplica hasta que el plan la incluya. --}}
@unless (in_array($funcion, $funciones, true))
    <p data-funcion-bloqueada="{{ $funcion->value }}" class="mt-3 flex items-start gap-2 rounded-lg bg-acento-50 px-3 py-2 text-xs leading-relaxed text-acento-900 ring-1 ring-acento-200">
        <x-icono nombre="candado" clase="mt-0.5 size-4 shrink-0" />
        <span><strong class="font-semibold">{{ $funcion->etiqueta() }}</strong> no está incluida en su plan{{ $plan ? ' '.$plan->nombre : '' }}. Puede dejarlo preparado; sus compradores lo verán cuando su tienda tenga un plan que lo incluya.</span>
    </p>
@endunless
