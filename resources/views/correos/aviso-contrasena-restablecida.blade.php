<x-correo :tienda="$tienda" titulo="Restablecimos su contraseña">
    <p style="margin:0 0 16px;">Hola, {{ $usuario->name }}. A su solicitud, el equipo de {{ config('app.name') }} restableció la contraseña de su cuenta en <strong>{{ $tienda->nombre }}</strong> y reinició su verificación en dos pasos.</p>
    <p style="margin:0 0 16px;">La contraseña temporal se la dio la persona de soporte que lo atendió; por seguridad no viaja en este correo. Al ingresar le pediremos cambiarla por una suya{{ $usuario->exigeDosFactores() ? ' y configurar de nuevo la verificación en dos pasos' : '' }}.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ingresar a mi panel</a></p>
    <p style="margin:16px 0 0;font-size:13px;color:#57534e;"><strong>¿No lo solicitó?</strong> Comuníquese cuanto antes con el soporte de la plataforma: alguien pudo hacerse pasar por usted.</p>
</x-correo>
