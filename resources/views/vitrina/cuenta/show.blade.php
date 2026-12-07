<x-layouts.vitrina titulo="Mi cuenta">
    @php
        $secciones = ['pedidos' => 'Mis pedidos'] + ($avisosExistencia->isNotEmpty() ? ['avisos-existencia' => 'Avísame'] : []) + ($ofertas->isNotEmpty() ? ['ofertas' => 'Ofertas'] : [])
            + ['datos' => 'Mis datos', 'direcciones' => 'Direcciones', 'seguridad' => 'Seguridad', 'avisos' => 'Promociones'];
    @endphp
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="grid size-12 place-items-center rounded-full bg-tienda/10 text-lg font-semibold text-tienda-tinta" aria-hidden="true">{{ mb_strtoupper(mb_substr($cliente->nombre, 0, 1)) }}</span>
                <div>
                    <p class="text-sm text-stone-500">Mi cuenta</p>
                    <h1 class="text-2xl font-bold tracking-tight text-stone-900">{{ $cliente->nombre }}</h1>
                    <p class="text-sm text-stone-500">{{ $cliente->email }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('vitrina.cuenta.salir') }}">
                @csrf
                <button type="submit" class="boton boton-tienda-contorno">Cerrar sesión</button>
            </form>
        </div>

        @if ($cliente->email_verified_at === null)
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-caja bg-acento-50 p-4 text-sm text-acento-800 ring-1 ring-acento-600/20">
                <p class="min-w-0 flex-1">Confirme su correo con el enlace que le enviamos. Sin eso no podrá volver a entrar otro día ni recibirá las ofertas de la tienda.</p>
                <form method="POST" action="{{ route('vitrina.cuenta.confirmacion') }}">
                    @csrf
                    <button type="submit" class="boton boton-tienda-contorno" data-texto-enviando="Enviando…">Enviar el enlace otra vez</button>
                </form>
            </div>
        @endif

        {{-- Guías: repetir las de esta pantalla o volver a ver todas (recorrido.js muestra los botones). --}}
        <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1">
            <x-recorrido-boton texto="¿Cómo funciona mi cuenta?" class="-ml-2" />
            <span data-recorrido-reiniciar-tarjeta hidden>
                <button type="button" data-recorrido-reiniciar data-guia="3" data-guia-titulo="Volver a ver las guías"
                    data-guia-texto="¿Quiere repasar cómo comprar? Con este botón las indicaciones vuelven a salir en el producto, el carrito, el pago y su pedido."
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1.5 text-sm font-medium text-stone-500 hover:bg-stone-100 hover:text-stone-800">
                    <x-icono nombre="reanudar" clase="size-4.5" /> Volver a ver las guías
                </button>
            </span>
        </div>

        <x-vitrina.pestanas-cuenta :secciones="$secciones" en-pagina data-guia="1" data-guia-titulo="Su cuenta por partes"
            data-guia-texto="Cada pestaña muestra una parte de su cuenta: pedidos, datos, direcciones y seguridad. La pestaña subrayada es donde está ahora." />

        {{-- Pedidos --}}
        <section id="pedidos" data-seccion-cuenta="pedidos" data-visible class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-mis-pedidos"
            data-guia="2" data-guia-titulo="Mis pedidos"
            data-guia-texto="Sus compras en esta tienda. Abra una para ver en qué va, subir el comprobante si pagó por transferencia o descargar su factura.">
            <h2 id="titulo-mis-pedidos" class="text-base font-semibold text-stone-900">Mis pedidos</h2>
            @if ($pedidos->isEmpty())
                <p class="mt-3 text-sm text-stone-600">Aún no tiene pedidos en esta tienda.</p>
            @else
                <ul class="mt-4 divide-y divide-stone-100">
                    @foreach ($pedidos as ['pedido' => $pedido, 'enlace' => $enlace])
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <a href="{{ $enlace }}" class="font-semibold text-stone-900 underline-offset-2 hover:underline">Pedido #{{ $pedido->numero }}</a>
                            <span class="text-stone-500"><x-fecha :valor="$pedido->created_at" formato="j M Y" /></span>
                            <x-insignia :tono="$pedido->estado->tono()">{{ $pedido->estado->etiqueta() }}</x-insignia>
                            <x-dinero :monto="$pedido->total" class="font-medium text-stone-900" />
                            @if ($pedido->guia_envio)
                                @php($rastreo = App\Servicios\Pedidos\EnlaceRastreo::para($pedido->courier, $pedido->guia_envio))
                                <p class="w-full text-xs text-stone-500">
                                    Envío con {{ $pedido->courier }} · guía <span class="font-mono">{{ $pedido->guia_envio }}</span>
                                    @if ($rastreo) · <a href="{{ $rastreo }}" target="_blank" rel="noopener noreferrer" class="font-medium text-tienda-tinta hover:underline">Rastrear</a>@endif
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- «Avísame cuando haya» pendientes: se cancelan aquí --}}
        @if ($avisosExistencia->isNotEmpty())
            <section id="avisos-existencia" data-seccion-cuenta="avisos-existencia" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-avisos-existencia">
                <h2 id="titulo-avisos-existencia" class="text-base font-semibold text-stone-900">Avísame cuando haya</h2>
                <p class="mt-1 text-sm text-stone-600">Le escribimos una vez, apenas la tienda reponga cada uno.</p>
                <ul class="mt-4 divide-y divide-stone-100">
                    @foreach ($avisosExistencia as $aviso)
                        @continue($aviso->variante?->producto === null)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <a href="{{ route('vitrina.producto', ['producto' => $aviso->variante->producto->slug]) }}" class="min-w-0 font-medium text-stone-900 underline-offset-2 hover:underline">
                                {{ $aviso->variante->producto->nombre }}@if ($aviso->variante->descripcion() !== 'Única') <span class="font-normal text-stone-500">({{ $aviso->variante->descripcion() }})</span>@endif
                            </a>
                            <form method="POST" action="{{ route('vitrina.avisos-existencia.destroy', ['aviso' => $aviso->id]) }}" data-envio-unico>
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-medium text-stone-500 hover:text-stone-900">Cancelar aviso</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Ofertas: lo que la tienda tiene rebajado ahora --}}
        @if ($ofertas->isNotEmpty())
            <section id="ofertas" data-seccion-cuenta="ofertas" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-ofertas">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="titulo-ofertas" class="text-base font-semibold text-stone-900">Ofertas para usted</h2>
                    <a href="{{ route('vitrina.catalogo', ['ofertas' => 1]) }}" class="text-sm font-medium text-tienda-tinta underline-offset-2 hover:underline">Ver todas</a>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach ($ofertas as $producto)
                        <x-vitrina.tarjeta-producto :producto="$producto" :estilo="$tema->plantilla->value" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Datos personales --}}
        <section id="datos" data-seccion-cuenta="datos" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-datos">
            <h2 id="titulo-datos" class="text-base font-semibold text-stone-900">Mis datos</h2>
            <p class="mt-1 text-sm text-stone-500">Con ellos llenamos su compra para que no tenga que escribirlos cada vez.</p>
            <form method="POST" action="{{ route('vitrina.cuenta.datos') }}" class="mt-5 grid gap-5 sm:grid-cols-2" data-envio-unico>
                @csrf
                @method('PUT')
                <x-campo nombre="nombre" etiqueta="Nombre completo" requerido autocomplete="name" maxlength="120" :valor="$cliente->nombre" class="sm:col-span-2" />
                <x-campo nombre="telefono" etiqueta="Teléfono" tipo="tel" autocomplete="tel" inputmode="tel" placeholder="5555 1234" :valor="$cliente->telefono" />
                <x-campo nombre="nit" etiqueta="NIT para sus facturas" maxlength="15" :valor="$cliente->nit" placeholder="CF" ayuda="Déjelo vacío si prefiere consumidor final." />
                <div class="sm:col-span-2">
                    <p class="text-xs text-stone-500">Su correo, {{ $cliente->email }}, es con el que entra a su cuenta y no se cambia desde aquí.</p>
                    <button type="submit" class="boton boton-tienda mt-4" data-texto-enviando="Guardando…">Guardar mis datos</button>
                </div>
            </form>
        </section>

        {{-- Direcciones --}}
        <section id="direcciones" data-seccion-cuenta="direcciones" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-direcciones">
            <h2 id="titulo-direcciones" class="text-base font-semibold text-stone-900">Direcciones de envío</h2>
            <p class="mt-1 text-sm text-stone-500">La principal se usa sola al comprar. Puede guardar hasta {{ $maximoDirecciones }}.</p>

            @if ($direcciones->isNotEmpty())
                <ul class="mt-5 space-y-3">
                    @foreach ($direcciones as $direccion)
                        <li class="rounded-caja ring-1 {{ $direccion->es_principal ? 'bg-tienda/5 ring-tienda/25' : 'ring-stone-200' }}">
                            <div class="flex flex-wrap items-start justify-between gap-3 p-4">
                                <div class="min-w-0 text-sm">
                                    <p class="font-semibold text-stone-900">
                                        {{ $direccion->nombre_contacto }}
                                        @if ($direccion->es_principal)<span class="ml-2 rounded-full bg-tienda/10 px-2 py-0.5 text-xs font-medium text-tienda-tinta">Principal</span>@endif
                                    </p>
                                    <p class="mt-1 text-stone-700">{{ $direccion->direccion }}</p>
                                    <p class="text-stone-500">{{ $direccion->municipio->nombre }}, {{ $direccion->departamento->nombre }} · {{ $direccion->telefono }}</p>
                                    @if ($direccion->referencia)<p class="mt-1 text-xs text-stone-500">{{ $direccion->referencia }}</p>@endif
                                </div>
                                <form method="POST" action="{{ route('vitrina.cuenta.direcciones.destroy', ['direccion' => $direccion->id]) }}" data-envio-unico>
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-stone-500 underline-offset-2 hover:text-red-700 hover:underline">Borrar</button>
                                </form>
                            </div>
                            <details class="border-t border-stone-100">
                                <summary class="cursor-pointer px-4 py-2.5 text-xs font-semibold text-tienda-tinta">Editar</summary>
                                <form method="POST" action="{{ route('vitrina.cuenta.direcciones.update', ['direccion' => $direccion->id]) }}" class="space-y-4 px-4 pb-4" data-envio-unico>
                                    @csrf
                                    @method('PUT')
                                    @include('vitrina.cuenta.campos-direccion', ['direccion' => $direccion, 'prefijo' => 'direccion-'.$direccion->id])
                                    <button type="submit" class="boton boton-tienda" data-texto-enviando="Guardando…">Guardar cambios</button>
                                </form>
                            </details>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($direcciones->count() < $maximoDirecciones)
                <details class="mt-5 rounded-caja ring-1 ring-stone-200" @if ($direcciones->isEmpty() || $errors->hasAny(['nombre_contacto', 'direccion', 'departamento_id', 'municipio_id'])) open @endif>
                    <summary class="cursor-pointer px-4 py-3 text-sm font-semibold text-stone-900">+ Agregar una dirección</summary>
                    <form method="POST" action="{{ route('vitrina.cuenta.direcciones.store') }}" class="space-y-4 px-4 pb-4" data-envio-unico>
                        @csrf
                        @include('vitrina.cuenta.campos-direccion', ['direccion' => null, 'prefijo' => 'direccion-nueva'])
                        <button type="submit" class="boton boton-tienda" data-texto-enviando="Guardando…">Guardar dirección</button>
                    </form>
                </details>
            @else
                @error('direccion')<p class="error-campo">{{ $message }}</p>@enderror
            @endif
        </section>

        {{-- Contraseña --}}
        <section id="seguridad" data-seccion-cuenta="seguridad" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-seguridad">
            <h2 id="titulo-seguridad" class="text-base font-semibold text-stone-900">Contraseña</h2>
            @if ($cliente->google_id)
                <p class="mt-1 text-sm text-stone-500">Usted entra con Google. Si también quiere entrar con contraseña, cierre sesión y use «¿Olvidó su contraseña?» para crear una.</p>
            @endif
            <form method="POST" action="{{ route('vitrina.cuenta.seguridad') }}" class="mt-5 grid gap-5 sm:grid-cols-2" data-envio-unico>
                @csrf
                @method('PUT')
                <x-campo nombre="password_actual" etiqueta="Contraseña actual" tipo="password" requerido autocomplete="current-password" class="sm:col-span-2"
                    ayuda="¿No la recuerda? Cierre sesión y use «Olvidé mi contraseña»." />
                <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" requerido autocomplete="new-password" ayuda="Al menos 10 caracteres, con letras y números." />
                <x-campo nombre="password_confirmation" etiqueta="Repita la contraseña nueva" tipo="password" requerido autocomplete="new-password" />
                <div class="sm:col-span-2">
                    <button type="submit" class="boton boton-tienda" data-texto-enviando="Guardando…">Cambiar contraseña</button>
                </div>
            </form>
        </section>

        {{-- Avisos --}}
        <section id="avisos" data-seccion-cuenta="avisos" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-avisos">
            <h2 id="titulo-avisos" class="text-base font-semibold text-stone-900">Promociones por correo</h2>
            <form method="POST" action="{{ route('vitrina.cuenta.avisos') }}" class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="acepta_marketing" value="{{ $cliente->acepta_marketing ? '0' : '1' }}">
                <span class="text-stone-600">{{ $cliente->acepta_marketing ? 'Recibe las ofertas, descuentos y novedades de la tienda, y recordatorios de su carrito.' : 'No recibe ofertas ni novedades de la tienda.' }}</span>
                <button type="submit" class="boton boton-tienda-contorno">{{ $cliente->acepta_marketing ? 'Dejar de recibirlas' : 'Quiero recibirlas' }}</button>
            </form>
            <p class="mt-3 text-xs text-stone-500">Los correos de sus pedidos y facturas le llegan siempre.</p>
        </section>

        {{-- Cerrar la cuenta --}}
        <section id="cerrar" data-seccion-cuenta="seguridad" class="mt-6 scroll-mt-24 rounded-caja bg-white p-6 ring-1 ring-stone-200/80" aria-labelledby="titulo-cerrar">
            <details @if ($errors->has('confirmacion')) open @endif>
                <summary id="titulo-cerrar" class="cursor-pointer text-base font-semibold text-stone-900">Cerrar mi cuenta</summary>
                <p class="mt-3 text-sm text-stone-600">
                    Se borran su nombre, su correo, su teléfono, su NIT y sus direcciones, y ya no podrá entrar con esta
                    cuenta. Sus pedidos y facturas se conservan en la tienda, como lo pide la ley; si después vuelve, puede
                    crear una cuenta nueva con el mismo correo. Esto no se puede deshacer.
                </p>
                <form method="POST" action="{{ route('vitrina.cuenta.cerrar') }}" class="mt-4 grid gap-4 sm:max-w-md" data-envio-unico>
                    @csrf
                    @method('DELETE')
                    <x-campo nombre="confirmacion" etiqueta="Para confirmar, escriba su correo" tipo="email" requerido autocomplete="off" :ayuda="$cliente->email" />
                    <div>
                        <button type="submit" class="boton border border-red-300 bg-white text-red-700 hover:bg-red-50" data-texto-enviando="Cerrando…">Cerrar mi cuenta</button>
                    </div>
                </form>
            </details>
        </section>
    </div>
</x-layouts.vitrina>
