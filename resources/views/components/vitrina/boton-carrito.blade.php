@props(['unidades' => 0, 'claro' => false])
<a href="{{ route('vitrina.carrito.show') }}" {{ $attributes->merge(['class' => 'relative inline-flex items-center gap-2 rounded-full p-2.5 text-sm font-semibold transition '.($claro ? 'text-tienda-texto hover:bg-tienda-texto/15' : 'text-stone-700 hover:bg-stone-100')]) }}
    aria-label="Carrito, {{ $unidades }} {{ $unidades === 1 ? 'producto' : 'productos' }}">
    <x-icono nombre="bolsa" clase="size-6" />
    <span data-unidades-carrito @if ($unidades === 0) hidden @endif
        class="absolute -top-0.5 -right-0.5 grid min-w-5 place-items-center rounded-full bg-tienda-secundario px-1 text-[11px] leading-5 font-bold text-tienda-secundario-texto ring-2 ring-white tabular-nums">{{ $unidades }}</span>
</a>
