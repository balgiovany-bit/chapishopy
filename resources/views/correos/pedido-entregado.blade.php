<x-correo :tienda="$tienda" :titulo="'Su pedido #'.$pedido->numero.' fue entregado'">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. Su pedido fue entregado. ¡Gracias por comprar en {{ $tienda->nombre }}!</p>
    <p style="margin:0 0 16px;">Desde su pedido puede dejar su opinión de lo que compró o, si algo no está bien, pedir una devolución.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
</x-correo>
