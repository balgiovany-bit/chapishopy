<x-correo :tienda="$tienda" :titulo="'Nuevo pedido #'.$pedido->numero">
    <p style="margin:0 0 16px;">
        {{ $pedido->cliente?->nombre }} hizo un pedido por <strong><x-dinero :monto="$pedido->total" /></strong>
        ({{ $pedido->items->sum('cantidad') }} {{ $pedido->items->sum('cantidad') === 1 ? 'producto' : 'productos' }}, {{ mb_strtolower($pedido->metodo_entrega->etiqueta()) }}).
    </p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Abrir en el panel</a></p>
</x-correo>
