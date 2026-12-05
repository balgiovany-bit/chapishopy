<x-correo :tienda="$tienda" :titulo="'Revise el comprobante de su pedido #'.$pedido->numero">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. {{ $tienda->nombre }} no pudo validar el comprobante de transferencia de su pedido #{{ $pedido->numero }}:</p>
    <p style="margin:0 0 16px;padding:12px 16px;background:#f5f5f4;border-radius:8px;white-space:pre-line;">{{ $motivo }}</p>
    <p style="margin:0 0 16px;">Desde su pedido puede subir otra foto del comprobante. Hágalo pronto: si el pago no se confirma a tiempo, el pedido se cancela.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Subir otro comprobante</a></p>
</x-correo>
