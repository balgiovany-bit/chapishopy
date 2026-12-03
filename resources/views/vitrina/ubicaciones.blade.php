@php
    // Solo los puntos con coordenadas van al mapa; la lista los muestra todos.
    $enMapa = collect($ubicaciones)->filter(fn ($u) => $u['latitud'] !== null && $u['longitud'] !== null)
        ->map(fn ($u) => ['nombre' => $u['nombre'], 'latitud' => (float) $u['latitud'], 'longitud' => (float) $u['longitud']])->values();
    $hayRetiro = collect($ubicaciones)->contains('retiro', true);
@endphp
<x-layouts.vitrina titulo="Nuestras ubicaciones" :descripcion="'Dónde encontrar a '.$tiendaPublica->nombre" :canonica="route('vitrina.ubicaciones')">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <ol class="flex flex-wrap items-center gap-1.5">
                <li><a href="{{ route('vitrina.portada') }}" class="hover:text-stone-900">Inicio</a></li>
                <li aria-hidden="true"><x-icono nombre="chevron-derecha" clase="size-3.5" /></li>
                <li class="font-medium text-stone-800" aria-current="page">Nuestras ubicaciones</li>
            </ol>
        </nav>

        <header class="mt-5 max-w-2xl">
            <h1 class="font-titulos text-4xl font-semibold tracking-tight text-stone-900 sm:text-5xl">Nuestras ubicaciones</h1>
            <p class="mt-3 text-stone-600">
                Visítenos en la que le quede más cerca.
                @if ($hayRetiro)
                    Si compra en línea, puede recoger su pedido en las marcadas y ahorrarse el envío.
                @endif
            </p>
        </header>

        <div class="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_24rem]">
            @if ($enMapa->isNotEmpty())
                <div data-mapa-varios data-puntos="{{ $enMapa->toJson() }}"
                    class="relative z-0 h-80 w-full overflow-hidden rounded-2xl bg-stone-100 ring-1 ring-stone-200 sm:h-[28rem] lg:order-2 lg:h-auto lg:min-h-[28rem]"
                    role="img" aria-label="Mapa con {{ $enMapa->count() }} {{ $enMapa->count() === 1 ? 'ubicación' : 'ubicaciones' }}"></div>
            @endif

            <ul class="space-y-4 lg:order-1">
                @foreach ($ubicaciones as $ubicacion)
                    <li class="rounded-2xl bg-white p-5 ring-1 ring-stone-200">
                        <p class="font-semibold text-stone-900">{{ $ubicacion['nombre'] }}</p>
                        @if ($ubicacion['direccion'])
                            <p class="mt-1 text-sm text-stone-600">{{ $ubicacion['direccion'] }}</p>
                        @endif
                        @if ($ubicacion['horario'])
                            <p class="mt-1 flex items-center gap-1.5 text-xs text-stone-500"><x-icono nombre="reloj" clase="size-3.5" /> {{ $ubicacion['horario'] }}</p>
                        @endif
                        @if ($ubicacion['retiro'])
                            <p class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-tienda/10 px-2.5 py-1 text-xs font-medium text-tienda-tinta">
                                <x-icono nombre="bolsa" clase="size-3.5" /> Puede recoger aquí sus compras en línea
                            </p>
                        @endif
                        @if ($ubicacion['latitud'] !== null && $ubicacion['longitud'] !== null)
                            <p class="mt-3">
                                <a href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $ubicacion['latitud'] }},{{ $ubicacion['longitud'] }}"
                                    target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-semibold text-tienda-tinta underline-offset-2 hover:underline">
                                    <x-icono nombre="mundo" clase="size-4" /> Cómo llegar
                                </a>
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-layouts.vitrina>
