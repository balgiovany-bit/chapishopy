<x-layouts.panel :titulo="$cliente->nombre">
    <a href="{{ route('panel.clientes.index') }}" data-volver class="inline-flex items-center gap-1 text-sm font-medium text-stone-500 hover:text-stone-800">
        <x-icono nombre="chevron-izquierda" clase="size-4" /> Clientes
    </a>
    <x-encabezado-pagina class="mt-3" :titulo="$cliente->nombre" />

    <div class="mt-8 grid gap-6 lg:grid-cols-[1fr_20rem] lg:items-start">
        <section class="tarjeta overflow-hidden">
            <h2 class="border-b border-stone-100 px-6 py-4 text-base font-semibold text-stone-900">Pedidos</h2>
            @if ($cliente->pedidos->isEmpty())
                <p class="px-6 py-5 text-sm text-stone-500">Sin pedidos.</p>
            @else
                <table class="tabla">
                    <thead class="bg-stone-50/80">
                        <tr><th scope="col">Pedido</th><th scope="col">Entrega</th><th scope="col">Estado</th><th scope="col" class="text-right">Total</th></tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($cliente->pedidos as $pedido)
                            <tr>
                                <td>
                                    <a href="{{ route('panel.pedidos.show', $pedido) }}" class="font-semibold text-stone-900 hover:text-marca-700">#{{ $pedido->numero }}</a>
                                    <p class="text-xs text-stone-500"><x-fecha :valor="$pedido->created_at" formato="j M Y, H:i" /></p>
                                </td>
                                <td class="whitespace-nowrap">{{ $pedido->metodo_entrega->etiqueta() }}</td>
                                <td><x-insignia :tono="$pedido->estado->tono()">{{ $pedido->estado->etiqueta() }}</x-insignia></td>
                                <td class="text-right"><x-dinero :monto="$pedido->total" class="font-medium text-stone-900" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <div class="space-y-6">
            <section class="tarjeta p-6 text-sm">
                <h2 class="text-base font-semibold text-stone-900">Contacto</h2>
                <p class="mt-3"><a href="mailto:{{ $cliente->email }}" class="text-stone-700 hover:underline">{{ $cliente->email }}</a></p>
                @if ($cliente->telefono)<p class="text-stone-700"><a href="tel:{{ $cliente->telefono }}" class="hover:underline">{{ $cliente->telefono }}</a></p>@endif
                @if ($cliente->nit)<p class="mt-2 text-stone-600">NIT {{ $cliente->nit }}</p>@endif
                <p class="mt-3 text-xs text-stone-500">
                    Cliente desde <x-fecha :valor="$cliente->created_at" formato="j \d\e F \d\e Y" />.
                    {{ $cliente->acepta_marketing ? ($cliente->email_verified_at ? 'Acepta recibir promociones por correo.' : 'Aceptó recibir promociones, pero aún no confirma su correo.') : 'No ha aceptado recibir promociones.' }}
                </p>
            </section>

            <section class="tarjeta p-6 text-sm">
                <h2 class="text-base font-semibold text-stone-900">Resumen</h2>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between"><dt class="text-stone-600">Pedidos pagados</dt><dd class="tabular-nums">{{ $cliente->pedidos_pagados }} de {{ $cliente->pedidos_count }}</dd></div>
                    <div class="flex justify-between"><dt class="text-stone-600">Comprado</dt><dd><x-dinero :monto="$cliente->total_comprado ?? '0.00'" class="font-semibold" /></dd></div>
                </dl>
            </section>

            @if ($cliente->direcciones->isNotEmpty())
                <section class="tarjeta p-6 text-sm">
                    <h2 class="text-base font-semibold text-stone-900">Direcciones</h2>
                    <ul class="mt-3 space-y-2 text-stone-600">
                        @foreach ($cliente->direcciones as $direccion)
                            <li>{{ $direccion->direccion }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
</x-layouts.panel>
