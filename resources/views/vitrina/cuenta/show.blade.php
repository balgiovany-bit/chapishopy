<x-layouts.vitrina titulo="Mi cuenta">
    <div class="mx-auto max-w-3xl px-5 sm:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-stone-500">Mi cuenta</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-stone-900">{{ $cliente->nombre }}</h1>
            </div>
            <form method="POST" action="{{ route('vitrina.cuenta.salir') }}">
                @csrf
                <button type="submit" class="boton boton-tienda-secundario">Cerrar sesión</button>
            </form>
        </div>

        <section class="mt-8 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-mis-pedidos">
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
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="mt-6 rounded-caja bg-white p-6 ring-1 ring-stone-200" aria-labelledby="titulo-avisos">
            <h2 id="titulo-avisos" class="text-base font-semibold text-stone-900">Avisos</h2>
            <form method="POST" action="{{ route('vitrina.cuenta.avisos') }}" class="mt-3 flex flex-wrap items-center gap-3 text-sm">
                @csrf
                @method('PUT')
                <input type="hidden" name="acepta_marketing" value="{{ $cliente->acepta_marketing ? '0' : '1' }}">
                <span class="text-stone-600">{{ $cliente->acepta_marketing ? 'Recibe avisos de la tienda, como recordatorios de su carrito.' : 'No recibe avisos de la tienda.' }}</span>
                <button type="submit" class="boton boton-tienda-secundario">{{ $cliente->acepta_marketing ? 'Dejar de recibirlos' : 'Recibir avisos' }}</button>
            </form>
            <p class="mt-3 text-xs text-stone-500">Los correos de sus pedidos y facturas le llegan siempre.</p>
        </section>
    </div>
</x-layouts.vitrina>
