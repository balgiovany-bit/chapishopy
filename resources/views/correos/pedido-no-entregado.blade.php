<x-correo :tienda="$tienda" :titulo="'No pudimos entregar su pedido #'.$pedido->numero">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. La empresa de envío intentó entregar su pedido, pero no fue posible.</p>
    <p style="margin:0 0 16px;">{{ $tienda->nombre }} se comunicará con usted para coordinar un nuevo envío. Si prefiere, escríbales{{ $tienda->telefono ? ' al '.$tienda->telefono : '' }}.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
</x-correo>
