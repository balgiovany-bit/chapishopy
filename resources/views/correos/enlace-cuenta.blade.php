@php
    [$titulo, $texto, $boton, $vigencia] = match ($motivo) {
        App\Enums\TipoCorreo::CuentaVerificar => ['Confirme su correo', 'Gracias por crear su cuenta. Confirme que este correo es suyo para poder ingresar.', 'Confirmar mi correo', 'El enlace vale 24 horas.'],
        App\Enums\TipoCorreo::CuentaReclamar => ['Active su cuenta', 'Alguien pidió crear una cuenta con este correo. Usted ya compró en la tienda: defina su contraseña con este enlace y verá todos sus pedidos.', 'Definir mi contraseña', 'El enlace vale 60 minutos y sirve una sola vez.'],
        default => ['Contraseña nueva', 'Pidió restablecer la contraseña de su cuenta.', 'Definir una contraseña nueva', 'El enlace vale 60 minutos y sirve una sola vez.'],
    };
@endphp
<x-correo :tienda="$tienda" :titulo="$titulo">
    <p style="margin:0 0 16px;">Hola, {{ $cliente->nombre }}. {{ $texto }}</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">{{ $boton }}</a></p>
    <p style="margin:12px 0 0;font-size:12px;color:#78716c;">{{ $vigencia }} Si no fue usted, ignore este correo: su cuenta no cambia.</p>
</x-correo>
