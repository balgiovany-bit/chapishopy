<x-correo :tienda="$tienda" :titulo="'Su pedido #'.$pedido->numero.' va en camino'">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. Su pedido ya salió.</p>
    @if ($pedido->courier || $pedido->guia_envio)
        <p style="margin:0 0 16px;background:#f5f5f4;border-radius:8px;padding:12px 14px;">
            @if ($pedido->courier)Courier: <strong>{{ $pedido->courier }}</strong><br>@endif
            @if ($pedido->guia_envio)Número de guía: <strong>{{ $pedido->guia_envio }}</strong>@endif
        </p>
    @endif
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver el seguimiento</a></p>
</x-correo>
