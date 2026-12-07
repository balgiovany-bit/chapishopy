@php
    $estilo = $tema->plantilla->value;
@endphp
<x-layouts.vitrina titulo="Mis favoritos">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <nav aria-label="Ruta" class="text-sm text-stone-500">
            <a href="{{ route('vitrina.cuenta.show') }}" class="inline-flex items-center gap-1 hover:text-stone-900">
                <x-icono nombre="chevron-izquierda" clase="size-4" /> Mi cuenta
            </a>
        </nav>
        <h1 class="mt-3 font-titulos text-3xl font-semibold tracking-tight text-stone-900 sm:text-4xl">Mis favoritos</h1>
        <p class="mt-2 text-sm text-stone-600">Lo que guardó con el corazón. Solo aparece lo que la tienda tiene a la venta.</p>

        <x-vitrina.pestanas-cuenta activa="favoritos"
            :secciones="['pedidos' => 'Mis pedidos', 'datos' => 'Mis datos', 'direcciones' => 'Direcciones', 'seguridad' => 'Seguridad', 'avisos' => 'Promociones']" />

        @if ($favoritos->isEmpty())
            <div class="mt-10 rounded-caja bg-white p-10 text-center ring-1 ring-stone-200/80">
                <x-icono nombre="corazon" clase="mx-auto size-8 text-stone-400" />
                <p class="mt-3 font-semibold text-stone-900">Todavía no tiene favoritos</p>
                <p class="mt-1 text-sm text-stone-600">En la ficha de un producto, toque «Guardar en favoritos» para encontrarlo aquí después.</p>
                <a href="{{ route('vitrina.catalogo') }}" class="boton boton-tienda mt-5">Ver productos</a>
            </div>
        @else
            <ul class="mt-8 grid grid-cols-2 gap-4 sm:grid-cols-3 sm:gap-6 lg:grid-cols-4">
                @foreach ($favoritos as ['favorito' => $favorito, 'producto' => $producto])
                    @continue($producto === null)
                    <li class="flex flex-col gap-2">
                        <x-vitrina.tarjeta-producto :producto="$producto" :estilo="$estilo" />
                        <form method="POST" action="{{ route('vitrina.favoritos.destroy', ['favorito' => $favorito->id]) }}" data-envio-unico>
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center gap-1.5 text-xs font-medium text-stone-500 hover:text-stone-900">
                                <x-icono nombre="cerrar" clase="size-4" /> Quitar de favoritos
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            {{ $favoritos->links('vitrina.partials.paginacion') }}
        @endif
    </div>
</x-layouts.vitrina>
