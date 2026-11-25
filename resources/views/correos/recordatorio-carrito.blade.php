<x-correo :tienda="$tienda" :titulo="'Sus productos siguen esperándolo'">
    <p style="margin:0 0 16px;">Hola, {{ $carrito->cliente?->nombre }}. Dejó estos productos en su carrito:</p>
    <ul style="margin:0 0 16px;padding-left:18px;">
        @foreach ($carrito->items as $item)
            <li>{{ $item->cantidad }} × {{ $item->variante?->producto?->nombre }}</li>
        @endforeach
    </ul>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Volver al carrito</a></p>
    <p style="margin:12px 0 0;font-size:12px;color:#78716c;">Le escribimos una sola vez porque aceptó recibir avisos de {{ $tienda->nombre }}.</p>
</x-correo>
