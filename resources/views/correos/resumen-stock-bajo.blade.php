<x-correo :tienda="$tienda" titulo="Productos con poco stock">
    <p style="margin:0 0 16px;">
        @if ($minimo === 0)
            Estos productos se agotaron.
        @else
            Estos productos tienen {{ $minimo }} {{ $minimo === 1 ? 'unidad' : 'unidades' }} o menos.
        @endif
        Reabastézcalos para no perder ventas.
    </p>
    <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;border-collapse:collapse;margin:0 0 16px;">
        @foreach ($variantes as $variante)
            <tr>
                <td style="padding:6px 0;border-bottom:1px solid #e7e5e4;">
                    {{ $variante->producto?->nombre }}@if ($variante->descripcion() !== 'Única') ({{ $variante->descripcion() }})@endif
                </td>
                <td style="padding:6px 0;border-bottom:1px solid #e7e5e4;text-align:right;white-space:nowrap;">
                    <strong>{{ $variante->stock <= 0 ? 'Agotado' : $variante->stock.' '.($variante->stock === 1 ? 'unidad' : 'unidades') }}</strong>
                </td>
            </tr>
        @endforeach
    </table>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mis productos</a></p>
    <p style="margin:16px 0 0;font-size:12px;color:#78716c;">Puede cambiar el mínimo o dejar de recibir este resumen en Mi tienda, «Aviso de poco stock».</p>
</x-correo>
