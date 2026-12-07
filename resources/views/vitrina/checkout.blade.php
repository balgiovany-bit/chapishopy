@php
    $estilo = $tema->plantilla->value;
    $hayEnvio = $conCobertura->isNotEmpty();
    $metodoActual = old('metodo_entrega', $puntos->isNotEmpty() && ! $hayEnvio ? 'retiro' : 'envio');
@endphp
<x-layouts.vitrina titulo="Finalizar compra">
    <div class="mx-auto max-w-6xl px-5 sm:px-8">
        <a href="{{ route('vitrina.carrito.show') }}" class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
            <x-icono nombre="chevron-izquierda" clase="size-4" /> Volver al carrito
        </a>
        <h1 class="mt-3 {{ $estilo === 'minimalista' ? 'font-titulos text-3xl' : 'text-2xl font-bold tracking-tight sm:text-3xl' }} text-stone-900">Finalizar compra</h1>
        <x-recorrido-boton texto="¿Cómo comprar?" class="mt-2 -ml-2" />

        @if ($errors->has('carrito') || $errors->has('llave_idempotencia'))
            <x-alerta tipo="error" class="mt-6">{{ $errors->first('carrito') ?: $errors->first('llave_idempotencia') }}</x-alerta>
        @endif

        <form method="POST" action="{{ route('vitrina.checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem] lg:items-start"
            data-checkout data-cotizacion-url="{{ route('vitrina.checkout.cotizar') }}" data-envio-unico>
            @csrf
            <input type="hidden" name="llave_idempotencia" value="{{ $llave }}">

            <div class="space-y-6">
                {{-- Contacto --}}
                <section class="rounded-caja bg-white p-6 ring-1 ring-stone-200" data-guia="1" data-guia-titulo="Sus datos"
                    data-guia-texto="Revise su nombre y deje un teléfono donde le encuentren: la tienda o el mensajero le llaman si hay algún problema con la entrega.">
                    <h2 class="text-base font-semibold text-stone-900">1. Sus datos</h2>
                    <p class="mt-1 text-sm text-stone-600">El pedido queda en su cuenta: lo verá en <a href="{{ route('vitrina.cuenta.show') }}" class="font-medium text-tienda-tinta underline-offset-2 hover:underline">Mi cuenta</a> cuando vuelva.</p>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2">
                        <x-campo nombre="nombre" etiqueta="Nombre completo" requerido autocomplete="name" maxlength="120" class="sm:col-span-2" :valor="$cliente->nombre" />
                        <div>
                            <p class="etiqueta">Correo</p>
                            <p class="mt-1.5 truncate rounded-control bg-stone-50 px-3 py-2.5 text-sm text-stone-700 ring-1 ring-stone-200">{{ $cliente->email }}</p>
                            <p class="mt-1.5 text-xs text-stone-500">Ahí le avisaremos del estado de su pedido.</p>
                        </div>
                        <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" requerido autocomplete="tel" inputmode="tel" placeholder="5555 1234" :valor="$cliente->telefono" />
                    </div>
                </section>

                {{-- Entrega --}}
                <section class="rounded-caja bg-white p-6 ring-1 ring-stone-200" data-guia="2" data-guia-titulo="Entrega"
                    data-guia-texto="Elija si se lo enviamos o si lo recoge. Para envío, escoja departamento y municipio: el costo y los días se calculan solos. Si su municipio no aparece, la tienda todavía no envía ahí.">
                    <h2 class="text-base font-semibold text-stone-900">2. Entrega</h2>
                    <fieldset class="mt-5">
                        <legend class="sr-only">Método de entrega</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach ($metodos as $metodo)
                                @php($disponible = $metodo->value === 'envio' ? $hayEnvio : $puntos->isNotEmpty())
                                <label class="relative {{ $disponible ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}">
                                    <input type="radio" name="metodo_entrega" value="{{ $metodo->value }}" class="peer sr-only" data-metodo
                                        @checked($metodoActual === $metodo->value) @disabled(! $disponible)>
                                    <span class="flex items-center gap-3 rounded-xl p-4 ring-1 ring-stone-300 transition peer-checked:bg-tienda/5 peer-checked:ring-2 peer-checked:ring-tienda peer-focus-visible:outline-2 peer-focus-visible:outline-tienda">
                                        <x-icono :nombre="$metodo->value === 'envio' ? 'camion' : 'tienda'" clase="size-6 text-tienda-tinta" />
                                        <span>
                                            <span class="block text-sm font-semibold text-stone-900">{{ $metodo->etiqueta() }}</span>
                                            <span class="block text-xs text-stone-500">{{ $disponible ? ($metodo->value === 'envio' ? 'El costo depende de su municipio' : 'Sin costo de envío') : 'No disponible en esta tienda' }}</span>
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('metodo_entrega')<p class="error-campo">{{ $message }}</p>@enderror
                    </fieldset>

                    <div class="mt-6 space-y-5" data-seccion-envio @if ($metodoActual !== 'envio') hidden @endif>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="campo-departamento" class="etiqueta">Departamento</label>
                                <select id="campo-departamento" name="departamento_id" class="entrada-tienda mt-1.5" data-departamento-selector="campo-municipio" data-cotizar @disabled($metodoActual !== 'envio')>
                                    <option value="">Elija…</option>
                                    @foreach ($departamentos as $departamento)
                                        @php($cubierto = $conCobertura->has($departamento->id))
                                        <option value="{{ $departamento->id }}" @selected((string) old('departamento_id', $direccionGuardada?->departamento_id) === (string) $departamento->id) @disabled(! $cubierto)>{{ $departamento->nombre }}{{ $cubierto ? '' : ' (sin envío por ahora)' }}</option>
                                    @endforeach
                                </select>
                                @error('departamento_id')<p class="error-campo">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="campo-municipio" class="etiqueta">Municipio</label>
                                <select id="campo-municipio" name="municipio_id" class="entrada-tienda mt-1.5" data-cotizar @disabled($metodoActual !== 'envio')>
                                    <option value="">Elija…</option>
                                    @foreach ($municipios as $municipio)
                                        <option value="{{ $municipio->id }}" data-departamento="{{ $municipio->departamento_id }}" @selected((string) old('municipio_id', $direccionGuardada?->municipio_id) === (string) $municipio->id)>{{ $municipio->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('municipio_id')<p class="error-campo">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <x-campo nombre="direccion" etiqueta="Dirección" maxlength="255" autocomplete="street-address" placeholder="3a. calle 4-15 zona 10" requerido :disabled="$metodoActual !== 'envio'" :valor="$direccionGuardada?->direccion" />
                        <x-campo nombre="referencia" etiqueta="Referencia para encontrar la dirección" maxlength="255" placeholder="Portón negro, frente al parque" :disabled="$metodoActual !== 'envio'" :valor="$direccionGuardada?->referencia" />
                        <x-mapa-elegir vitrina etiqueta="Marque dónde le entregamos" :latitud="$direccionGuardada?->latitud" :longitud="$direccionGuardada?->longitud"
                            ayuda="Así el repartidor llega sin perderse. Toque el mapa en su casa, o use su ubicación si está ahí." />
                    </div>

                    <div class="mt-6" data-seccion-retiro @if ($metodoActual !== 'retiro') hidden @endif>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="etiqueta">¿Dónde lo recoge?</p>
                            @if ($hayUbicaciones ?? false)
                                <a href="{{ route('vitrina.ubicaciones') }}" target="_blank" rel="noopener" data-enlace-ubicaciones class="text-sm font-medium text-tienda-tinta underline-offset-2 hover:underline">Verlas en el mapa</a>
                            @endif
                        </div>
                        <div class="mt-2 space-y-2">
                            @foreach ($puntos as $punto)
                                <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-stone-200 has-checked:ring-2 has-checked:ring-tienda">
                                    <input type="radio" name="punto_retiro_id" value="{{ $punto->id }}" class="mt-1 accent-(--color-tienda)" data-cotizar @disabled($metodoActual !== 'retiro') @checked((string) old('punto_retiro_id') === (string) $punto->id)>
                                    <span class="text-sm">
                                        <span class="block font-semibold text-stone-900">{{ $punto->nombre }}</span>
                                        <span class="block text-stone-600">{{ $punto->direccion }}, {{ $punto->municipio?->nombre }}</span>
                                        @if ($punto->horario)<span class="block text-xs text-stone-500">{{ $punto->horario }}</span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @error('punto_retiro_id')<p class="error-campo">{{ $message }}</p>@enderror
                    </div>
                </section>

                {{-- Pago --}}
                <section class="rounded-caja bg-white p-6 ring-1 ring-stone-200" data-guia="3" data-guia-titulo="Pago"
                    data-guia-texto="Elija cómo pagar. Con transferencia, después de confirmar le mostramos la cuenta y sube la foto del comprobante. Con tarjeta, paga en la página segura de la pasarela: aquí nunca se escribe el número de tarjeta.">
                    <h2 class="text-base font-semibold text-stone-900">3. Pago</h2>
                    @if ($metodosPago === [])
                        <p class="mt-3 text-sm text-red-700">Esta tienda todavía no configuró cómo recibir pagos. Escríbale para coordinar.</p>
                    @else
                        <fieldset class="mt-5 space-y-2">
                            <legend class="sr-only">Método de pago</legend>
                            @foreach ($metodosPago as $metodoPago)
                                <label class="flex cursor-pointer gap-3 rounded-xl p-4 ring-1 ring-stone-200 transition has-checked:bg-tienda/5 has-checked:ring-2 has-checked:ring-tienda">
                                    <input type="radio" name="metodo_pago" value="{{ $metodoPago->value }}" class="mt-1 accent-(--color-tienda)" required
                                        @checked(old('metodo_pago', $metodosPago[0]->value) === $metodoPago->value)>
                                    <span class="text-sm">
                                        <span class="flex items-center gap-2 font-semibold text-stone-900">
                                            <x-icono :nombre="match ($metodoPago->value) { 'tarjeta' => 'tarjeta', 'transferencia' => 'documento', default => 'camion' }" clase="size-5 text-tienda-tinta" />
                                            {{ $metodoPago->etiqueta() }}
                                        </span>
                                        <span class="mt-0.5 block text-stone-600">{{ $metodoPago->descripcion() }}</span>
                                        @if ($metodoPago->value === 'tarjeta' && config('pasarela.marcas_tarjeta'))
                                            <span class="mt-2 flex flex-wrap gap-1.5" aria-label="Tarjetas aceptadas">
                                                @foreach (config('pasarela.marcas_tarjeta') as $marca)
                                                    <span class="rounded-md bg-white px-2 py-0.5 text-xs font-semibold text-stone-700 ring-1 ring-stone-300">{{ $marca }}</span>
                                                @endforeach
                                                <span class="text-xs text-stone-500">crédito o débito</span>
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            @endforeach
                        </fieldset>
                    @endif
                    @error('metodo_pago')<p class="error-campo">{{ $message }}</p>@enderror
                </section>

                {{-- Factura --}}
                <section class="rounded-caja bg-white p-6 ring-1 ring-stone-200" data-guia="4" data-guia-titulo="Factura"
                    data-guia-texto="Deje CF si no necesita factura a su nombre. Si escribe su NIT, comprobamos que sea válido y llenamos el nombre registrado.">
                    <h2 class="text-base font-semibold text-stone-900">4. Factura</h2>
                    <div class="mt-5 grid gap-5 sm:grid-cols-2" data-consulta-nit="{{ route('vitrina.checkout.nit') }}">
                        <x-campo nombre="nit" etiqueta="NIT" :valor="old('nit', $cliente?->nit ?? 'CF')" requerido maxlength="15" ayuda="Deje CF si no necesita factura a su nombre. Al escribirlo comprobamos que sea válido." />
                        <x-campo nombre="nombre_facturacion" etiqueta="Nombre en la factura" maxlength="120" ayuda="Si lo deja vacío, usamos su nombre o «Consumidor final»." />
                        <p data-nit-estado aria-live="polite" hidden class="text-sm sm:col-span-2"></p>
                    </div>
                    <div class="mt-5">
                        <label for="campo-notas" class="etiqueta">Notas para la tienda <span class="font-normal text-stone-400">(opcional)</span></label>
                        <textarea id="campo-notas" name="notas" rows="2" maxlength="500" class="entrada-tienda mt-1.5">{{ old('notas') }}</textarea>
                    </div>
                </section>
            </div>

            {{-- Resumen --}}
            <aside class="rounded-caja bg-stone-50 p-6 ring-1 ring-stone-200 lg:sticky lg:top-28" aria-labelledby="titulo-resumen">
                <h2 id="titulo-resumen" class="text-base font-semibold text-stone-900">Su pedido</h2>
                <ul class="mt-4 divide-y divide-stone-200 text-sm">
                    @foreach ($resumen->lineas as $linea)
                        <li class="flex justify-between gap-3 py-2.5">
                            <span class="min-w-0">
                                <span class="block truncate font-medium text-stone-900">{{ $linea->item->cantidad }} × {{ $linea->nombre }}</span>
                                @if ($linea->conOpciones)<span class="block text-xs text-stone-500">{{ $linea->descripcionVariante }}</span>@endif
                            </span>
                            <x-dinero :monto="$linea->subtotal" class="shrink-0 text-stone-700" />
                        </li>
                    @endforeach
                </ul>

                <div class="mt-4 border-t border-stone-200 pt-4">
                    <label for="campo-cupon" class="etiqueta">Cupón de descuento</label>
                    <div class="mt-1.5 flex gap-2">
                        <input id="campo-cupon" name="cupon" value="{{ old('cupon') }}" maxlength="40" autocomplete="off" class="entrada-tienda uppercase" placeholder="CÓDIGO">
                        <button type="button" class="boton boton-secundario shrink-0" data-aplicar-cupon>Aplicar</button>
                    </div>
                    <p class="error-campo" data-error-campo="cupon" @unless ($errors->has('cupon')) hidden @endunless>{{ $errors->first('cupon') }}</p>
                </div>

                <dl class="mt-5 space-y-2.5 text-sm">
                    <div class="flex justify-between"><dt class="text-stone-600">Productos</dt><dd><x-dinero :monto="$resumen->subtotal" data-resumen="subtotal" /></dd></div>
                    <div class="flex justify-between text-tienda-tinta" data-fila-descuento hidden><dt>Descuento</dt><dd>-<span data-resumen="descuento"></span></dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Envío</dt><dd data-resumen="envio" class="text-stone-500">Elija la entrega</dd></div>
                    <div class="flex justify-between border-t border-stone-200 pt-3 text-base"><dt class="font-semibold text-stone-900">Total</dt><dd data-resumen="total" class="font-bold text-stone-900">—</dd></div>
                </dl>
                <p class="mt-2 text-xs text-stone-500" data-resumen="dias"></p>
                <p class="mt-3 error-campo" data-error-campo="municipio_id" hidden></p>

                <button type="submit" class="boton boton-tienda mt-6 w-full py-3 text-base {{ $estilo === 'moderna' ? 'rounded-full' : '' }}" data-texto-enviando="Confirmando…"
                    data-guia="5" data-guia-texto="Revise el total y presione «Confirmar pedido» una sola vez. Le enviamos un correo con el detalle de su pedido.">
                    Confirmar pedido
                </button>
                <p class="mt-3 text-xs leading-relaxed text-stone-500">
                    Precios con IVA incluido. El total final lo calcula la tienda al confirmar, con los precios y existencias de ese momento.
                    Con tarjeta, al confirmar le llevamos a la página segura de la pasarela.
                </p>
            </aside>
        </form>
    </div>
</x-layouts.vitrina>
