<x-layouts.base titulo="Pago seguro" modulo="inicio" class="bg-slate-100">
    <main id="contenido" class="grid min-h-screen place-items-center px-5 py-10">
        <div class="w-full max-w-md">
            <p class="mb-4 flex items-center justify-center gap-2 text-xs font-semibold tracking-wider text-slate-500 uppercase">
                <x-icono nombre="candado" clase="size-4" /> Pasarela de pagos · entorno de pruebas
            </p>
            <div class="overflow-hidden rounded-2xl bg-white shadow-elevada ring-1 ring-slate-200">
                <div class="bg-slate-900 px-6 py-5 text-white">
                    <p class="text-sm text-slate-300">Pago a</p>
                    <p class="text-lg font-semibold">{{ $tienda?->nombre ?? 'Comercio' }}</p>
                    <p class="mt-3 text-3xl font-bold tabular-nums"><x-dinero :monto="$transaccion['monto']" /> <span class="text-sm font-medium text-slate-400">{{ $transaccion['moneda'] }}</span></p>
                </div>

                <div class="space-y-5 p-6">
                    <x-alerta tipo="info">
                        Esta es la pasarela <strong>simulada</strong> de {{ config('app.name') }}. Aquí una pasarela real pediría la tarjeta en su propio sitio.
                        Nunca escriba datos de una tarjeta en esta página.
                    </x-alerta>

                    @if ($transaccion['estado'] !== 'pendiente')
                        <p class="text-center text-sm text-slate-600">Esta transacción ya fue {{ $transaccion['estado'] }}.</p>
                        <a href="{{ $transaccion['retorno'] }}" class="boton boton-secundario w-full">Volver a la tienda</a>
                    @else
                        <form method="POST" action="{{ route('pasarela-simulada.resolver', ['referencia' => $referencia]) }}" class="grid gap-3" data-envio-unico>
                            @csrf
                            <button type="submit" name="decision" value="aprobar" class="boton boton-primario w-full py-3 text-base">
                                <x-icono nombre="check-circulo" clase="size-5" /> Aprobar pago
                            </button>
                            <button type="submit" name="decision" value="rechazar" class="boton boton-secundario w-full">Rechazar pago</button>
                        </form>
                    @endif

                    <p class="text-center font-mono text-[11px] text-slate-400">Referencia {{ $referencia }}</p>
                </div>
            </div>
        </div>
    </main>
</x-layouts.base>
