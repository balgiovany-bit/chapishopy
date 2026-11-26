@php
    $usuario = auth()->user();
    $esDueno = $usuario->esDueno();
    $puedeCatalogo = $usuario->gestionaCatalogo();
@endphp
<x-layouts.panel titulo="Inicio">
    <x-encabezado-pagina :antetitulo="$tienda->nombre" titulo="Hola, {{ explode(' ', $usuario->nombre)[0] }}"
        descripcion="El resumen de su tienda: ventas, lo que espera su atención y los pasos que faltan." />

    <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-estadistica etiqueta="Estado de la tienda" :valor="$tienda->estado->etiqueta()" icono="tienda" detalle="Dirección: {{ $tienda->slug }}" />
        <x-estadistica etiqueta="Plan" :valor="$suscripcion?->plan?->nombre ?? 'Sin plan'" icono="capas" tono="acento"
            :detalle="$suscripcion?->estadoEfectivo()->etiqueta()" />
        <x-estadistica etiqueta="Productos en la vitrina" :valor="(string) $productosEnVitrina" icono="cubo" tono="neutro" detalle="Visibles para sus compradores" />
        <x-estadistica etiqueta="Empleados activos" :valor="$empleadosActivos.($suscripcion?->plan?->limite_empleados !== null ? ' / '.$suscripcion->plan->limite_empleados : '')" icono="usuarios" tono="neutro" detalle="Sin contar al dueño" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1fr_1fr]">
        <x-estadistica etiqueta="Ventas de los últimos 30 días" :valor="App\Servicios\Dinero::formatear($resumen['ventas'])" icono="grafica" tono="acento"
            :detalle="$resumen['pedidosPagados'].' '.($resumen['pedidosPagados'] === 1 ? 'pedido pagado' : 'pedidos pagados')" />

        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Requiere su atención</h2>
            @if ($resumen['pendientes'] === [])
                <p class="mt-2 text-stone-500">Todo al día.</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach ($resumen['pendientes'] as $titulo => $pendiente)
                        <li class="flex items-center justify-between gap-3">
                            <a href="{{ $pendiente['ruta'] }}" class="text-stone-700 hover:text-marca-700 hover:underline">{{ $titulo }}</a>
                            <span class="rounded-full bg-acento-100 px-2 py-0.5 text-xs font-semibold text-acento-800 tabular-nums">{{ $pendiente['cantidad'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="tarjeta p-5 text-sm">
            <h2 class="font-semibold text-stone-900">Poco stock</h2>
            @if ($resumen['stockBajo']->isEmpty())
                <p class="mt-2 text-stone-500">Ningún producto visible está por agotarse.</p>
            @else
                <ul class="mt-3 space-y-2">
                    @foreach ($resumen['stockBajo'] as $variante)
                        <li class="flex items-center justify-between gap-3">
                            <a href="{{ route('panel.productos.edit', $variante->producto_id) }}" class="truncate text-stone-700 hover:text-marca-700 hover:underline">{{ $variante->producto?->nombre }}@if ($variante->valores->isNotEmpty()) · {{ $variante->descripcion() }}@endif</a>
                            <span class="shrink-0 tabular-nums {{ $variante->stock === 0 ? 'font-semibold text-red-700' : 'text-stone-600' }}">{{ $variante->stock === 0 ? 'Agotado' : $variante->stock }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="mt-8 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="tarjeta overflow-hidden">
            <div class="border-b border-stone-100 px-6 py-5">
                <h2 class="text-base font-semibold text-stone-900">Ponga su tienda en marcha</h2>
                <p class="mt-1 text-sm text-stone-500">Los pasos para empezar a vender.</p>
            </div>
            <ol class="divide-y divide-stone-100">
                @php
                    $pasos = [
                        ['Proteja su cuenta con verificación en dos pasos', $usuario->tieneDosFactoresActivos(), $esDueno ? route('panel.dos-factores.edit') : null],
                        ['Complete los datos fiscales y de contacto', filled($tienda->nit) && filled($tienda->telefono) && filled($tienda->municipio_id), $esDueno ? route('panel.tienda.edit') : null],
                        ['Publique sus productos', $productosEnVitrina > 0, $puedeCatalogo ? route('panel.productos.index') : null],
                        ['Dé a su vitrina sus colores y su logo', $aparienciaPersonalizada, $esDueno ? route('panel.apariencia.edit') : null],
                        ['Escriba sus páginas de envíos y devoluciones', $paginasPublicadas > 0, $puedeCatalogo ? route('panel.paginas.create') : null],
                        ['Abra su tienda al público', $tienda->esPublica(), null],
                        ['Configure envíos y cobros', false, null],
                    ];
                @endphp
                @foreach ($pasos as [$texto, $hecho, $enlace])
                    <li class="flex items-center gap-4 px-6 py-4">
                        @if ($hecho)
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-600 text-white"><x-icono nombre="check" clase="size-4" /></span>
                        @else
                            <span class="size-7 shrink-0 rounded-full border-2 border-dashed border-stone-300"></span>
                        @endif
                        <span class="flex-1 text-sm {{ $hecho ? 'text-stone-400 line-through' : 'font-medium text-stone-800' }}">{{ $texto }}</span>
                        @if (! $hecho && $enlace)
                            <a href="{{ $enlace }}" class="inline-flex items-center gap-1 text-sm font-semibold text-marca-700 hover:text-marca-800">Ir <x-icono nombre="flecha-derecha" clase="size-4" /></a>
                        @elseif (! $hecho && $texto === 'Configure envíos y cobros')
                            <x-insignia tono="neutro" :punto="false">Pronto</x-insignia>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="relative overflow-hidden rounded-2xl bg-marca-900 p-6 text-white">
            <div class="tejido absolute inset-0" aria-hidden="true"></div>
            <div class="relative">
                <div class="flex items-start justify-between gap-3">
                    <x-icono nombre="mundo" clase="size-8 text-acento-300" />
                    <x-insignia :tono="$tienda->estado->tono()">{{ $tienda->esPublica() ? 'Abierta al público' : $tienda->estado->etiqueta() }}</x-insignia>
                </div>
                <h2 class="mt-4 text-lg font-semibold">Su vitrina pública</h2>
                @if ($tienda->esPublica())
                    <p class="mt-2 text-sm leading-relaxed text-marca-100/80">Sus clientes ya pueden ver su catálogo y armar su carrito en esta dirección.</p>
                @elseif ($tienda->estaSuspendida())
                    <p class="mt-2 text-sm leading-relaxed text-marca-100/80">La plataforma suspendió la tienda: la vitrina muestra un aviso. Comuníquese con soporte.</p>
                @else
                    <p class="mt-2 text-sm leading-relaxed text-marca-100/80">Su tienda está en preparación y nadie más la ve. Cuando tenga al menos un producto publicado, ábrala al público.</p>
                @endif
                <p class="mt-5 truncate rounded-lg bg-white/10 px-4 py-3 font-mono text-sm text-acento-100 ring-1 ring-white/15">{{ route('vitrina.portada', ['tienda' => $tienda->slug]) }}</p>

                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($tienda->esPublica())
                        <x-boton variante="acento" icono="flecha-externa" :href="route('vitrina.portada', ['tienda' => $tienda->slug])" target="_blank" rel="noopener">Ver mi tienda</x-boton>
                        @if ($esDueno)
                            <form method="POST" action="{{ route('panel.tienda.ocultar') }}" data-confirmar="¿Ocultar su vitrina? Los compradores verán que la tienda no existe hasta que la vuelva a publicar.">
                                @csrf
                                <button type="submit" class="boton bg-white/10 text-white ring-1 ring-white/20 hover:bg-white/15">Ocultar</button>
                            </form>
                        @endif
                    @elseif (! $tienda->estaSuspendida() && $esDueno)
                        <form method="POST" action="{{ route('panel.tienda.publicar') }}" data-envio-unico>
                            @csrf
                            <x-boton variante="acento" icono="reanudar" data-texto-enviando="Publicando…">Abrir mi tienda al público</x-boton>
                        </form>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-layouts.panel>
