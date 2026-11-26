@props(['tienda', 'titulo'])
{{-- Diseño de los correos: tablas y estilos en línea, que es lo que los clientes de correo respetan. Todo dato va escapado. --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }}</title>
</head>
<body style="margin:0;padding:0;background:#f5f5f4;font-family:Arial,Helvetica,sans-serif;color:#1c1917;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f5f5f4;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:12px;border:1px solid #e7e5e4;">
                    <tr>
                        <td style="padding:24px 28px 8px;font-size:18px;font-weight:bold;">{{ $tienda->nombre }}</td>
                    </tr>
                    <tr>
                        <td style="padding:8px 28px 24px;font-size:15px;line-height:1.55;">
                            <h1 style="margin:0 0 12px;font-size:20px;">{{ $titulo }}</h1>
                            {{ $slot }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;border-top:1px solid #e7e5e4;font-size:12px;color:#78716c;">
                            {{ $tienda->nombre }}@if ($tienda->telefono) · Tel. {{ $tienda->telefono }}@endif
                            @if ($tienda->email)<br>Para cualquier consulta, responda este correo.@endif
                            <br>Enviado por {{ config('app.name') }} · {{ config('plataforma.lema') }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
