<x-correo :tienda="$tienda" :titulo="'Su pedido #'.$pedido->numero.' fue cancelado'">
    <p style="margin:0 0 16px;">Hola, {{ $pedido->cliente?->nombre }}. Su pedido #{{ $pedido->numero }} en {{ $tienda->nombre }} fue cancelado.</p>
    @if (filled($motivo))
        <p style="margin:0 0 16px;padding:12px 16px;background:#f5f5f4;border-radius:8px;white-space:pre-line;">{{ $motivo }}</p>
    @endif
    @if ($pagado)
        <p style="margin:0 0 16px;">Como ya había pagado, {{ $tienda->nombre }} se encargará de devolverle el dinero. Si tiene dudas, escríbales{{ $tienda->telefono ? ' al '.$tienda->telefono : '' }}.</p>
    @else
        <p style="margin:0 0 16px;">No se le hizo ningún cobro. Si todavía quiere los productos, puede hacer un pedido nuevo en la tienda.</p>
    @endif
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi pedido</a></p>
</x-correo>
