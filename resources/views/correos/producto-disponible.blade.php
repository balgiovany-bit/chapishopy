<x-correo :tienda="$tienda" titulo="Ya hay lo que esperaba">
    <p style="margin:0 0 16px;">
        Nos pidió que le avisáramos: <strong>{{ $variante->producto->nombre }}</strong>@if ($variante->descripcion() !== 'Única') ({{ $variante->descripcion() }})@endif
        ya está disponible otra vez. Las existencias pueden volver a agotarse pronto.
    </p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver el producto</a></p>
    <p style="margin:16px 0 0;font-size:12px;color:#78716c;">Le escribimos una sola vez por este aviso. Si se vuelve a agotar, puede pedirlo otra vez en la ficha del producto.</p>
</x-correo>
