@props(['pedido'])
@php
    // Camino normal del paquete. Cancelado, revisión y devuelto se muestran aparte.
    $etapas = [
        App\Enums\EstadoPedido::Pendiente->value => 'Recibido',
        App\Enums\EstadoPedido::Pagado->value => 'Pagado',
        App\Enums\EstadoPedido::EnPreparacion->value => 'En preparación',
        App\Enums\EstadoPedido::EnRuta->value => 'En camino',
        App\Enums\EstadoPedido::Entregado->value => 'Entregado',
    ];
    $orden = array_keys($etapas);
    $actual = array_search($pedido->estado->value, $orden, true);
    $rastreo = App\Servicios\Pedidos\EnlaceRastreo::para($pedido->courier, $pedido->guia_envio);
@endphp
<div {{ $attributes }}>
    @if ($actual === false)
        <p class="rounded-lg bg-stone-50 px-4 py-3 text-sm font-medium text-stone-700 ring-1 ring-stone-200">Estado: {{ $pedido->estado->etiqueta() }}</p>
    @else
        <ol class="grid grid-cols-5 gap-1" data-etapa-actual="{{ $pedido->estado->value }}" aria-label="Etapas del pedido">
            @foreach ($etapas as $valor => $etiqueta)
                @php($indice = array_search($valor, $orden, true))
                <li class="text-center">
                    <span class="block h-1.5 rounded-full {{ $indice <= $actual ? 'bg-tienda' : 'bg-stone-200' }}" aria-hidden="true"></span>
                    <span class="mt-2 block text-[11px] leading-tight sm:text-xs {{ $indice === $actual ? 'font-semibold text-stone-900' : ($indice < $actual ? 'text-stone-600' : 'text-stone-400') }}"
                        @if ($indice === $actual) aria-current="step" @endif>{{ $etiqueta }}</span>
                </li>
            @endforeach
        </ol>
    @endif

    @if ($pedido->guia_envio)
        <p class="mt-4 rounded-lg bg-stone-50 px-4 py-3 text-sm text-stone-700 ring-1 ring-stone-200">
            Envío con <strong>{{ $pedido->courier }}</strong> · guía <span class="font-mono">{{ $pedido->guia_envio }}</span>
            @if ($rastreo)
                · <a href="{{ $rastreo }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-tienda-tinta underline-offset-2 hover:underline">Rastrear el paquete</a>
            @else
                <span class="block text-xs text-stone-500">Consulte la guía en la página o el teléfono de {{ $pedido->courier }}.</span>
            @endif
        </p>
    @endif
</div>
