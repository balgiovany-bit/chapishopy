@props(['tienda', 'tema', 'paginas', 'categorias'])
@php
    $personalizacion = $tema->personalizacion;
    $oscuro = $personalizacion->pie === 'oscuro';
    $fondo = match ($personalizacion->pie) {
        'oscuro' => 'bg-stone-900 text-stone-300',
        'tenue' => 'border-t border-tienda/10 bg-tienda/5 text-stone-600',
        default => 'border-t border-stone-200/80 bg-white text-stone-600',
    };
    $titulo = $oscuro ? 'text-white' : 'text-stone-900';
@endphp
<footer {{ $attributes->merge(['class' => $fondo]) }}>
    <div class="mx-auto grid max-w-7xl gap-10 px-5 py-14 sm:px-8 md:grid-cols-[1.4fr_1fr_1fr]">
        <div class="min-w-0">
            <p class="font-titulos text-lg font-semibold {{ $titulo }}">{{ $tienda->nombre }}</p>
            @if ($tienda->descripcion)
                <p class="mt-2 max-w-sm text-sm leading-relaxed">{{ $tienda->descripcion }}</p>
            @endif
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

            @if ($tienda->latitud !== null && $tienda->longitud !== null)
                <x-mapa-ver class="mt-5 max-w-sm" :latitud="$tienda->latitud" :longitud="$tienda->longitud" alto="h-40" />
            @endif

            @if ($personalizacion->redes !== [])
                <ul class="mt-6 flex flex-wrap gap-2" aria-label="Redes sociales">
                    @foreach ($personalizacion->redes as $red => $enlace)
                        <li>
                            <a href="{{ $enlace }}" target="_blank" rel="noopener noreferrer me"
                                class="grid size-10 place-items-center rounded-full transition {{ $oscuro ? 'bg-white/10 text-white hover:bg-white/20' : 'bg-white text-stone-700 ring-1 ring-stone-200 hover:text-tienda-tinta hover:ring-tienda/40' }}"
                                aria-label="{{ App\Servicios\Vitrina\PersonalizacionVitrina::REDES[$red][0] }} de {{ $tienda->nombre }}">
                                <x-icono :nombre="$red" clase="size-5" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($categorias->isNotEmpty())
            <div>
                <p class="text-sm font-semibold {{ $titulo }}">Categorías</p>
                <ul class="mt-4 space-y-2 text-sm">
                    @foreach ($categorias->take(6) as $categoria)
                        <li><a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="hover:underline">{{ $categoria->nombre }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div>
            <p class="text-sm font-semibold {{ $titulo }}">Información</p>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($paginas as $pagina)
                    <li><a href="{{ route('vitrina.pagina', ['pagina' => $pagina->slug]) }}" class="hover:underline">{{ $pagina->titulo }}</a></li>
                @endforeach
                <li><a href="{{ route('vitrina.carrito.show') }}" class="hover:underline">Mi carrito</a></li>
                <li><a href="{{ route('vitrina.cuenta.show') }}" class="hover:underline">Mi cuenta</a></li>
                <li><a href="{{ route('vitrina.quejas.create') }}" class="hover:underline">Quejas y sugerencias</a></li>
            </ul>
        </div>
    </div>
    <div class="border-t {{ $oscuro ? 'border-white/10' : 'border-stone-900/5' }}">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-6 text-xs sm:flex-row sm:items-center sm:justify-between sm:px-8 {{ $oscuro ? 'text-stone-400' : 'text-stone-500' }}">
            <p>© {{ now()->year }} {{ $tienda->nombre }}. Precios en quetzales, IVA incluido.</p>
            @if ($tema->mostrarMarcaPlataforma)
                <p>Tienda creada con <a href="{{ route('inicio') }}" class="font-semibold hover:underline">{{ config('app.name') }}</a></p>
            @endif
        </div>
    </div>
</footer>
