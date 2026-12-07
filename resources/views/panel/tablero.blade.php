@php
    $usuario = auth()->user();
    $esDueno = $usuario->esDueno();
    $puedeCatalogo = $usuario->gestionaCatalogo();
@endphp
<x-layouts.panel titulo="Inicio">
    <x-encabezado-pagina :antetitulo="$tienda->nombre" titulo="Hola, {{ explode(' ', $usuario->nombre)[0] }}"
        descripcion="El resumen de su tienda: ventas, lo que espera su atención y los pasos que faltan." />

    @if ($invitarAsistente)
        @php
            $empezar = $pasoAsistente === 'tienda';
        @endphp
        <section class="relative mt-8 overflow-hidden rounded-2xl bg-marca-900 p-6 text-white sm:p-8"
            data-guia="1" data-guia-titulo="Empiece por aquí" data-guia-texto="El asistente le lleva paso a paso: datos de la tienda, categorías, productos, envíos, pagos y apariencia. Puede dejarlo a medias y seguir otro día donde se quedó.">
            <div class="tejido absolute inset-0" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="max-w-xl">
                    <p class="text-sm font-semibold text-acento-300">{{ $empezar ? 'Su tienda, paso a paso' : 'Siga donde se quedó' }}</p>
                    <h2 class="mt-1 text-xl font-bold sm:text-2xl">{{ $empezar ? 'Le acompañamos a dejar su tienda lista para vender' : 'Su tienda va avanzando' }}</h2>
                    <p class="mt-2 text-sm text-marca-100/85">Una tarea por pantalla, en orden: sus datos, sus categorías, sus productos, cómo entrega y cobra, y su estilo. Cada paso que termina desbloquea una parte del panel.</p>
                </div>
                <div class="flex shrink-0 flex-col gap-2 sm:items-end">
                    <x-boton variante="acento" icono="flecha-derecha" :href="$empezar ? route('panel.asistente.mostrar') : route('panel.asistente.mostrar', $pasoAsistente)">{{ $empezar ? 'Empezar el recorrido' : 'Continuar el recorrido' }}</x-boton>
                </div>
            </div>
        </section>
    @endif

    {{-- Pasos del recorrido que señalan partes del layout: el menú y la campanita. --}}
    <span hidden data-guia="2" data-guia-titulo="El menú" data-guia-objetivo="[data-menu-abrir], [data-menu] nav"
        data-guia-texto="Desde aquí llega a pedidos, productos, clientes y configuración. Lo que lleva candado se habilita al avanzar en los pasos de su tienda."></span>
    <span hidden data-guia="7" data-guia-titulo="Sus avisos" data-guia-objetivo="[data-campanita]"
        data-guia-texto="La campanita avisa de pedidos nuevos, comprobantes por revisar y productos por agotarse. El número baja a medida que abre cada aviso."></span>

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

        <section class="tarjeta p-5 text-sm" data-guia="3" data-guia-titulo="Lo pendiente"
            data-guia-texto="Aquí aparece lo que espera una acción suya, como pedidos por confirmar o comprobantes por validar. Cada línea lleva directo a lo que hay que hacer.">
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

        <section class="tarjeta p-5 text-sm" data-guia="4" data-guia-titulo="Poco stock"
            data-guia-texto="Productos a punto de agotarse. Con la existencia en cero el comprador ya no puede pedirlos: entre al producto y súbala en su variante.">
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
        @php
            $hechos = collect($pasos)->where('hecho', true)->count();
            $total = count($pasos);
            $puedeIr = fn (array $paso) => match ($paso['permiso']) {
                'dueno' => $esDueno,
                'catalogo' => $puedeCatalogo,
                default => false,
            };
        @endphp
        <section class="tarjeta overflow-hidden" data-guia="5" data-guia-titulo="Los pasos que faltan"
            data-guia-texto="Complete «Ponga su tienda en marcha» en orden: cada paso habilita el siguiente. Hasta terminar lo esencial, la tienda no se puede abrir al público.">
            <div class="border-b border-stone-100 px-6 py-5">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="text-base font-semibold text-stone-900">Ponga su tienda en marcha</h2>
                    <span class="text-sm font-semibold text-marca-700 tabular-nums">{{ $hechos }} de {{ $total }}</span>
                </div>
                <p class="mt-1 text-sm text-stone-500">Un paso a la vez: el siguiente se habilita cuando termina el anterior.</p>
                <progress max="{{ $total }}" value="{{ $hechos }}" aria-label="Pasos completados"
                    class="mt-3 block h-2 w-full appearance-none overflow-hidden rounded-full bg-stone-100 [&::-moz-progress-bar]:bg-marca-600 [&::-webkit-progress-bar]:bg-stone-100 [&::-webkit-progress-value]:rounded-full [&::-webkit-progress-value]:bg-marca-600"></progress>
            </div>
            <ol class="divide-y divide-stone-100">
                @foreach ($pasos as $numero => $paso)
                    @php
                        // El dueño hace cada paso dentro del recorrido: guarda, ve el aviso y sigue al siguiente.
                        $enlace = match (true) {
                            $paso['estado'] !== 'pendiente' || ! $puedeIr($paso) => null,
                            // Con la franja «Continuar el recorrido» arriba, un «Hacerlo» aquí sería un segundo botón al mismo lugar.
                            $invitarAsistente && $esDueno && $paso['asistente'] !== null => null,
                            $esDueno && $paso['asistente'] !== null => route('panel.asistente.mostrar', $paso['asistente']),
                            $paso['ruta'] !== null => route($paso['ruta']),
                            default => null,
                        };
                    @endphp
                    <li data-paso="{{ $paso['clave'] }}" data-estado="{{ $paso['estado'] }}" @class([
                        'flex items-center gap-4 px-6 py-4',
                        'bg-marca-50/60' => $paso['estado'] === 'pendiente',
                    ])>
                        @if ($paso['estado'] === 'hecho')
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-marca-600 text-white"><x-icono nombre="check" clase="size-4" /></span>
                        @elseif ($paso['estado'] === 'bloqueado')
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-stone-100 text-xs font-semibold text-stone-400" title="Se habilita al terminar los pasos anteriores">{{ $numero + 1 }}</span>
                        @else
                            <span class="grid size-7 shrink-0 place-items-center rounded-full border-2 border-marca-600 text-xs font-bold text-marca-700">{{ $numero + 1 }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p @class([
                                'text-sm',
                                'text-stone-400 line-through' => $paso['estado'] === 'hecho',
                                'text-stone-400' => $paso['estado'] === 'bloqueado',
                                'font-semibold text-stone-900' => $paso['estado'] === 'pendiente',
                            ])>
                                {{ $paso['texto'] }}
                                @unless ($paso['esencial'])
                                    <span class="ml-1 text-xs font-normal text-stone-400">(recomendado)</span>
                                @endunless
                            </p>
                            @if ($paso['estado'] === 'pendiente')
                                <p class="mt-0.5 text-xs text-stone-500">{{ $paso['ayuda'] }}</p>
                            @elseif ($paso['estado'] === 'bloqueado')
                                <p class="mt-0.5 text-xs text-stone-400">Se habilita al terminar los pasos anteriores.</p>
                            @endif
                        </div>
                        @if ($enlace)
                            <a href="{{ $enlace }}" class="boton boton-primario shrink-0 px-3 py-1.5 text-sm">Hacerlo <x-icono nombre="flecha-derecha" clase="size-4" /></a>
                        @elseif ($paso['estado'] === 'pendiente' && $invitarAsistente && $esDueno)
                            <span class="shrink-0 rounded-full bg-marca-100 px-2.5 py-1 text-xs font-semibold text-marca-800">Es el que sigue</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="relative overflow-hidden rounded-2xl bg-marca-900 p-6 text-white" data-guia="6" data-guia-titulo="Su vitrina"
            data-guia-texto="Esta es la dirección de su vitrina pública, la que comparte con sus compradores. Ábrala con «Ver mi tienda» para revisarla como la ve un cliente.">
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
                    <p class="mt-2 text-sm leading-relaxed text-marca-100/80">Su tienda está en preparación y nadie más la ve. Cuando lo esencial esté listo, ábrala al público.</p>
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
                    @elseif (! $tienda->estaSuspendida() && $esDueno && $listaParaAbrir)
                        <form method="POST" action="{{ route('panel.tienda.publicar') }}" data-envio-unico>
                            @csrf
                            <x-boton variante="acento" icono="reanudar" data-texto-enviando="Publicando…">Abrir mi tienda al público</x-boton>
                        </form>
                    @elseif (! $tienda->estaSuspendida())
                        <p class="rounded-lg bg-white/10 px-4 py-3 text-sm text-marca-100 ring-1 ring-white/15">Termine los pasos de «Ponga su tienda en marcha» y aquí aparecerá el botón para abrirla.</p>
                    @endif
                </div>
            </div>
        </section>
    </div>
</x-layouts.panel>
