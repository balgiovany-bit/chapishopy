@php
    $estilo = $tema->plantilla->value;
@endphp
<x-layouts.vitrina :titulo="'Pedido #'.$pedido->numero">
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-stone-500">Realizado el <x-fecha :valor="$pedido->created_at" formato="j \d\e F, H:i" /></p>
                <h1 class="mt-1 {{ $estilo === 'minimalista' ? 'font-titulos text-3xl' : 'text-2xl font-bold tracking-tight sm:text-3xl' }} text-stone-900">Pedido #{{ $pedido->numero }}</h1>
            </div>
            <x-insignia :tono="$pedido->estado->tono()" class="text-sm">{{ $pedido->estado->etiqueta() }}</x-insignia>
        </div>
        <x-recorrido-boton texto="¿Qué sigue?" class="mt-2 -ml-2" />

        {{-- Pago --}}
        @if ($pago)
            @php
                $comprobantes = $pago->comprobantes;
                $enRevision = $comprobantes->first(fn ($comprobante) => $comprobante->enRevision());
                $rechazado = $comprobantes->filter(fn ($comprobante) => $comprobante->rechazado_motivo !== null)->last();
                $pendiente = $pago->estado === App\Enums\EstadoPago::Pendiente && $pedido->estado === App\Enums\EstadoPedido::Pendiente;
            @endphp
            <section class="mt-8 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-pago" data-guia="1" data-guia-titulo="Su pago"
                data-guia-texto="Aquí ve cómo pagó y si la tienda ya lo confirmó. Si eligió pagar contra entrega, tenga listo el monto al recibir.">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="titulo-pago" class="text-base font-semibold text-stone-900">Pago: {{ $pago->metodo->etiqueta() }}</h2>
                    <x-insignia :tono="$pago->estado->tono()">{{ $pago->estado->etiqueta() }}</x-insignia>
                </div>

                @if ($pago->metodo === App\Enums\MetodoPago::Transferencia && $pendiente)
                    @if ($instrucciones)
                        <div class="mt-4 rounded-xl bg-stone-50 p-4 text-sm text-stone-700 ring-1 ring-stone-200">
                            <p class="font-semibold text-stone-900">Transfiera o deposite <x-dinero :monto="$pago->monto" /> a:</p>
                            <p class="mt-1 whitespace-pre-line">{{ $instrucciones }}</p>
                            <p class="mt-2 text-xs text-stone-500">Escriba el número de pedido #{{ $pedido->numero }} en la descripción.</p>
                        </div>
                    @endif

                    @if ($enRevision)
                        <p class="mt-4 text-sm text-stone-600">Recibimos su comprobante el <x-fecha :valor="$enRevision->created_at" formato="j M, H:i" />. La tienda lo está revisando.</p>
                    @else
                        @if ($rechazado)
                            <x-alerta tipo="aviso" titulo="La tienda no pudo validar su comprobante" class="mt-4">{{ $rechazado->rechazado_motivo }}</x-alerta>
                        @endif
                        <form method="POST" action="{{ $urlComprobante }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end" data-envio-unico
                            data-guia="2" data-guia-titulo="Su comprobante"
                            data-guia-texto="Después de transferir, suba aquí una foto clara del comprobante (JPG, PNG o WebP). La tienda lo revisa y su pedido pasa a pagado; si algo no cuadra, le dirá el motivo aquí mismo.">
                            @csrf
                            <div class="flex-1">
                                <label for="campo-comprobante" class="etiqueta">Foto del comprobante</label>
                                <input id="campo-comprobante" type="file" name="comprobante" accept="image/jpeg,image/png,image/webp" required
                                    class="mt-1.5 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-900 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white">
                                @error('comprobante')<p class="error-campo">{{ $message }}</p>@enderror
                            </div>
                            <button type="submit" class="boton boton-tienda" data-texto-enviando="Subiendo…">Subir comprobante</button>
                        </form>
                    @endif
                @elseif ($pago->metodo === App\Enums\MetodoPago::Tarjeta && ($pendiente || $pago->estado === App\Enums\EstadoPago::Rechazado) && $pedido->estado === App\Enums\EstadoPedido::Pendiente)
                    <p class="mt-3 text-sm text-stone-600">
                        @if ($pago->estado === App\Enums\EstadoPago::Rechazado)
                            La pasarela no aprobó el pago. Puede intentarlo de nuevo con la misma u otra tarjeta.
                        @else
                            Si ya pagó, la confirmación llega en unos momentos. Si no completó el pago, puede hacerlo ahora.
                        @endif
                    </p>
                    <a href="{{ $urlPagar }}" class="boton boton-tienda mt-4"><x-icono nombre="tarjeta" clase="size-4.5" /> Pagar con tarjeta</a>
                @elseif ($pago->metodo === App\Enums\MetodoPago::ContraEntrega && $pendiente)
                    <p class="mt-3 text-sm text-stone-600">Pague <x-dinero :monto="$pago->monto" /> al recibir o recoger su pedido.</p>
                @elseif ($pago->estado === App\Enums\EstadoPago::Aprobado)
                    <p class="mt-3 text-sm text-stone-600">Pago confirmado el <x-fecha :valor="$pago->confirmado_at" formato="j M Y, H:i" />.</p>
                @endif
                @error('pago')<p class="error-campo">{{ $message }}</p>@enderror
            </section>
        @endif

        {{-- Seguimiento --}}
        <section class="mt-8 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-seguimiento" data-guia="3" data-guia-titulo="Seguimiento"
            data-guia-texto="Aquí ve en qué va su pedido. Le escribimos por correo cuando va en camino o está listo para recoger, y lo encuentra de nuevo en «Mi cuenta».">
            <h2 id="titulo-seguimiento" class="text-base font-semibold text-stone-900">Seguimiento</h2>
            <x-vitrina.etapas-pedido :pedido="$pedido" class="mt-5" />
            @if ($pedido->metodo_entrega === App\Enums\MetodoEntrega::Retiro && ! in_array($pedido->estado, [App\Enums\EstadoPedido::Entregado, App\Enums\EstadoPedido::Cancelado, App\Enums\EstadoPedido::Devuelto], true))
                <div class="mt-4 rounded-lg bg-stone-50 px-4 py-3 text-sm text-stone-700 ring-1 ring-stone-200">
                    Código para recoger: <strong class="text-lg tracking-widest text-stone-900">{{ $pedido->codigoRetiro() }}</strong>
                    <span class="block text-xs text-stone-500">Muéstrelo en la tienda. Le avisaremos por correo cuando esté listo.</span>
                </div>
            @endif
            <h3 class="mt-6 text-xs font-semibold tracking-wide text-stone-500 uppercase">Historial</h3>
            <ol class="mt-3 space-y-4">
                @foreach ($pedido->estados->sortByDesc('id') as $estado)
                    <li class="flex gap-3">
                        <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ $loop->first ? 'bg-tienda ring-4 ring-tienda/20' : 'bg-stone-300' }}" aria-hidden="true"></span>
                        <div>
                            <p class="text-sm font-semibold text-stone-900">{{ $estado->estado_nuevo->etiqueta() }}</p>
                            <p class="text-xs text-stone-500"><x-fecha :valor="$estado->created_at" formato="j M Y, H:i" /></p>
                            @if ($estado->nota)<p class="mt-1 text-sm text-stone-600">{{ $estado->nota }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Productos y montos --}}
        <section class="mt-6 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-productos">
            <h2 id="titulo-productos" class="text-base font-semibold text-stone-900">Productos</h2>
            <ul class="mt-4 divide-y divide-stone-100 text-sm">
                @foreach ($pedido->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <span>
                            <span class="block font-medium text-stone-900">{{ $item->cantidad }} × {{ $item->nombre_producto }}</span>
                            @if ($item->descripcion_variante)<span class="block text-xs text-stone-500">{{ $item->descripcion_variante }}</span>@endif
                        </span>
                        <x-dinero :monto="$item->subtotal" class="text-stone-700" />
                    </li>
                @endforeach
            </ul>
            <dl class="mt-4 space-y-2 border-t border-stone-200 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-stone-600">Productos</dt><dd><x-dinero :monto="$pedido->subtotal" /></dd></div>
                @if (bccomp($pedido->descuento, '0', 2) === 1)
                    <div class="flex justify-between text-tienda-tinta"><dt>Descuento</dt><dd>-<x-dinero :monto="$pedido->descuento" /></dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-stone-600">Envío</dt><dd><x-dinero :monto="$pedido->costo_envio" /></dd></div>
                <div class="flex justify-between border-t border-stone-200 pt-3 text-base"><dt class="font-semibold">Total</dt><dd><x-dinero :monto="$pedido->total" class="font-bold" /></dd></div>
            </dl>
            <p class="mt-2 text-xs text-stone-500">Precios con IVA incluido.</p>
        </section>

        {{-- Entrega y factura --}}
        <section class="mt-6 grid gap-6 sm:grid-cols-2">
            <div class="rounded-caja bg-white p-6 ring-1 ring-stone-200">
                <h2 class="text-base font-semibold text-stone-900">{{ $pedido->metodo_entrega->etiqueta() }}</h2>
                <p class="mt-3 text-sm text-stone-600">
                    @if ($pedido->puntoRetiro)
                        <strong class="text-stone-900">{{ $pedido->puntoRetiro->nombre }}</strong><br>{{ $pedido->puntoRetiro->direccion }}
                        @if ($pedido->puntoRetiro->horario)<br><span class="text-xs">{{ $pedido->puntoRetiro->horario }}</span>@endif
                    @else
                        {{ $pedido->direccion_entrega }}<br>{{ $pedido->municipio?->nombre }}, {{ $pedido->departamento?->nombre }}
                        @if ($pedido->referencia_entrega)<br><span class="text-xs">Referencia: {{ $pedido->referencia_entrega }}</span>@endif
                    @endif
                </p>
            </div>
            <div class="rounded-caja bg-white p-6 ring-1 ring-stone-200">
                <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                <p class="mt-3 text-sm text-stone-600">{{ $pedido->nombre_facturacion }}<br>NIT: {{ $pedido->nit_facturacion }}</p>
                @if ($urlFactura)
                    <a href="{{ $urlFactura }}" class="boton boton-tienda mt-4"><x-icono nombre="documento" clase="size-4.5" /> Descargar factura</a>
                @elseif ($pedido->estado->fuePagado())
                    <p class="mt-2 text-xs text-stone-500">Su factura electrónica se está emitiendo. Vuelva a esta página en unos minutos para descargarla.</p>
                @else
                    <p class="mt-2 text-xs text-stone-500">La factura electrónica se emite cuando se confirma el pago.</p>
                @endif
                @foreach ($notas as $nota)
                    <p class="mt-3 text-sm text-stone-600">
                        <a href="{{ $nota['url'] }}" class="font-medium text-tienda-tinta underline-offset-2 hover:underline">Nota de crédito por <x-dinero :monto="$nota['total']" /></a>
                        <span class="text-xs text-stone-500">· <x-fecha :valor="$nota['fecha']" formato="j M Y" /></span>
                    </p>
                @endforeach
            </div>
        </section>

        @if ($porCalificar->isNotEmpty() || $errors->has('resena'))
            <section class="mt-6 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-calificar">
                <h2 id="titulo-calificar" class="text-base font-semibold text-stone-900">Califique su compra</h2>
                <p class="mt-1 text-sm text-stone-600">Su opinión ayuda a otros compradores. La tienda la revisa antes de publicarla.</p>
                @error('resena')<x-alerta tipo="aviso" class="mt-4">{{ $message }}</x-alerta>@enderror
                @foreach ($porCalificar as $producto)
                    <form method="POST" action="{{ $urlResena }}" class="mt-5 space-y-3 border-t border-stone-100 pt-5" data-envio-unico>
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                        <p class="text-sm font-semibold text-stone-900">{{ $producto->nombre }}</p>
                        <fieldset>
                            <legend class="sr-only">Calificación de {{ $producto->nombre }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ([5, 4, 3, 2, 1] as $estrellas)
                                    <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm ring-1 ring-stone-200 has-checked:bg-stone-900 has-checked:text-white">
                                        <input type="radio" name="calificacion" value="{{ $estrellas }}" class="sr-only" required @checked($estrellas === 5)>
                                        {{ $estrellas }} ★
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <label for="comentario-{{ $producto->id }}" class="sr-only">Comentario sobre {{ $producto->nombre }}</label>
                        <textarea id="comentario-{{ $producto->id }}" name="comentario" rows="3" required minlength="3" maxlength="1000" class="entrada" placeholder="¿Qué le pareció?"></textarea>
                        <button type="submit" class="boton boton-tienda" data-texto-enviando="Enviando…">Enviar opinión</button>
                    </form>
                @endforeach
            </section>
        @endif

        @if ($urlVolverAComprar)
            <section class="mt-6 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-volver">
                <h2 id="titulo-volver" class="text-base font-semibold text-stone-900">¿Le gustó?</h2>
                <p class="mt-1 text-sm text-stone-600">Ponga lo mismo en su carrito, con el precio y las existencias de hoy. Puede cambiar las cantidades antes de pagar.</p>
                <form method="POST" action="{{ $urlVolverAComprar }}" class="mt-4">
                    @csrf
                    <button type="submit" class="boton boton-tienda">Volver a comprar</button>
                </form>
            </section>
        @endif

        @if ($pedido->estado === App\Enums\EstadoPedido::Entregado)
            <section class="mt-6 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-devolucion">
                <h2 id="titulo-devolucion" class="text-base font-semibold text-stone-900">¿Algo no está bien?</h2>
                <p class="mt-1 text-sm text-stone-600">Si un producto llegó dañado o no es lo que pidió, cuéntele a la tienda. Le responderán por correo para coordinar la devolución o el cambio.</p>
                <a href="{{ route('vitrina.quejas.create', ['pedido' => $pedido->numero, 'tipo' => App\Enums\CategoriaSolicitud::Devolucion->value]) }}" class="boton boton-tienda-contorno mt-4">Pedir una devolución</a>
            </section>
        @endif

        @if ($whatsapp)
            <p class="mt-6 text-center text-sm">
                <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="font-medium text-tienda-tinta underline-offset-2 hover:underline">¿Dudas? Escriba a la tienda por WhatsApp</a>
            </p>
        @endif

        <p class="mt-8 text-center text-sm text-stone-500">Guarde la dirección de esta página para volver a consultar su pedido.</p>
    </div>
</x-layouts.vitrina>
