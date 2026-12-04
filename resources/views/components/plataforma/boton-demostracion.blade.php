@props(['tiendas'])
@php
    $total = count(App\Servicios\Plataforma\Demostracion\DatosDemostracion::TIENDAS);
    $cargadas = $tiendas->count();
    $visible = $cargadas > 0 && $tiendas->every(fn ($tienda) => $tienda->estado === App\Enums\EstadoTienda::Activa);
@endphp
{{-- Botón flotante del superadministrador: cargar, mostrar u ocultar las tiendas de demostración y entrar como dueño. --}}
<details data-boton-demostracion class="group fixed right-4 bottom-4 z-40 sm:right-6 sm:bottom-6">
    <summary class="ml-auto flex w-max cursor-pointer list-none items-center gap-2 rounded-full bg-stone-950 px-4 py-3 text-sm font-semibold text-white shadow-lg ring-1 ring-white/10 transition hover:bg-stone-800 [&::-webkit-details-marker]:hidden">
        <x-icono nombre="destellos" clase="size-5 text-acento-300" />
        <span>Demostración</span>
        @if ($cargadas === $total)
            <span @class(['size-2 rounded-full', 'bg-emerald-400' => $visible, 'bg-stone-500' => ! $visible]) aria-hidden="true"></span>
            <span class="sr-only">{{ $visible ? 'a la vista' : 'oculta' }}</span>
        @endif
    </summary>

    <div class="absolute right-0 bottom-full mb-3 w-[min(22rem,calc(100vw-2rem))] rounded-2xl bg-white p-5 text-sm shadow-2xl ring-1 ring-stone-200">
        <p class="font-semibold text-stone-900">Tiendas de demostración</p>

        @if ($cargadas < $total)
            <p class="mt-1 text-xs leading-relaxed text-stone-500">
                @if ($cargadas === 0)
                    La plataforma está vacía, como se vende. Cargue tres tiendas de ejemplo con fotos, clientes, pedidos y reseñas. Quedarán ocultas hasta que las muestre.
                @else
                    Cargando… van {{ $cargadas }} de {{ $total }}. Recargue la página en un par de minutos.
                @endif
            </p>
            <form method="POST" action="{{ route('plataforma.demostracion.cargar') }}" class="mt-4" data-envio-unico>
                @csrf
                <x-boton class="w-full" icono="destellos" data-texto-enviando="Cargando…">Cargar tiendas de demostración</x-boton>
            </form>
        @else
            <p class="mt-1 text-xs text-stone-500">
                {{ $visible ? 'A la vista: aparecen en el directorio y su vitrina está abierta.' : 'Ocultas: suspendidas y fuera del directorio.' }}
            </p>
            <form method="POST" action="{{ route('plataforma.demostracion.visibilidad') }}" class="mt-4" data-envio-unico>
                @csrf
                @method('PATCH')
                <input type="hidden" name="visible" value="{{ $visible ? 0 : 1 }}">
                <x-boton :variante="$visible ? 'secundario' : 'primario'" class="w-full" :icono="$visible ? 'ojo-tachado' : 'ojo'">{{ $visible ? 'Ocultar tiendas' : 'Mostrar tiendas' }}</x-boton>
            </form>

            <ul class="mt-4 divide-y divide-stone-100 border-t border-stone-100">
                @foreach ($tiendas as $tienda)
                    <li class="flex items-center justify-between gap-3 py-3">
                        <span class="min-w-0">
                            <span class="block truncate font-medium text-stone-900">{{ $tienda->nombre }}</span>
                            @if ($visible)
                                <a href="{{ route('vitrina.portada', ['tienda' => $tienda->slug]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-medium text-marca-700 hover:text-marca-800">Ver vitrina <x-icono nombre="flecha-externa" clase="size-3.5" /></a>
                            @else
                                <span class="text-xs text-stone-400">Vitrina oculta</span>
                            @endif
                        </span>
                        @can(App\Enums\RolPlataforma::IMPERSONAR)
                            {{-- En otra pestaña: la plataforma queda abierta en esta. --}}
                            <form method="POST" action="{{ route('plataforma.tiendas.impersonar', $tienda) }}" data-entrar-como-dueno target="_blank">
                                @csrf
                                <input type="hidden" name="motivo" value="{{ App\Servicios\Plataforma\Demostracion\ServicioDemostracion::MOTIVO }}">
                                <x-boton variante="secundario" chico icono="flecha-externa">Entrar como dueño</x-boton>
                            </form>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</details>
