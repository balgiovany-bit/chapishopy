<x-correo :tienda="$tienda" titulo="Respondieron su mensaje">
    <p style="margin:0 0 16px;">Hola, {{ $solicitud->nombre_contacto }}. Hay una respuesta a su mensaje «{{ $solicitud->asunto }}»:</p>
    <p style="margin:0 0 16px;padding:12px 16px;background:#f5f5f4;border-radius:8px;white-space:pre-line;"><strong>{{ $mensaje->autor_nombre }}:</strong> {{ $mensaje->cuerpo }}</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver y contestar</a></p>
</x-correo>
