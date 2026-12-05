<x-correo :tienda="$tienda" titulo="Recibimos su mensaje">
    <p style="margin:0 0 16px;">Hola, {{ $solicitud->nombre_contacto }}. Recibimos su mensaje «{{ $solicitud->asunto }}». {{ $tienda->nombre }} lo revisará y le responderá.</p>
    <p style="margin:0 0 16px;">Le avisaremos por correo cuando haya una respuesta. Desde este enlace puede verla y contestar.</p>
    <p style="margin:0 0 8px;"><a href="{{ $enlace }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">Ver mi mensaje</a></p>
</x-correo>
