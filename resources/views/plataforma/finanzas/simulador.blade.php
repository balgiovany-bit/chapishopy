@use('App\Servicios\Dinero')
@php
    $estilos = [
        'conviene' => ['bg-emerald-50 ring-emerald-200 text-emerald-900', 'check-circulo', 'text-emerald-700'],
        'condicionado' => ['bg-amber-50 ring-amber-200 text-amber-900', 'alerta', 'text-amber-700'],
        'no_conviene' => ['bg-red-50 ring-red-200 text-red-900', 'cerrar', 'text-red-700'],
    ];
    $alcance = old('alcance', $datos['alcance'] ?? 'nuevas');
@endphp
<x-layouts.plataforma titulo="Diagnóstico de ofertas">
    <x-encabezado-pagina antetitulo="Finanzas" titulo="Diagnóstico de ofertas"
        descripcion="Antes de bajar un precio o lanzar una promoción: cuánto se deja de cobrar, cuántas tiendas nuevas harían falta y si de verdad conviene. No se guarda nada ni cambia ningún precio." />

    @include('plataforma.finanzas._navegacion')

    <div class="mt-8 grid gap-6 lg:grid-cols-[22rem_1fr] lg:items-start">
        <form method="GET" action="{{ route('plataforma.finanzas.simulador') }}" class="tarjeta space-y-5 p-6">
            <h2 class="text-sm font-semibold text-stone-900">La oferta</h2>
            <div>
                <label for="campo-plan_id" class="etiqueta">Plan</label>
                <select id="campo-plan_id" name="plan_id" required class="entrada {{ $errors->has('plan_id') ? 'entrada-error' : '' }}">
                    <option value="">Elija un plan</option>
                    @foreach ($planes as $plan)
                        <option value="{{ $plan->id }}" @selected((int) old('plan_id', $datos['plan_id'] ?? 0) === $plan->id)>{{ $plan->nombre }} — {{ Dinero::formatear((string) $plan->precio_mensual) }} al mes</option>
                    @endforeach
                </select>
                @error('plan_id')<p class="error-campo">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-campo nombre="descuento" etiqueta="Descuento %" inputmode="decimal" placeholder="30" :valor="$datos['descuento'] ?? null" />
                <x-campo nombre="precio" etiqueta="o precio nuevo" inputmode="decimal" placeholder="Q" :valor="$datos['precio'] ?? null" />
            </div>
            <p class="ayuda -mt-3">Llene solo uno de los dos.</p>
            <x-campo nombre="meses" etiqueta="Meses que dura" tipo="number" min="1" max="24" requerido :valor="$datos['meses'] ?? 3" />
            <fieldset>
                <legend class="etiqueta">A quién aplica</legend>
                <div class="mt-1 space-y-2 text-sm">
                    <label class="flex items-start gap-2.5">
                        <input type="radio" name="alcance" value="nuevas" class="mt-1" @checked($alcance === 'nuevas')>
                        <span><span class="font-medium text-stone-900">Solo tiendas nuevas</span><span class="block text-xs text-stone-500">Las que ya pagan siguen con su precio.</span></span>
                    </label>
                    <label class="flex items-start gap-2.5">
                        <input type="radio" name="alcance" value="todas" class="mt-1" @checked($alcance === 'todas')>
                        <span><span class="font-medium text-stone-900">También las que ya pagan</span><span class="block text-xs text-stone-500">Una rebaja general del plan.</span></span>
                    </label>
                </div>
                @error('alcance')<p class="error-campo">{{ $message }}</p>@enderror
            </fieldset>
            <x-boton class="w-full" icono="grafica">Hacer el diagnóstico</x-boton>
        </form>

        <section>
            @if ($error)
                <x-alerta tipo="error">{{ $error }}</x-alerta>
            @elseif ($resultado)
                @php [$clases, $icono, $tonoTexto] = $estilos[$resultado['veredicto']]; @endphp
                <div class="rounded-2xl p-6 ring-1 {{ $clases }}" role="status">
                    <div class="flex items-start gap-3">
                        <x-icono :nombre="$icono" clase="mt-0.5 size-6 shrink-0 {{ $tonoTexto }}" />
                        <div>
                            <p class="text-xs font-semibold tracking-wider uppercase {{ $tonoTexto }}">Diagnóstico</p>
                            <p class="mt-1 text-xl font-bold">{{ $resultado['titulo'] }}</p>
                            <p class="mt-1.5 text-sm">{{ $resultado['explicacion'] }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    <x-estadistica etiqueta="Precio con la oferta" :valor="Dinero::formatear($resultado['precio_nuevo'])" icono="etiqueta"
                        :detalle="'Antes '.Dinero::formatear($resultado['precio_actual']).' · '.rtrim(rtrim($resultado['descuento'], '0'), '.').' % menos · '.$resultado['meses'].' '.($resultado['meses'] === 1 ? 'mes' : 'meses')" />
                    <x-estadistica etiqueta="Se deja de cobrar al mes" :valor="Dinero::formatear($resultado['perdida_mensual'])" icono="menos" tono="neutro"
                        :detalle="$resultado['alcance'] === 'todas' ? 'De '.$resultado['tiendas_plan'].' '.($resultado['tiendas_plan'] === 1 ? 'tienda que paga' : 'tiendas que pagan').' este plan · '.Dinero::formatear($resultado['perdida_total']).' en total' : 'Solo aplica a tiendas nuevas'" />
                    <x-estadistica etiqueta="Margen mensual con la oferta" :valor="Dinero::formatear($resultado['margen_con_oferta'])" icono="grafica"
                        :tono="bccomp($resultado['margen_con_oferta'], '0', 2) < 0 ? 'peligro' : 'acento'"
                        :detalle="'Hoy: '.Dinero::formatear($resultado['margen_actual'])" />
                </div>

                <section class="tarjeta mt-4 p-6">
                    <h2 class="text-base font-semibold text-stone-900">Las cuentas</h2>
                    <dl class="mt-4 divide-y divide-stone-100 text-sm">
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-stone-600">Entra hoy al mes (suscripciones de pago)</dt><dd class="font-semibold"><x-dinero :monto="$resultado['ingreso_actual']" /></dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-stone-600">Gastos que se repiten cada mes</dt><dd class="font-semibold"><x-dinero :monto="$resultado['gastos_mensuales']" /></dd></div>
                        <div class="flex justify-between gap-4 py-2.5"><dt class="text-stone-600">Se deja de cobrar al mes por la oferta</dt><dd class="font-semibold"><x-dinero :monto="$resultado['perdida_mensual']" /></dd></div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-stone-600">Tiendas nuevas para recuperar lo que se deja de cobrar</dt>
                            <dd class="font-semibold tabular-nums">{{ $resultado['tiendas_para_recuperar'] ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-stone-600">Tiendas nuevas para que lo que entra cubra los gastos</dt>
                            <dd class="font-semibold tabular-nums">{{ $resultado['tiendas_para_equilibrio'] ?: 'Ya se cubren' }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-2.5">
                            <dt class="text-stone-600">Lo que cada tienda nueva paga de menos durante la oferta</dt>
                            <dd class="font-semibold"><x-dinero :monto="$resultado['rebaja_por_tienda_nueva']" /></dd>
                        </div>
                    </dl>
                    <details class="mt-4 text-xs text-stone-600">
                        <summary class="cursor-pointer font-semibold text-marca-700">Cómo se decide</summary>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            <li><strong>Conviene</strong> si, aun con la oferta, lo que entra cubre los gastos del mes.</li>
                            <li><strong>Conviene solo si llegan N tiendas</strong> si el margen queda negativo: N es cuántas tiendas nuevas, al precio de la oferta, lo vuelven a cero.</li>
                            <li><strong>No conviene</strong> si para recuperar lo que se deja de cobrar harían falta más del doble de tiendas nuevas de las que hoy pagan ese plan, o si el precio queda en cero para todas.</li>
                            <li>Cuenta las suscripciones de pago activas de hoy, sin pruebas ni tiendas de demostración. Las comisiones por venta no entran.</li>
                        </ul>
                    </details>
                </section>
            @else
                <x-estado-vacio icono="etiqueta" titulo="Elija un plan y la oferta"
                    descripcion="El diagnóstico usa las suscripciones activas y los gastos registrados de hoy." />
            @endif
        </section>
    </div>
</x-layouts.plataforma>
