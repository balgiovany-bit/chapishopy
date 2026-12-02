@php
    $usuario = auth()->user();
    $gestiona = $usuario->gestionaCatalogo();
@endphp
<x-layouts.panel titulo="Apartados">
    <x-encabezado-pagina antetitulo="Ventas" titulo="Apartados"
        descripcion="Lo que no se compra en línea (por ejemplo armas y municiones): el comprador lo aparta, paga y recoge en la sucursal. Compruebe su código, su DPI y, si aplica, su licencia de la DIGECAM antes de entregarlo." />

    <nav class="mt-8 flex flex-wrap gap-2" aria-label="Estado de los apartados">
        @foreach (App\Enums\EstadoApartado::cases() as $opcion)
            <a href="{{ route('panel.apartados.index', ['estado' => $opcion->value]) }}" @if ($opcion === $estado) aria-current="page" @endif
                @class(['rounded-full px-4 py-1.5 text-sm font-medium ring-1', 'bg-marca-700 text-white ring-marca-700' => $opcion === $estado, 'bg-white text-stone-700 ring-stone-300 hover:bg-stone-50' => $opcion !== $estado])>
                {{ $opcion === App\Enums\EstadoApartado::Activo ? 'Por entregar' : $opcion->etiqueta().'s' }}
            </a>
        @endforeach
    </nav>

    <section class="tarjeta mt-6 overflow-hidden">
        @if ($apartados->isEmpty())
            <x-estado-vacio icono="candado" :titulo="$estado === App\Enums\EstadoApartado::Activo ? 'No hay apartados por entregar' : 'No hay apartados en este estado'"
                descripcion="Marque un producto como «Solo se aparta» en Productos para que los compradores lo aparten desde la vitrina." />
        @else
            <div class="overflow-x-auto">
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr>
                            <th scope="col">Apartado</th>
                            <th scope="col">Cliente</th>
                            <th scope="col">Sucursal</th>
                            <th scope="col">{{ $estado === App\Enums\EstadoApartado::Activo ? 'Vence' : 'Cerrado' }}</th>
                            <th scope="col" class="text-right">A cobrar</th>
                            @if ($estado === App\Enums\EstadoApartado::Activo && $gestiona)<th scope="col"><span class="sr-only">Acciones</span></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($apartados as $apartado)
                            <tr>
                                <td>
                                    <p class="font-semibold text-stone-900">Apartado #{{ $apartado->numero }}</p>
                                    <p class="text-xs text-stone-500">{{ $apartado->cantidad }} × {{ $apartado->nombre_producto }}{{ $apartado->descripcion_variante ? ' ('.$apartado->descripcion_variante.')' : '' }}</p>
                                    @if ($apartado->estado === App\Enums\EstadoApartado::Activo)
                                        <p class="mt-1 text-xs text-stone-600">Código <strong class="font-mono tracking-widest text-stone-900">{{ $apartado->codigo() }}</strong></p>
                                    @endif
                                </td>
                                <td>
                                    <p class="text-stone-900">{{ $apartado->cliente->nombre }}</p>
                                    <p class="text-xs text-stone-500">{{ $apartado->cliente->telefono ?? $apartado->cliente->email }}</p>
                                </td>
                                <td class="text-stone-600">{{ $apartado->puntoRetiro->nombre }}</td>
                                <td class="whitespace-nowrap text-stone-600"><x-fecha :valor="$estado === App\Enums\EstadoApartado::Activo ? $apartado->vence_at : $apartado->cerrado_at" formato="j M, H:i" /></td>
                                <td class="text-right"><x-dinero :monto="$apartado->total()" class="font-semibold text-stone-900" /></td>
                                @if ($estado === App\Enums\EstadoApartado::Activo && $gestiona)
                                    <td>
                                        <div class="flex justify-end gap-2">
                                            <form method="POST" action="{{ route('panel.apartados.entregar', $apartado) }}" data-confirmar="¿Entregar el apartado #{{ $apartado->numero }}? Confirme que cobró y que revisó el código y los documentos.">
                                                @csrf
                                                <x-boton class="boton-chico" icono="check">Entregado</x-boton>
                                            </form>
                                            <form method="POST" action="{{ route('panel.apartados.cancelar', $apartado) }}" data-confirmar="¿Cancelar el apartado #{{ $apartado->numero }}? Las unidades vuelven a la venta.">
                                                @csrf
                                                <x-boton variante="secundario" class="boton-chico">Cancelar</x-boton>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{ $apartados->links() }}
        @endif
    </section>

    @can('update', app(App\Multitienda\ContextoTienda::class)->tienda())
        <form method="POST" action="{{ route('panel.apartados.dias') }}" class="tarjeta mt-6 flex max-w-xl flex-col gap-3 p-5 sm:flex-row sm:items-end" data-envio-unico>
            @csrf
            @method('PUT')
            <x-campo class="flex-1" nombre="dias" etiqueta="¿Cuántos días dura un apartado?" tipo="number" :valor="$dias" min="1" :max="$diasMaximos" requerido
                ayuda="Pasado ese plazo, si nadie lo recogió, vence solo y las unidades vuelven a la venta." />
            <x-boton variante="secundario" data-texto-enviando="Guardando…">Guardar</x-boton>
        </form>
    @endcan
</x-layouts.panel>
