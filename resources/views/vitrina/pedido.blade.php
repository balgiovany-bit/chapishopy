@php($estilo = $tema->plantilla->value)
<x-layouts.vitrina :titulo="'Pedido #'.$pedido->numero">
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-stone-500">Realizado el <x-fecha :valor="$pedido->created_at" formato="j \d\e F, H:i" /></p>
                <h1 class="mt-1 {{ $estilo === 'minimalista' ? 'font-serif text-3xl' : 'text-2xl font-bold tracking-tight sm:text-3xl' }} text-stone-900">Pedido #{{ $pedido->numero }}</h1>
            </div>
            <x-insignia :tono="$pedido->estado->tono()" class="text-sm">{{ $pedido->estado->etiqueta() }}</x-insignia>
        </div>

        {{-- Seguimiento --}}
        <section class="mt-8 rounded-2xl bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-seguimiento">
            <h2 id="titulo-seguimiento" class="text-base font-semibold text-stone-900">Seguimiento</h2>
            <ol class="mt-5 space-y-4">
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
            @if ($pedido->guia_envio)
                <p class="mt-5 rounded-lg bg-stone-50 px-4 py-3 text-sm text-stone-700 ring-1 ring-stone-200">
                    Envío con <strong>{{ $pedido->courier }}</strong> · guía <span class="font-mono">{{ $pedido->guia_envio }}</span>
                </p>
            @endif
        </section>

        {{-- Productos y montos --}}
        <section class="mt-6 rounded-2xl bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-productos">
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
            <div class="rounded-2xl bg-white p-6 ring-1 ring-stone-200">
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
            <div class="rounded-2xl bg-white p-6 ring-1 ring-stone-200">
                <h2 class="text-base font-semibold text-stone-900">Factura</h2>
                <p class="mt-3 text-sm text-stone-600">{{ $pedido->nombre_facturacion }}<br>NIT: {{ $pedido->nit_facturacion }}</p>
                <p class="mt-2 text-xs text-stone-500">La factura electrónica se emite cuando se confirma el pago.</p>
            </div>
        </section>

        <p class="mt-8 text-center text-sm text-stone-500">Guarde la dirección de esta página para volver a consultar su pedido.</p>
    </div>
</x-layouts.vitrina>
