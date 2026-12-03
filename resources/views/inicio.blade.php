<x-layouts.publico titulo="Comercio electrónico para Guatemala"
    descripcion="Cree su tienda en línea con catálogo de variantes, inventario exacto, cobros en quetzales y factura electrónica FEL.">

    {{-- Portada --}}
    <section class="relative overflow-hidden pt-28 pb-20 sm:pt-36 sm:pb-28">
        <div class="absolute inset-x-0 top-0 -z-10 h-[640px] bg-gradient-to-b from-marca-50 via-stone-50 to-stone-50" aria-hidden="true"></div>
        <div class="absolute top-24 -right-40 -z-10 size-[520px] rounded-full bg-acento-200/40 blur-3xl" aria-hidden="true"></div>
        <div class="absolute top-64 -left-40 -z-10 size-[420px] rounded-full bg-marca-200/50 blur-3xl" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-7xl items-center gap-16 px-5 sm:px-8 lg:grid-cols-[1.05fr_1fr]">
            <div class="animate-aparecer">
                {{-- El logo completo, en grande: es lo primero que se ve de la marca. --}}
                <img src="{{ asset('img/marca/chapishopy.webp') }}" alt="{{ config('app.name') }}" width="720" height="718"
                    class="-mt-4 mb-6 h-44 w-auto drop-shadow-[0_18px_30px_rgba(23,100,78,0.18)] sm:h-56" fetchpriority="high" decoding="async">
                <p class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-semibold text-marca-800 ring-1 ring-marca-200 shadow-suave">
                    <span class="size-1.5 rounded-full bg-acento-500"></span> Hecho para comercios de Guatemala
                </p>
                <h1 class="mt-6 text-4xl leading-[1.08] font-bold tracking-tight text-stone-950 sm:text-6xl">
                    Venda en línea sin vender lo que <span class="relative whitespace-nowrap text-marca-700">ya no tiene<svg class="absolute -bottom-2 left-0 h-3 w-full text-acento-400" viewBox="0 0 200 12" preserveAspectRatio="none" aria-hidden="true"><path d="M2 9c40-6 120-8 196-3" stroke="currentColor" stroke-width="4" fill="none" stroke-linecap="round"/></svg></span>.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-stone-600">
                    Su tienda con dirección propia, catálogo por tallas y colores, inventario que se descuenta solo, cobros en quetzales y factura electrónica FEL. Todo desde un panel.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <x-boton :href="route('registro.create')" class="px-6 py-3 text-base" icono="flecha-derecha">Crear mi tienda</x-boton>
                    <x-boton variante="secundario" href="#como-funciona" class="px-6 py-3 text-base">Ver cómo funciona</x-boton>
                </div>
                <dl class="mt-10 grid max-w-md grid-cols-3 gap-6 border-t border-stone-200 pt-6">
                    <div><dt class="text-xs text-stone-500">Moneda</dt><dd class="mt-1 text-sm font-semibold text-stone-900">Quetzales</dd></div>
                    <div><dt class="text-xs text-stone-500">Facturación</dt><dd class="mt-1 text-sm font-semibold text-stone-900">FEL / SAT</dd></div>
                    <div><dt class="text-xs text-stone-500">Seguridad</dt><dd class="mt-1 text-sm font-semibold text-stone-900">Doble factor</dd></div>
                </dl>
            </div>

            {{-- Vista previa del panel, hecha con HTML: sin imágenes que cargar. --}}
            <div class="relative" aria-hidden="true" data-revelar>
                <div class="absolute -inset-4 -z-10 rotate-2 rounded-[2rem] bg-marca-900/5"></div>
                <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-stone-200 shadow-elevada">
                    <div class="flex items-center gap-1.5 border-b border-stone-100 bg-stone-50 px-4 py-3">
                        <span class="size-2.5 rounded-full bg-red-300"></span><span class="size-2.5 rounded-full bg-acento-300"></span><span class="size-2.5 rounded-full bg-marca-300"></span>
                        <span class="ml-3 rounded-md bg-white px-3 py-1 font-mono text-[11px] text-stone-400 ring-1 ring-stone-200">{{ parse_url(config('app.url'), PHP_URL_HOST) }}/tienda/cafe-antigua</span>
                    </div>
                    <div class="grid grid-cols-[120px_1fr]">
                        <div class="space-y-1.5 border-r border-stone-100 p-3">
                            @foreach (['Inicio', 'Productos', 'Pedidos', 'Clientes', 'Envíos'] as $i => $item)
                                <div class="rounded-md px-2 py-1.5 text-[11px] font-medium {{ $i === 2 ? 'bg-marca-50 text-marca-800' : 'text-stone-500' }}">{{ $item }}</div>
                            @endforeach
                        </div>
                        <div class="p-4">
                            <div class="grid grid-cols-3 gap-2">
                                @foreach ([['Ventas hoy', 'Q3,480.00'], ['Pedidos', '27'], ['Por enviar', '6']] as [$e, $v])
                                    <div class="rounded-lg bg-stone-50 p-2.5 ring-1 ring-stone-100">
                                        <p class="text-[10px] text-stone-500">{{ $e }}</p>
                                        <p class="mt-1 text-sm font-bold text-stone-900">{{ $v }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 space-y-2">
                                @foreach ([['#1042', 'Café de altura 1 lb · Molido', 'PAGADO', 'exito'], ['#1041', 'Taza artesanal · Azul', 'ENVIADO', 'info'], ['#1040', 'Café de altura 2 lb · Grano', 'PENDIENTE', 'aviso']] as [$n, $p, $estado, $tono])
                                    <div class="flex items-center gap-2 rounded-lg px-2 py-2 ring-1 ring-stone-100">
                                        <span class="font-mono text-[10px] text-stone-400">{{ $n }}</span>
                                        <span class="flex-1 truncate text-[11px] text-stone-700">{{ $p }}</span>
                                        <x-insignia :tono="$tono" class="px-1.5! text-[9px]!">{{ $estado }}</x-insignia>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 flex h-16 items-end gap-1.5 rounded-lg bg-marca-50/60 p-2">
                                @foreach (["h-[30%]", "h-[45%]", "h-[38%]", "h-[60%]", "h-[52%]", "h-[75%]", "h-[68%]", "h-[90%]", "h-[82%]", "h-full"] as $alto)
                                    <span class="flex-1 rounded-sm bg-marca-500/80 {{ $alto }}"></span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute -bottom-6 -left-6 hidden rounded-xl bg-white p-3.5 ring-1 ring-stone-200 shadow-elevada sm:block">
                    <p class="flex items-center gap-2 text-xs font-semibold text-stone-900"><x-icono nombre="documento" clase="size-4 text-marca-600" /> Factura FEL emitida</p>
                    <p class="mt-1 text-[11px] text-stone-500">IVA desglosado · Q372.86</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Funciones --}}
    <section id="funciones" class="scroll-mt-20 bg-white py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="max-w-2xl" data-revelar>
                <p class="text-sm font-semibold tracking-wider text-marca-700 uppercase">Funciones</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-stone-950 sm:text-4xl">Lo que un comercio necesita, sin hojas de cálculo.</h2>
            </div>
            <div class="mt-14 grid gap-px overflow-hidden rounded-2xl bg-stone-200 ring-1 ring-stone-200 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ([
                    ['cubo', 'Variantes de verdad', 'Tallas, colores o presentaciones combinados. Cada combinación tiene su propio stock y su propio código.'],
                    ['grafica', 'Inventario exacto', 'Dos clientes compran la última unidad al mismo tiempo: uno paga, al otro se le avisa. Nunca vende de más.'],
                    ['tarjeta', 'Cobros seguros', 'El comprador paga en la pantalla de la pasarela. Su tienda nunca ve ni guarda números de tarjeta.'],
                    ['documento', 'Factura FEL', 'Factura electrónica con el IVA bien calculado, tanto en régimen general como pequeño contribuyente.'],
                    ['camion', 'Envíos y pedidos', 'Cada pedido conserva el precio con el que se vendió, aunque usted cambie el catálogo después.'],
                    ['escudo', 'Su información, aislada', 'Cada comercio ve solo lo suyo. Doble factor obligatorio para el dueño y bitácora de cada acceso.'],
                ] as [$icono, $titulo, $texto])
                    <article class="bg-white p-8" data-revelar>
                        <span class="grid size-11 place-items-center rounded-xl bg-marca-50 text-marca-700 ring-1 ring-marca-100"><x-icono :nombre="$icono" clase="size-6" /></span>
                        <h3 class="mt-5 text-base font-semibold text-stone-900">{{ $titulo }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $texto }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Cómo funciona --}}
    <section id="como-funciona" class="relative scroll-mt-20 overflow-hidden bg-marca-950 py-24 text-white">
        <div class="tejido absolute inset-0" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-5 sm:px-8">
            <div class="max-w-2xl" data-revelar>
                <p class="text-sm font-semibold tracking-wider text-acento-300 uppercase">Cómo funciona</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight sm:text-4xl">De cero a vender, en una tarde.</h2>
            </div>
            <ol class="mt-14 grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['Cree su tienda', 'Elija el nombre y la dirección. Active la verificación en dos pasos y listo.'],
                    ['Cargue su catálogo', 'Productos con fotos, variantes y precios con IVA incluido.'],
                    ['Comparta su enlace', 'Sus clientes compran desde el teléfono; usted recibe el pedido y la factura sale sola.'],
                ] as $i => [$titulo, $texto])
                    <li class="rounded-2xl bg-white/5 p-7 ring-1 ring-white/10 backdrop-blur-sm" data-revelar>
                        <span class="grid size-10 place-items-center rounded-full bg-acento-400 text-sm font-bold text-stone-950">{{ $i + 1 }}</span>
                        <h3 class="mt-5 text-lg font-semibold">{{ $titulo }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-marca-100/80">{{ $texto }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
        <div class="franja-tejida absolute inset-x-0 bottom-0 h-1.5" aria-hidden="true"></div>
    </section>

    {{-- Tiendas que ya venden --}}
    @if ($tiendas->isNotEmpty())
        <section id="tiendas" class="scroll-mt-20 bg-white py-20">
            <div class="mx-auto max-w-7xl px-5 sm:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold tracking-wider text-marca-700 uppercase">Tiendas</p>
                        <h2 class="mt-3 text-3xl font-bold tracking-tight text-stone-950">Ya venden con {{ config('app.name') }}</h2>
                    </div>
                    <a href="{{ route('directorio') }}" class="text-sm font-semibold text-marca-700 hover:underline">Ver todas las tiendas →</a>
                </div>
                <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($tiendas as $tienda)
                        <li>
                            <a href="{{ route('vitrina.portada', ['tienda' => $tienda['slug']]) }}" class="group flex h-full gap-4 rounded-2xl bg-stone-50 p-5 ring-1 ring-stone-200 transition hover:ring-stone-300">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-marca-50 text-lg font-bold text-marca-700" aria-hidden="true">{{ mb_strtoupper(mb_substr($tienda['nombre'], 0, 1)) }}</span>
                                <span class="min-w-0">
                                    <span class="block font-semibold text-stone-900 group-hover:text-marca-700">{{ $tienda['nombre'] }}</span>
                                    <span class="mt-1 line-clamp-2 block text-sm text-stone-600">{{ $tienda['descripcion'] ?? App\Enums\RubroTienda::tryFrom((string) $tienda['rubro'])?->etiqueta() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Planes --}}
    <section id="planes" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-7xl px-5 sm:px-8">
            <div class="mx-auto max-w-2xl text-center" data-revelar>
                <p class="text-sm font-semibold tracking-wider text-marca-700 uppercase">Planes</p>
                <h2 class="mt-3 text-3xl font-bold tracking-tight text-stone-950 sm:text-4xl">Precios claros, en quetzales.</h2>
                <p class="mt-4 text-stone-600">IVA incluido. Cambie de plan cuando su negocio crezca.</p>
            </div>

            @if ($planes->isNotEmpty())
                <div class="mx-auto mt-14 grid max-w-5xl gap-6 {{ [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2'][$planes->count()] ?? 'lg:grid-cols-3' }}">
                    @foreach ($planes as $plan)
                        @php($destacado = $loop->count > 1 && $loop->index === intdiv($loop->count, 2))
                        <article class="relative flex flex-col rounded-2xl p-8 {{ $destacado ? 'bg-stone-950 text-white ring-2 ring-marca-500 shadow-elevada' : 'bg-white ring-1 ring-stone-200 shadow-suave' }}" data-revelar>
                            @if ($destacado)
                                <span class="absolute -top-3 left-8 rounded-full bg-acento-400 px-3 py-1 text-xs font-bold text-stone-950">El más elegido</span>
                            @endif
                            <h3 class="text-lg font-semibold">{{ $plan->nombre }}</h3>
                            @if ($plan->descripcion)
                                <p class="mt-2 text-sm {{ $destacado ? 'text-stone-400' : 'text-stone-500' }}">{{ $plan->descripcion }}</p>
                            @endif
                            <p class="mt-6 text-4xl font-bold tracking-tight"><x-dinero :monto="$plan->precio_mensual" /><span class="text-sm font-medium {{ $destacado ? 'text-stone-400' : 'text-stone-500' }}">/mes</span></p>
                            <ul class="mt-8 space-y-3 text-sm">
                                <li class="flex gap-3"><x-icono nombre="check" clase="size-5 shrink-0 {{ $destacado ? 'text-acento-300' : 'text-marca-600' }}" />{{ $plan->limite_productos === null ? 'Productos sin límite' : number_format($plan->limite_productos).' productos' }}</li>
                                <li class="flex gap-3"><x-icono nombre="check" clase="size-5 shrink-0 {{ $destacado ? 'text-acento-300' : 'text-marca-600' }}" />{{ $plan->limite_empleados === null ? 'Empleados sin límite' : $plan->limite_empleados.' '.($plan->limite_empleados === 1 ? 'empleado' : 'empleados').' además del dueño' }}</li>
                                <li class="flex gap-3"><x-icono nombre="check" clase="size-5 shrink-0 {{ $destacado ? 'text-acento-300' : 'text-marca-600' }}" />Factura electrónica FEL</li>
                                <li class="flex gap-3"><x-icono nombre="check" clase="size-5 shrink-0 {{ $destacado ? 'text-acento-300' : 'text-marca-600' }}" />{{ $plan->limite_variantes_producto === null ? 'Variantes sin límite' : 'Hasta '.$plan->limite_variantes_producto.' variantes por producto' }}</li>
                                @unless ($plan->esGratuito())
                                    <li class="flex gap-3"><x-icono nombre="check" clase="size-5 shrink-0 {{ $destacado ? 'text-acento-300' : 'text-marca-600' }}" />{{ config('plataforma.dias_prueba') }} días de prueba</li>
                                @endunless
                                <li class="flex gap-3 {{ $destacado ? 'text-stone-400' : 'text-stone-500' }}"><x-icono nombre="info" clase="size-5 shrink-0" />Comisión de {{ $plan->comision_porcentaje }} % por venta</li>
                            </ul>
                            <div class="mt-auto pt-8">
                                <x-boton :variante="$destacado ? 'acento' : 'secundario'" :href="route('registro.create')" class="w-full">Empezar</x-boton>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Llamado final --}}
    <section class="px-5 pb-24 sm:px-8">
        <div class="relative mx-auto max-w-5xl overflow-hidden rounded-3xl bg-marca-700 px-8 py-14 text-center text-white shadow-elevada sm:px-16" data-revelar>
            <div class="tejido absolute inset-0" aria-hidden="true"></div>
            <div class="relative">
                <h2 class="text-3xl font-bold tracking-tight sm:text-4xl">Su próxima venta puede ser en línea.</h2>
                <p class="mx-auto mt-4 max-w-xl text-marca-100">Cree su tienda hoy. Sin instalar nada, sin tarjeta para empezar.</p>
                <x-boton variante="acento" :href="route('registro.create')" class="mt-8 px-7 py-3 text-base" icono="flecha-derecha">Crear mi tienda</x-boton>
            </div>
        </div>
    </section>
</x-layouts.publico>
