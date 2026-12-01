@php
    $estiloCategorias = $b->a('estilo');
@endphp
<x-vitrina.seccion :bloque="$b">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <x-vitrina.encabezado-seccion :titulo="$b->texto('titulo')" :centro="$estiloCategorias !== 'tarjetas'" />

        @if ($estiloCategorias === 'circulos')
            <ul class="deslizable mt-8 -mx-5 flex snap-x gap-6 overflow-x-auto px-5 pb-2 sm:mx-0 sm:flex-wrap sm:justify-center sm:gap-10 sm:overflow-visible sm:px-0">
                @foreach ($datos['categorias'] as $categoria)
                    <li class="revelar w-24 shrink-0 snap-start sm:w-32">
                        <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}" class="group flex flex-col items-center gap-3 text-center">
                            <span class="relative grid aspect-square w-full place-items-center overflow-hidden rounded-full bg-tienda/10 ring-1 ring-current/10 transition duration-300 group-hover:ring-4 group-hover:ring-tienda/30">
                                @if ($categoria->imagen_public_id)
                                    <img src="{{ $almacen->url($categoria->imagen_public_id, 400) }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-110">
                                @else
                                    <span class="font-titulos text-3xl font-semibold text-tienda-tinta">{{ mb_strtoupper(mb_substr($categoria->nombre, 0, 1)) }}</span>
                                @endif
                            </span>
                            <span class="text-sm font-semibold">{{ $categoria->nombre }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @elseif ($estiloCategorias === 'botones')
            <div class="revelar mt-8 flex flex-wrap justify-center gap-3">
                @foreach ($datos['categorias'] as $categoria)
                    <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                        class="group inline-flex items-center gap-2 rounded-full bg-white/80 px-5 py-2.5 text-sm font-semibold text-stone-800 ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-elevada hover:ring-tienda/40">
                        {{ $categoria->nombre }}
                        <x-icono nombre="flecha-derecha" clase="size-4 text-tienda-tinta transition-transform group-hover:translate-x-0.5" />
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3">
                @foreach ($datos['categorias'] as $categoria)
                    <a href="{{ route('vitrina.categoria', ['categoria' => $categoria->slug]) }}"
                        class="revelar group relative isolate flex aspect-4/5 items-end overflow-hidden rounded-caja bg-tienda p-5 text-white sm:aspect-4/3 sm:p-7">
                        @if ($categoria->imagen_public_id)
                            <img src="{{ $almacen->url($categoria->imagen_public_id, 800) }}" alt="" loading="lazy" decoding="async"
                                class="absolute inset-0 -z-20 size-full object-cover transition duration-700 group-hover:scale-105">
                        @else
                            <div class="tejido absolute inset-0 -z-20" aria-hidden="true"></div>
                            <div class="destello absolute -top-16 -right-16 -z-20 size-56 rounded-full bg-tienda-secundario/40 blur-2xl" aria-hidden="true"></div>
                        @endif
                        <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/60 via-black/10 to-transparent" aria-hidden="true"></div>
                        <div class="flex w-full items-end justify-between gap-3">
                            <span class="font-titulos text-xl font-semibold tracking-tight sm:text-2xl">{{ $categoria->nombre }}</span>
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-white/15 ring-1 ring-white/30 backdrop-blur transition group-hover:bg-white group-hover:text-stone-900">
                                <x-icono nombre="flecha-derecha" clase="size-4.5" />
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-vitrina.seccion>
