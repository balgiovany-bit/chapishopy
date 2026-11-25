<x-correo :tienda="$tienda" :titulo="'El pedido #'.$pedido->numero.' necesita su revisión'">
    <p style="margin:0 0 16px;">
        Llegó el pago de <strong><x-dinero :monto="$pedido->total" /></strong> de un pedido que ya se había cancelado por vencido, y su stock ya volvió al inventario.
        El pedido quedó en revisión: márquelo pagado para volver a apartar el stock y despacharlo, o cancélelo y reembolse al comprador.
    </p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Revisar el pedido</a></p>
</x-correo>
