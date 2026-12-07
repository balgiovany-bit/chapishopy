@php($estilo = $tema->plantilla->value)
<x-layouts.vitrina titulo="Carrito">
    <div class="mx-auto max-w-7xl px-5 sm:px-8">
        <h1 class="{{ $estilo === 'minimalista' ? 'text-center font-titulos text-3xl' : 'text-2xl font-bold tracking-tight sm:text-3xl' }} text-stone-900">Su carrito</h1>
        <x-recorrido-boton texto="¿Cómo comprar?" class="mt-2 -ml-2" />

        @if ($resumen->estaVacio())
            <x-estado-vacio class="mt-6" icono="bolsa" titulo="Su carrito está vacío" descripcion="Cuando agregue productos, aparecerán aquí. Su carrito se guarda aunque cierre el navegador.">
                <a href="{{ route('vitrina.portada') }}" class="boton boton-tienda">Seguir comprando</a>
            </x-estado-vacio>
        @else
            <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_22rem] lg:items-start">
                <ul class="divide-y divide-stone-200 border-y border-stone-200" aria-label="Productos en el carrito" data-guia="1" data-guia-titulo="Lo que lleva"
                    data-guia-texto="Cambie la cantidad y presione «Actualizar», o quite lo que ya no quiere. Si algo se agotó o cambió de precio, se lo avisamos aquí antes de pagar.">
                    @foreach ($resumen->lineas as $linea)
                        <li class="flex gap-4 py-5 sm:gap-6">
                            <div class="size-20 shrink-0 overflow-hidden rounded-xl bg-stone-100 sm:size-24">
                                <x-imagen :public-id="$linea->imagen" :ancho="200" :alt="$linea->nombre" class="size-full {{ $linea->disponible ? '' : 'opacity-50 grayscale' }}" />
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:justify-between">
                                <div class="min-w-0">
                                    @if ($linea->slug)
                                        <a href="{{ route('vitrina.producto', ['producto' => $linea->slug]) }}" class="font-semibold text-stone-900 hover:underline">{{ $linea->nombre }}</a>
                                    @else
                                        <p class="font-semibold text-stone-900">{{ $linea->nombre }}</p>
                                    @endif
                                    @if ($linea->conOpciones)
                                        <p class="mt-0.5 text-sm text-stone-500">{{ $linea->descripcionVariante }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-stone-600"><x-dinero :monto="$linea->precioUnitario" /> c/u</p>
                                    @if ($linea->disponible)
                                        <p class="mt-0.5 text-xs text-stone-500">Puede llevar hasta {{ $linea->maximo }}</p>
                                    @endif
                                    @if ($linea->aviso)
                                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-lg bg-acento-50 px-2.5 py-1 text-xs font-medium text-acento-800 ring-1 ring-acento-600/20">
                                            <x-icono nombre="alerta" clase="size-4 shrink-0" /> {{ $linea->aviso }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3 sm:flex-col sm:items-end sm:justify-between">
                                    <form method="POST" action="{{ route('vitrina.carrito.actualizar', ['item' => $linea->item->id]) }}" class="flex items-center gap-2" data-cantidad-carrito>
                                        @csrf
                                        @method('PATCH')
                                        <label for="cantidad-{{ $linea->item->id }}" class="sr-only">Cantidad de {{ $linea->nombre }}</label>
                                        <input id="cantidad-{{ $linea->item->id }}" type="number" name="cantidad" value="{{ $linea->item->cantidad }}" min="1" max="{{ $linea->maximo }}" inputmode="numeric"
                                            class="entrada-tienda w-20 py-2 text-center tabular-nums">
                                        <button type="submit" class="text-xs font-semibold text-tienda-tinta hover:underline" data-cantidad-actualizar>Actualizar</button>
                                    </form>
                                    <div class="ml-auto flex items-center gap-3 sm:ml-0">
                                        <x-dinero :monto="$linea->subtotal" class="font-semibold {{ $linea->disponible ? 'text-stone-900' : 'text-stone-400 line-through' }}" />
                                        <form method="POST" action="{{ route('vitrina.carrito.quitar', ['item' => $linea->item->id]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg p-1.5 text-stone-400 transition hover:bg-stone-100 hover:text-red-600" aria-label="Quitar {{ $linea->nombre }} del carrito">
                                                <x-icono nombre="basura" clase="size-5" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <aside class="rounded-caja bg-stone-50 p-6 ring-1 ring-stone-200 lg:sticky lg:top-28" aria-labelledby="titulo-resumen" data-guia="2" data-guia-titulo="Para pagar"
                    data-guia-texto="Cuando esté listo, presione «Finalizar compra». Le pediremos ingresar o crear su cuenta en un minuto; su carrito no se pierde. El envío se calcula en el siguiente paso.">
                    <h2 id="titulo-resumen" class="text-base font-semibold text-stone-900">Resumen</h2>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between">
                            <dt class="text-stone-600">Productos ({{ $resumen->unidades }})</dt>
                            <dd><x-dinero :monto="$resumen->subtotal" class="font-medium text-stone-900" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-stone-600">Envío</dt>
                            <dd class="text-stone-500">Se calcula al finalizar</dd>
                        </div>
                        <div class="flex justify-between border-t border-stone-200 pt-3 text-base">
                            <dt class="font-semibold text-stone-900">Subtotal</dt>
                            <dd><x-dinero :monto="$resumen->subtotal" class="font-bold text-stone-900" /></dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-xs text-stone-500">Precios con IVA incluido. El total se confirma al finalizar la compra con los precios vigentes.</p>
                    @if ($resumen->hayAvisos())
                        <p class="mt-4 text-xs font-medium text-acento-800">Algunos productos necesitan atención antes de continuar.</p>
                    @endif
                    @if ($resumen->hayAvisos() || $resumen->unidades === 0)
                        <button type="button" disabled class="boton boton-tienda mt-6 w-full py-3">Finalizar compra</button>
                        <p class="mt-2 text-center text-xs text-stone-500">Resuelva los avisos de su carrito para continuar.</p>
                    @else
                        <a href="{{ route('vitrina.checkout.show') }}" class="boton boton-tienda mt-6 w-full py-3">Finalizar compra <x-icono nombre="flecha-derecha" clase="size-4.5" /></a>
                        @unless ($conCuenta)
                            <p class="mt-2 text-center text-xs text-stone-500">Para terminar la compra ingrese a su cuenta o créela en un minuto. Su carrito no se pierde.</p>
                        @endunless
                    @endif
                    <a href="{{ route('vitrina.portada') }}" class="mt-4 block text-center text-sm font-medium text-tienda-tinta hover:underline">Seguir comprando</a>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.vitrina>
