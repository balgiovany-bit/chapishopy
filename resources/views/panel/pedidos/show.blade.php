<x-layouts.panel :titulo="'Pedido #'.$pedido->numero">
    <a href="{{ route('panel.pedidos.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Pedidos
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="'Pedido #'.$pedido->numero">
        <x-slot:acciones>
            <x-boton variante="secundario" chico :href="route('panel.pedidos.hoja', $pedido)" target="_blank" rel="noopener"
                data-guia="5" data-guia-texto="Imprima la hoja para empacar: lleva los productos y los datos de entrega.">Imprimir hoja</x-boton>
            <x-insignia :tono="$pedido->estado->tono()" class="text-sm">{{ $pedido->estado->etiqueta() }}</x-insignia>
        </x-slot:acciones>
    </x-encabezado-pagina>
    <p class="mt-1 text-sm text-stone-500">Recibido el <x-fecha :valor="$pedido->created_at" formato="j \d\e F \d\e Y, H:i" /></p>

    @if ($pedido->estado === App\Enums\EstadoPedido::Revision && $pedido->stock_liberado_at !== null)
        <x-alerta tipo="aviso" titulo="El pago llegó después de que el pedido se canceló" class="mt-6">
            El stock de este pedido ya volvió al inventario. Si lo marca pagado, se aparta de nuevo cuando haya existencias;
            si no puede despacharlo, cancélelo y reembolse al comprador.
        </x-alerta>
    @endif

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
        <div class="space-y-6">
            <section class="tarjeta overflow-hidden" data-guia="1" data-guia-titulo="Lo que pidió"
                data-guia-texto="Los productos con el precio del momento de la compra. Si después cambia un precio en el catálogo, este pedido no cambia.">
                <h2 class="border-b border-stone-100 px-6 py-4 text-base font-semibold text-stone-900">Productos</h2>
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr><th scope="col">Producto</th><th scope="col">SKU</th><th scope="col" class="text-right">Precio</th><th scope="col" class="text-right">Cant.</th><th scope="col" class="text-right">Subtotal</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($pedido->items as $item)
                            <tr>
                                <td>
                                    <p class="font-medium text-stone-900">{{ $item->nombre_producto }}</p>
                                    @if ($item->descripcion_variante)<p class="text-xs text-stone-500">{{ $item->descripcion_variante }}</p>@endif
                                </td>
                                <td class="font-mono text-xs">{{ $item->sku }}</td>
                                <td class="text-right"><x-dinero :monto="$item->precio_unitario" /></td>
                                <td class="text-right tabular-nums">{{ $item->cantidad }}</td>
                                <td class="text-right"><x-dinero :monto="$item->subtotal" class="font-medium text-stone-900" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <dl class="space-y-2 border-t border-stone-100 bg-stone-50/60 px-6 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-600">Productos</dt><dd><x-dinero :monto="$pedido->subtotal" /></dd></div>
                    @if (bccomp($pedido->descuento, '0', 2) === 1)
                        <div class="flex justify-between text-marca-700"><dt>Descuento @if ($pedido->cupon)<span class="font-mono text-xs">({{ $pedido->cupon->codigo }})</span>@endif</dt><dd>-<x-dinero :monto="$pedido->descuento" /></dd></div>
                    @endif
                    <div class="flex justify-between"><dt class="text-stone-600">Envío</dt><dd><x-dinero :monto="$pedido->costo_envio" /></dd></div>
                    <div class="flex justify-between border-t border-stone-200 pt-2 text-base"><dt class="font-semibold">Total</dt><dd><x-dinero :monto="$pedido->total" class="font-bold text-stone-900" /></dd></div>
                    <div class="flex justify-between text-xs text-stone-500"><dt>Comisión de la plataforma (informativa)</dt><dd><x-dinero :monto="$pedido->comision_plataforma" /></dd></div>
                </dl>
            </section>

            @php
                $nombres = $pedido->items->keyBy('id');
                $quedan = $pedido->items->sum(fn ($item) => $item->cantidad - $item->cantidad_devuelta);
                $puedeRegistrar = $pedido->estado === App\Enums\EstadoPedido::Entregado && ($quedan > 0 || $envioDevolvible);
            @endphp
            @if ($pedido->devoluciones->isNotEmpty() || $puedeRegistrar)
                <section class="tarjeta p-6" aria-labelledby="titulo-devoluciones">
                    <h2 id="titulo-devoluciones" class="text-base font-semibold text-stone-900">Devoluciones</h2>

                    @foreach ($pedido->devoluciones as $devolucion)
                        <div class="mt-4 rounded-xl bg-stone-50 p-4 text-sm ring-1 ring-stone-200">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-semibold text-stone-900">#{{ $devolucion->numero }} · <x-dinero :monto="$devolucion->total()" /></p>
                                <x-insignia :tono="$devolucion->estado->tono()">{{ $devolucion->estado->etiqueta() }}</x-insignia>
                            </div>
                            <p class="mt-1 text-stone-600">{{ $devolucion->motivo }}</p>
                            <ul class="mt-2 space-y-0.5 text-xs text-stone-600">
                                @foreach ($devolucion->items as $renglon)
                                    <li>{{ $renglon->cantidad }} × {{ $nombres[$renglon->pedido_item_id]?->nombre_producto }} · <x-dinero :monto="$renglon->monto" />{{ $renglon->reingresa_stock ? '' : ' · no reingresa al inventario' }}</li>
                                @endforeach
                                @if (bccomp($devolucion->monto_envio, '0', 2) === 1)<li>Envío · <x-dinero :monto="$devolucion->monto_envio" /></li>@endif
                            </ul>
                            @if ($devolucion->notaDeCredito?->certificado())
                                <p class="mt-2 text-xs"><a href="{{ route('panel.documentos.pdf', $devolucion->notaDeCredito) }}" class="font-medium text-marca-700 hover:underline">Nota de crédito {{ $devolucion->notaDeCredito->serieSat() }}-{{ $devolucion->notaDeCredito->numeroSat() }}</a></p>
                            @elseif ($devolucion->notaDeCredito)
                                <p class="mt-2 text-xs text-stone-500">Nota de crédito: {{ mb_strtolower($devolucion->notaDeCredito->estado->etiqueta()) }}.</p>
                            @endif
                            @if ($devolucion->metodo_reembolso)
                                <p class="mt-1 text-xs text-stone-500">Reembolso: {{ $devolucion->metodo_reembolso->etiqueta() }} · <x-dinero :monto="$devolucion->monto_reembolsado" /></p>
                            @endif

                            @can('update', $devolucion)
                                @if ($devolucion->estado === App\Enums\EstadoDevolucion::Solicitada)
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('panel.devoluciones.aprobar', $devolucion) }}" data-confirmar="¿Recibió la mercadería? Se actualizará el inventario y se emitirá la nota de crédito.">
                                            @csrf
                                            <x-boton chico icono="check">Aprobar</x-boton>
                                        </form>
                                        <form method="POST" action="{{ route('panel.devoluciones.rechazar', $devolucion) }}">
                                            @csrf
                                            <x-boton variante="secundario" chico>Rechazar</x-boton>
                                        </form>
                                    </div>
                                @elseif ($devolucion->estado === App\Enums\EstadoDevolucion::Aprobada)
                                    <form method="POST" action="{{ route('panel.devoluciones.reembolso', $devolucion) }}" class="mt-3 grid gap-2 sm:grid-cols-[1fr_8rem_auto] sm:items-end">
                                        @csrf
                                        <div>
                                            <label for="metodo-{{ $devolucion->id }}" class="etiqueta">Reembolsó por</label>
                                            <select id="metodo-{{ $devolucion->id }}" name="metodo_reembolso" class="entrada">
                                                @foreach (App\Enums\MetodoReembolso::cases() as $metodo)
                                                    <option value="{{ $metodo->value }}">{{ $metodo->etiqueta() }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="monto-{{ $devolucion->id }}" class="etiqueta">Monto</label>
                                            <input id="monto-{{ $devolucion->id }}" name="monto_reembolsado" value="{{ $devolucion->total() }}" inputmode="decimal" class="entrada" required>
                                        </div>
                                        <x-boton variante="secundario" chico>Registrar reembolso</x-boton>
                                    </form>
                                @endif
                            @endcan
                        </div>
                    @endforeach
                    @error('devolucion')<p class="error-campo mt-3">{{ $message }}</p>@enderror
                    @error('monto_reembolsado')<p class="error-campo mt-3">{{ $message }}</p>@enderror

                    @if ($puedeRegistrar)
                        @can('update', $pedido)
                            <details class="mt-5" @if ($errors->has('items') || $errors->has('motivo') || $errors->has('devolver_envio')) open @endif>
                                <summary class="cursor-pointer text-sm font-semibold text-marca-700">Registrar una devolución</summary>
                                <form method="POST" action="{{ route('panel.devoluciones.store', $pedido) }}" class="mt-4 space-y-4">
                                    @csrf
                                    <table class="tabla">
                                        <thead class="bg-stone-50/80"><tr><th scope="col">Producto</th><th scope="col" class="text-right">Devuelve</th><th scope="col">Reingresa al inventario</th></tr></thead>
                                        <tbody class="divide-y divide-stone-100">
                                            @foreach ($pedido->items as $item)
                                                @php($disponible = $item->cantidad - $item->cantidad_devuelta)
                                                <tr>
                                                    <td>
                                                        <p class="font-medium text-stone-900">{{ $item->nombre_producto }}</p>
                                                        <p class="text-xs text-stone-500">{{ $disponible }} de {{ $item->cantidad }} por devolver</p>
                                                    </td>
                                                    <td class="text-right">
                                                        <label for="devolver-{{ $item->id }}" class="sr-only">Unidades de {{ $item->nombre_producto }} que vuelven</label>
                                                        <input id="devolver-{{ $item->id }}" type="number" name="items[{{ $item->id }}][cantidad]" value="{{ old('items.'.$item->id.'.cantidad', 0) }}" min="0" max="{{ $disponible }}" class="entrada mt-0 w-20 text-right" @disabled($disponible === 0)>
                                                    </td>
                                                    <td>
                                                        <input type="hidden" name="items[{{ $item->id }}][reingresa]" value="0">
                                                        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
                                                            <input type="checkbox" name="items[{{ $item->id }}][reingresa]" value="1" class="accent-marca-700" @checked(old('items.'.$item->id.'.reingresa', '1') === '1') @disabled($disponible === 0)>
                                                            Sí, se puede vender
                                                        </label>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                    @error('items')<p class="error-campo">{{ $message }}</p>@enderror
                                    @if ($envioDevolvible)
                                        <label class="inline-flex items-center gap-2 text-sm text-stone-700">
                                            <input type="hidden" name="devolver_envio" value="0">
                                            <input type="checkbox" name="devolver_envio" value="1" class="accent-marca-700" @checked(old('devolver_envio') === '1')>
                                            Devolver también el envío (<x-dinero :monto="$pedido->costo_envio" />)
                                        </label>
                                    @endif
                                    @error('devolver_envio')<p class="error-campo">{{ $message }}</p>@enderror
                                    <x-campo nombre="motivo" etiqueta="Motivo" requerido maxlength="255" placeholder="Talla equivocada, producto dañado…" />
                                    <x-boton icono="check">Registrar devolución</x-boton>
                                </form>
                            </details>
                        @endcan
                    @endif
                </section>
            @endif

            <section class="tarjeta p-6" data-guia="4" data-guia-titulo="Historial"
                data-guia-texto="Cada cambio de estado queda aquí, con la fecha y quién lo hizo.">
                <h2 class="text-base font-semibold text-stone-900">Historial</h2>
                <ol class="mt-5 space-y-4 border-l-2 border-stone-100 pl-5">
                    @foreach ($pedido->estados->sortByDesc('id') as $fila)
                        <li class="relative">
                            <span class="absolute top-1.5 -left-[27px] size-3 rounded-full bg-white ring-2 {{ $loop->first ? 'ring-marca-600' : 'ring-stone-300' }}" aria-hidden="true"></span>
                            <p class="text-sm font-semibold text-stone-900">
                                @if ($fila->estado_anterior){{ $fila->estado_anterior->etiqueta() }} → @endif{{ $fila->estado_nuevo->etiqueta() }}
                            </p>
                            <p class="text-xs text-stone-500"><x-fecha :valor="$fila->created_at" formato="j M Y, H:i" /> · {{ $fila->usuario?->nombre ?? 'Sistema' }}</p>
                            @if ($fila->nota)<p class="mt-1 text-sm text-stone-600">{{ $fila->nota }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>

        <div class="space-y-6">
            @if ($siguientes !== [])
                    <form method="POST" action="{{ route('panel.pedidos.estado', $pedido) }}" class="tarjeta p-6" data-envio-unico
                        data-guia="2" data-guia-titulo="Avanzar el pedido"
                        data-guia-texto="Cambie el estado un paso a la vez: en preparación, en camino, entregado. El comprador lo ve en su pedido y recibe un correo cuando va en camino o está listo para recoger. Al marcarlo en camino se pide la empresa de envío. Cancelar devuelve las existencias al inventario.">
                        @csrf
                        @method('PATCH')
                        <h2 class="text-base font-semibold text-stone-900">Cambiar estado</h2>
                        <fieldset class="mt-4 space-y-2">
                            <legend class="sr-only">Nuevo estado</legend>
                            @foreach ($siguientes as $estado)
                                <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm ring-1 ring-stone-200 has-checked:bg-marca-50 has-checked:ring-marca-600">
                                    <input type="radio" name="estado" value="{{ $estado->value }}" class="accent-marca-700" required @checked($loop->first)>
                                    <span class="{{ $estado === App\Enums\EstadoPedido::Cancelado ? 'text-red-700' : 'text-stone-800' }} font-medium">
                                        @if ($estado === App\Enums\EstadoPedido::Entregado && $cobraAlEntregar)
                                            Marcar entregado y cobrado (<x-dinero :monto="$pedido->total" />)
                                        @elseif ($estado === App\Enums\EstadoPedido::EnRuta && $pedido->estado === App\Enums\EstadoPedido::NoEntregado)
                                            Volver a enviar
                                        @elseif ($estado === App\Enums\EstadoPedido::EnPreparacion && $cobraAlEntregar)
                                            Pasar a preparación (se cobra al entregar)
                                        @else
                                            {{ $estado->accion() }}
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                        @error('estado')<p class="error-campo">{{ $message }}</p>@enderror
                        @if (in_array(App\Enums\EstadoPedido::EnRuta, $siguientes, true))
                            <div class="mt-4 grid gap-3">
                                @php($empresas = array_keys(config('plataforma.transportistas', [])))
                                @php($courierActual = old('courier', in_array($pedido->courier, $empresas, true) ? $pedido->courier : ($pedido->courier ? 'otra' : '')))
                                <div>
                                    <label for="campo-courier" class="etiqueta">Empresa de envío <span class="font-normal text-stone-400">(obligatoria al despachar un envío)</span></label>
                                    <select id="campo-courier" name="courier" class="entrada">
                                        <option value="">Elija…</option>
                                        @foreach ($empresas as $empresa)
                                            <option value="{{ $empresa }}" @selected($courierActual === $empresa)>{{ $empresa }}</option>
                                        @endforeach
                                        <option value="otra" @selected($courierActual === 'otra')>Otra…</option>
                                    </select>
                                    @error('courier')<p class="error-campo">{{ $message }}</p>@enderror
                                </div>
                                <x-campo nombre="courier_otro" etiqueta="Si eligió «Otra», ¿cuál?" :valor="$courierActual === 'otra' ? $pedido->courier : null" maxlength="80" />
                                <x-campo nombre="guia_envio" etiqueta="Número de guía" :valor="$pedido->guia_envio" maxlength="80" ayuda="El comprador lo ve en su pedido y en su cuenta para rastrear el paquete." />
                            </div>
                        @endif
                        <div class="mt-4">
                            <label for="campo-nota" class="etiqueta">Nota <span class="font-normal text-stone-400">(la ve el comprador)</span></label>
                            <textarea id="campo-nota" name="nota" rows="2" maxlength="500" class="entrada">{{ old('nota') }}</textarea>
                        </div>
                        <x-boton class="mt-4 w-full" data-texto-enviando="Guardando…">Guardar</x-boton>
                        @if (in_array(App\Enums\EstadoPedido::Cancelado, $siguientes, true))
                            <p class="mt-2 text-xs text-stone-500">
                                Cancelar devuelve las existencias al inventario.
                                @if ($pedido->estado->fuePagado() && ! $cobraAlEntregar)
                                    Si el comprador ya pagó, devuélvale el dinero.
                                @endif
                            </p>
                        @endif
                    </form>
            @endif

            @foreach ($pedido->pagos as $pago)
                <section class="tarjeta p-6 text-sm" @if ($loop->first) data-guia="3" data-guia-titulo="El pago"
                    data-guia-texto="Cómo pagó el comprador y si ya está confirmado. Con transferencia, aquí aparece la foto del comprobante: revise en su banco que el dinero llegó antes de validarlo; al validarlo, el pedido queda pagado. Contra entrega se cobra al marcarlo entregado." @endif>
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-stone-900">Pago</h2>
                        <x-insignia :tono="$pago->estado->tono()">{{ $pago->estado->etiqueta() }}</x-insignia>
                    </div>
                    <p class="mt-3 text-stone-700">{{ $pago->metodo->etiqueta() }} · <x-dinero :monto="$pago->monto" /></p>
                    @if ($pago->referencia_externa)<p class="mt-1 font-mono text-xs break-all text-stone-500">{{ $pago->referencia_externa }}</p>@endif
                    @if ($pago->confirmado_at)<p class="mt-1 text-xs text-stone-500">Confirmado <x-fecha :valor="$pago->confirmado_at" formato="j M Y, H:i" /></p>@endif

                    @foreach ($pago->comprobantes->sortByDesc('id') as $comprobante)
                        <div class="mt-4 rounded-xl bg-stone-50 p-3 ring-1 ring-stone-200">
                            <a href="{{ route('panel.comprobantes.imagen', [$pedido, $comprobante, 1600]) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg bg-white ring-1 ring-stone-200">
                                <img src="{{ route('panel.comprobantes.imagen', [$pedido, $comprobante, 400]) }}" srcset="{{ route('panel.comprobantes.imagen', [$pedido, $comprobante, 400]) }} 400w, {{ route('panel.comprobantes.imagen', [$pedido, $comprobante, 800]) }} 800w"
                                    sizes="(min-width: 1024px) 20rem, 100vw" alt="Comprobante de transferencia (no disponible si no se ve)" loading="lazy" class="max-h-64 w-full object-contain">
                            </a>
                            <p class="mt-2 text-xs text-stone-500">Subido <x-fecha :valor="$comprobante->created_at" relativa /></p>
                            @if ($comprobante->validado_at)
                                <p class="mt-1 text-xs font-medium text-marca-700">Validado por {{ $comprobante->validador?->nombre }}</p>
                            @elseif ($comprobante->rechazado_motivo)
                                <p class="mt-1 text-xs font-medium text-red-700">Rechazado: {{ $comprobante->rechazado_motivo }}</p>
                            @else
                                @can('update', $pedido)
                                    <form method="POST" action="{{ route('panel.comprobantes.validar', [$pedido, $comprobante]) }}" class="mt-3" data-confirmar="¿Verificó en su banco que el dinero llegó? El pedido quedará pagado.">
                                        @csrf
                                        <x-boton chico class="w-full" icono="check">Validar comprobante</x-boton>
                                    </form>
                                    <form method="POST" action="{{ route('panel.comprobantes.rechazar', [$pedido, $comprobante]) }}" class="mt-2 flex gap-2">
                                        @csrf
                                        <label for="motivo-{{ $comprobante->id }}" class="sr-only">Motivo del rechazo</label>
                                        <input id="motivo-{{ $comprobante->id }}" name="motivo" required minlength="3" maxlength="255" placeholder="Motivo del rechazo" class="entrada mt-0 py-1.5 text-xs">
                                        <x-boton variante="secundario" chico>Rechazar</x-boton>
                                    </form>
                                    @error('motivo')<p class="error-campo">{{ $message }}</p>@enderror
                                @endcan
                            @endif
                        </div>
                    @endforeach
                    @error('comprobante')<p class="error-campo">{{ $message }}</p>@enderror
                </section>
            @endforeach

            @if ($documento = $pedido->documentoFiscal)
                <section class="tarjeta p-6 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                        <x-insignia :tono="$documento->estado->tono()">{{ $documento->estado->etiqueta() }}</x-insignia>
                    </div>
                    <p class="mt-3 text-stone-700">{{ $documento->tipo_dte->etiqueta() }} · <x-dinero :monto="$documento->total" /></p>
                    @if ($documento->certificado())
                        <p class="mt-1 text-stone-600">Serie {{ $documento->serieSat() }} · número {{ $documento->numeroSat() }}</p>
                        <p class="mt-1 font-mono text-xs break-all text-stone-500">{{ $documento->uuid_autorizacion }}</p>
                        <div class="mt-4 flex gap-2">
                            <x-boton :href="route('panel.documentos.pdf', $documento)" chico icono="documento">PDF</x-boton>
                            <x-boton :href="route('panel.documentos.xml', $documento)" variante="secundario" chico>XML</x-boton>
                        </div>
                    @elseif ($documento->estado === App\Enums\EstadoDocumentoFiscal::Error)
                        <p class="mt-2 text-red-700">{{ $documento->error }}</p>
                        <p class="mt-1 text-xs text-stone-500">{{ $documento->intentos }} {{ $documento->intentos === 1 ? 'intento' : 'intentos' }}</p>
                        @can('update', $documento)
                            <form method="POST" action="{{ route('panel.documentos.reintentar', $documento) }}" class="mt-3">
                                @csrf
                                <x-boton chico class="w-full" icono="reanudar">Reintentar emisión</x-boton>
                            </form>
                        @endcan
                    @else
                        <p class="mt-2 text-xs text-stone-500">La emisión está en proceso.</p>
                    @endif
                </section>
            @elseif ($cobraAlEntregar && $pedido->estado !== App\Enums\EstadoPedido::Cancelado)
                <section class="tarjeta p-6 text-sm">
                    <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                    <p class="mt-2 text-xs text-stone-500">Contra entrega: se emite al marcar el pedido entregado y cobrado.</p>
                </section>
            @elseif ($pedido->estado->fuePagado())
                <section class="tarjeta p-6 text-sm">
                    <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                    <p class="mt-2 text-xs text-stone-500">La emisión está en cola.</p>
                </section>
            @endif

            <section class="tarjeta p-6 text-sm">
                <h2 class="text-base font-semibold text-stone-900">Cliente</h2>
                <p class="mt-3 font-medium text-stone-900">{{ $pedido->cliente?->nombre }}</p>
                <p class="text-stone-600"><a href="mailto:{{ $pedido->cliente?->email }}" class="hover:underline">{{ $pedido->cliente?->email }}</a></p>
                @if ($pedido->cliente?->telefono)<p class="text-stone-600"><a href="tel:{{ $pedido->cliente->telefono }}" class="hover:underline">{{ $pedido->cliente->telefono }}</a></p>@endif
            </section>

            <section class="tarjeta p-6 text-sm">
                <h2 class="text-base font-semibold text-stone-900">{{ $pedido->metodo_entrega->etiqueta() }}</h2>
                <p class="mt-3 text-stone-600">
                    @if ($pedido->puntoRetiro)
                        <strong class="text-stone-900">{{ $pedido->puntoRetiro->nombre }}</strong><br>{{ $pedido->puntoRetiro->direccion }}
                        <span class="mt-3 block rounded-lg bg-stone-50 px-3 py-2 ring-1 ring-stone-200">Código de retiro: <strong class="tracking-widest text-stone-900">{{ $pedido->codigoRetiro() }}</strong><br><span class="text-xs">Entréguelo solo a quien muestre este código.</span></span>
                    @else
                        {{ $pedido->direccion_entrega }}<br>{{ $pedido->municipio?->nombre }}, {{ $pedido->departamento?->nombre }}
                        @if ($pedido->referencia_entrega)<br><span class="text-xs">Referencia: {{ $pedido->referencia_entrega }}</span>@endif
                    @endif
                </p>
                @if (! $pedido->puntoRetiro && $pedido->latitud_entrega !== null)
                    <x-mapa-ver class="mt-3 text-marca-700" :latitud="$pedido->latitud_entrega" :longitud="$pedido->longitud_entrega" />
                @endif
                @if ($pedido->guia_envio)<p class="mt-2 text-xs text-stone-500">{{ $pedido->courier }} · guía {{ $pedido->guia_envio }}</p>@endif
            </section>

            <section class="tarjeta p-6 text-sm">
                <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                <p class="mt-3 text-stone-600">{{ $pedido->nombre_facturacion }}<br>NIT {{ $pedido->nit_facturacion }}</p>
                @if ($pedido->notas)
                    <h3 class="mt-4 text-xs font-semibold tracking-wide text-stone-500 uppercase">Notas del cliente</h3>
                    <p class="mt-1 text-stone-700">{{ $pedido->notas }}</p>
                @endif
            </section>
        </div>
    </div>
</x-layouts.panel>
