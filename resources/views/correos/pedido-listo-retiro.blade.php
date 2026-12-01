<x-correo :tienda="$tienda" :titulo="'Su pedido #'.$pedido->numero.' está listo para recoger'">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. Su pedido ya lo espera en la tienda.</p>
    @if ($pedido->puntoRetiro)
        <p style="margin:0 0 16px;background:#f5f5f4;border-radius:8px;padding:12px 14px;">
            <strong>{{ $pedido->puntoRetiro->nombre }}</strong><br>
            {{ $pedido->puntoRetiro->direccion }}
            @if ($pedido->puntoRetiro->horario)<br>Horario: {{ $pedido->puntoRetiro->horario }}@endif
        </p>
    @endif
    <p style="margin:0 0 16px;">Al llegar, muestre este código de retiro:</p>
    <p style="margin:0 0 16px;font-size:28px;font-weight:bold;letter-spacing:6px;">{{ $pedido->codigoRetiro() }}</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
</x-correo>
