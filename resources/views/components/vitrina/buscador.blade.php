@props(['id' => 'buscar-vitrina', 'claro' => false])
<form method="GET" action="{{ route('vitrina.buscar') }}" role="search" {{ $attributes }}>
    <label for="{{ $id }}" class="sr-only">Buscar productos</label>
    {{-- El ícono se ubica respecto de este contenedor, no del formulario (que puede llevar relleno). --}}
    <div class="relative">
        <x-icono nombre="lupa" clase="pointer-events-none absolute top-1/2 left-3.5 size-4.5 -translate-y-1/2 {{ $claro ? 'text-tienda-texto/70' : 'text-stone-400' }}" />
        <input id="{{ $id }}" type="search" name="q" value="{{ request()->routeIs('vitrina.buscar') ? request('q') : '' }}" maxlength="100"
            placeholder="Buscar productos" autocomplete="off" enterkeyhint="search"
            class="{{ $claro
                ? 'block w-full rounded-full border-0 bg-tienda-texto/15 py-2.5 pr-4 pl-10 text-sm text-tienda-texto placeholder:text-tienda-texto/70 ring-1 ring-tienda-texto/20 ring-inset focus:ring-2 focus:ring-tienda-texto/60 focus:outline-none'
                : 'entrada-tienda rounded-full py-2.5 pl-10' }}">
    </div>
</form>
