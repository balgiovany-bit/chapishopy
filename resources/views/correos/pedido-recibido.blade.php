<x-correo :tienda="$tienda" :titulo="'Recibimos su pedido #'.$pedido->numero">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. Gracias por su compra. Estos son los productos de su pedido:</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;">
        @foreach ($pedido->items as $item)
            <tr>
                <td style="padding:6px 0;border-bottom:1px solid #f5f5f4;">{{ $item->cantidad }} × {{ $item->nombre_producto }}@if ($item->descripcion_variante) <span style="color:#78716c;">({{ $item->descripcion_variante }})</span>@endif</td>
                <td align="right" style="padding:6px 0;border-bottom:1px solid #f5f5f4;white-space:nowrap;"><x-dinero :monto="$item->subtotal" /></td>
            </tr>
        @endforeach
        @if (bccomp($pedido->descuento, '0', 2) === 1)
            <tr><td style="padding:6px 0;">Descuento</td><td align="right" style="padding:6px 0;">-<x-dinero :monto="$pedido->descuento" /></td></tr>
        @endif
        <tr><td style="padding:6px 0;">Envío</td><td align="right" style="padding:6px 0;"><x-dinero :monto="$pedido->costo_envio" /></td></tr>
        <tr><td style="padding:8px 0;font-weight:bold;">Total</td><td align="right" style="padding:8px 0;font-weight:bold;"><x-dinero :monto="$pedido->total" /></td></tr>
    </table>
    <p style="margin:16px 0;">En la página de su pedido verá cómo pagar, el seguimiento y, cuando se confirme el pago, su factura.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
    <p style="margin:8px 0 0;font-size:12px;color:#78716c;">El enlace es personal: no lo comparta.</p>
</x-correo>
