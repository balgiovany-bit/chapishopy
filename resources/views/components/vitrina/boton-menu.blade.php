@props(['menu'])
{{-- Botón destacado del encabezado, si el dueño lo configuró en la pestaña Menú del editor de la tienda. --}}
@if ($boton = $menu['boton'] ?? null)
    <a href="{{ $boton['url'] }}" @if ($boton['externo']) target="_blank" rel="noopener noreferrer" @endif
        {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center rounded-control bg-tienda-secundario px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-tienda-secundario-texto shadow-sm transition hover:opacity-90 sm:px-4 sm:py-2 sm:text-sm']) }}>{{ $boton['texto'] }}</a>
@endif
