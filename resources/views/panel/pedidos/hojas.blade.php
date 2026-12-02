{{--
    Hojas de pedido para imprimir: una por página, con lo que necesita quien
    empaca (productos y cantidades para marcar) y quien entrega (dirección,
    teléfono, monto a cobrar si es contra entrega). Todo escapado.
--}}
<x-layouts.base :titulo="$titulo" modulo="panel" class="bg-stone-100 text-stone-900 print:bg-white">
    <div class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-stone-200 bg-white px-5 py-3 print:hidden">
        <a href="{{ route('panel.pedidos.index') }}" class="text-sm font-medium text-stone-600 hover:text-stone-900">← Pedidos</a>
        <p class="text-sm text-stone-600">{{ $pedidos->count() }} {{ $pedidos->count() === 1 ? 'hoja' : 'hojas' }}</p>
        <button type="button" data-imprimir class="boton boton-primario boton-chico">Imprimir</button>
    </div>

    <main id="contenido" class="mx-auto max-w-3xl space-y-6 p-5 print:max-w-none print:space-y-0 print:p-0">
        @forelse ($pedidos as $pedido)
            @php
                $cobrarAlEntregar = $cobrar[$pedido->id] ?? false;
                $esRetiro = $pedido->metodo_entrega === App\Enums\MetodoEntrega::Retiro;
            @endphp
            <article class="rounded-xl bg-white p-8 shadow-suave ring-1 ring-stone-200 print:break-after-page print:rounded-none print:p-0 print:shadow-none print:ring-0">
                <header class="flex items-start justify-between gap-6 border-b-2 border-stone-900 pb-4">
                    <div>
                        <p class="text-xs font-semibold tracking-wider text-stone-500 uppercase">{{ $tiendaActiva?->nombre }}</p>
                        <h1 class="mt-1 text-2xl font-bold">Pedido #{{ $pedido->numero }}</h1>
                        <p class="text-sm text-stone-600"><x-fecha :valor="$pedido->created_at" formato="j M Y, H:i" /> · {{ $pedido->estado->etiqueta() }}</p>
                    </div>
                    <div class="text-right">
                        @if ($cobrarAlEntregar)
                            <p class="rounded-lg border-2 border-stone-900 px-3 py-2 text-sm font-bold">Cobrar al entregar<br><span class="text-xl"><x-dinero :monto="$pedido->total" /></span></p>
                        @else
                            <p class="text-sm font-semibold">Pagado</p>
                        @endif
                    </div>
                </header>

                <section class="mt-5 grid gap-6 sm:grid-cols-2 print:grid-cols-2">
                    <div>
                        <h2 class="text-xs font-semibold tracking-wider text-stone-500 uppercase">{{ $esRetiro ? 'Recoge en tienda' : 'Entregar a' }}</h2>
                        <p class="mt-1 text-base font-semibold">{{ $pedido->cliente?->nombre }}</p>
                        @if ($pedido->cliente?->telefono)<p class="text-sm">Tel. {{ $pedido->cliente->telefono }}</p>@endif
                        @if ($esRetiro)
                            <p class="mt-2 text-sm">{{ $pedido->puntoRetiro?->nombre }}<br>{{ $pedido->puntoRetiro?->direccion }}</p>
                            <p class="mt-2 text-sm">Código de retiro: <strong class="tracking-widest">{{ $pedido->codigoRetiro() }}</strong></p>
                        @else
                            <p class="mt-2 text-sm">{{ $pedido->direccion_entrega }}<br>{{ $pedido->municipio?->nombre }}, {{ $pedido->departamento?->nombre }}</p>
                            @if ($pedido->referencia_entrega)<p class="text-sm">Referencia: {{ $pedido->referencia_entrega }}</p>@endif
                            @if ($pedido->latitud_entrega !== null)<p class="text-sm">Punto en el mapa: <span class="font-mono">{{ $pedido->latitud_entrega }}, {{ $pedido->longitud_entrega }}</span></p>@endif
                        @endif
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold tracking-wider text-stone-500 uppercase">Envío y factura</h2>
                        @if ($pedido->courier || $pedido->guia_envio)
                            <p class="mt-1 text-sm">{{ $pedido->courier }} @if ($pedido->guia_envio)· guía <strong>{{ $pedido->guia_envio }}</strong>@endif</p>
                        @elseif (! $esRetiro)
                            <p class="mt-1 text-sm">Empresa: ________________ Guía: ____________</p>
                        @endif
                        <p class="mt-2 text-sm">{{ $pedido->nombre_facturacion }} · NIT {{ $pedido->nit_facturacion }}</p>
                        <p class="text-sm">Pago: {{ $pedido->pagos->last()?->metodo?->etiqueta() ?? '—' }}</p>
                    </div>
                </section>

                @if ($pedido->notas)
                    <section class="mt-5 rounded-lg bg-stone-50 p-3 text-sm ring-1 ring-stone-200">
                        <strong>Notas del cliente:</strong> {{ $pedido->notas }}
                    </section>
                @endif

                <table class="mt-6 w-full text-sm">
                    <thead>
                        <tr class="border-b border-stone-300 text-left text-xs tracking-wider text-stone-500 uppercase">
                            <th class="w-10 py-2">Listo</th>
                            <th class="w-14 py-2">Cant.</th>
                            <th class="py-2">Producto</th>
                            <th class="py-2">SKU</th>
                            <th class="py-2 text-right">Precio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pedido->items as $item)
                            <tr class="border-b border-stone-200">
                                <td class="py-2"><span class="inline-block size-4 rounded border-2 border-stone-400" aria-hidden="true"></span></td>
                                <td class="py-2 text-base font-bold">{{ $item->cantidad }}</td>
                                <td class="py-2">{{ $item->nombre_producto }}@if ($item->descripcion_variante)<span class="text-stone-500"> · {{ $item->descripcion_variante }}</span>@endif</td>
                                <td class="py-2 font-mono text-xs">{{ $item->sku }}</td>
                                <td class="py-2 text-right"><x-dinero :monto="$item->subtotal" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <dl class="mt-4 ml-auto w-64 space-y-1 text-sm">
                    <div class="flex justify-between"><dt>Subtotal</dt><dd><x-dinero :monto="$pedido->subtotal" /></dd></div>
                    @if (bccomp((string) $pedido->descuento, '0', 2) > 0)
                        <div class="flex justify-between"><dt>Descuento</dt><dd>− <x-dinero :monto="$pedido->descuento" /></dd></div>
                    @endif
                    <div class="flex justify-between"><dt>Envío</dt><dd><x-dinero :monto="$pedido->costo_envio" /></dd></div>
                    <div class="flex justify-between border-t border-stone-300 pt-1 text-base font-bold"><dt>Total</dt><dd><x-dinero :monto="$pedido->total" /></dd></div>
                </dl>

                <footer class="mt-10 grid grid-cols-2 gap-10 text-xs text-stone-500">
                    <p class="border-t border-stone-400 pt-1">Empacó</p>
                    <p class="border-t border-stone-400 pt-1">Recibió conforme (nombre y firma)</p>
                </footer>
            </article>
        @empty
            <div class="rounded-xl bg-white p-10 text-center text-sm text-stone-600 ring-1 ring-stone-200">No hay pedidos por despachar.</div>
        @endforelse
    </main>
</x-layouts.base>
