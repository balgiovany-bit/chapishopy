@props(['tienda', 'tema', 'paginas', 'categorias', 'oscuro' => true])
<footer {{ $attributes->merge(['class' => $oscuro ? 'bg-stone-950 text-stone-300' : 'border-t border-stone-200 bg-white text-stone-600']) }}>
    <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr]">
        <div class="min-w-0">
            <p class="text-lg font-bold {{ $oscuro ? 'text-white' : 'text-stone-900' }}">{{ $tienda->nombre }}</p>
            <ul class="mt-4 space-y-2 text-sm">
                @if ($tienda->direccion)
                    <li class="flex gap-2"><x-icono nombre="mundo" clase="mt-0.5 size-4 shrink-0 opacity-70" /> {{ $tienda->direccion }}</li>
                @endif
                @if ($tienda->telefono)
                    <li class="flex gap-2"><x-icono nombre="telefono" clase="mt-0.5 size-4 shrink-0 opacity-70" /> <a href="tel:{{ preg_replace('/[^0-9+]/', '', $tienda->telefono) }}" class="hover:underline">{{ $tienda->telefono }}</a></li>
                @endif
                @if ($tienda->email)
                    <li class="flex gap-2"><x-icono nombre="correo" clase="mt-0.5 size-4 shrink-0 opacity-70" /> <a href="mailto:{{ $tienda->email }}" class="break-all hover:underline">{{ $tienda->email }}</a></li>
                @endif
            </ul>
        </div>

        @if ($categorias->isNotEmpty())
            <div>
                <p class="text-sm font-semibold {{ $oscuro ? 'text-white' : 'text-stone-900' }}">Categorías</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($categorias->take(6) as $categoria)
                        <li><a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="hover:underline">{{ $categoria->nombre }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <p class="text-sm font-semibold {{ $oscuro ? 'text-white' : 'text-stone-900' }}">Información</p>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($paginas as $pagina)
                    <li><a href="{{ route('vitrina.pagina', ['pagina' => $pagina->slug]) }}" class="hover:underline">{{ $pagina->titulo }}</a></li>
                @endforeach
                <li><a href="{{ route('vitrina.carrito.show') }}" class="hover:underline">Mi carrito</a></li>
                <li><a href="{{ route('vitrina.cuenta.show') }}" class="hover:underline">Mi cuenta</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t {{ $oscuro ? 'border-white/10' : 'border-stone-100' }}">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-xs sm:flex-row sm:items-center sm:justify-between sm:px-8 {{ $oscuro ? 'text-stone-400' : 'text-stone-500' }}">
            <p>© {{ now()->year }} {{ $tienda->nombre }}. Precios en quetzales, IVA incluido.</p>
            @if ($tema->mostrarMarcaPlataforma)
                <p>Tienda creada con <a href="{{ route('inicio') }}" class="font-semibold hover:underline">{{ config('app.name') }}</a></p>
            @endif
        </div>
    </div>
</footer>
