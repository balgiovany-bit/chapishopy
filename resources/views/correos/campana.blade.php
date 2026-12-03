<x-correo :tienda="$tienda" :titulo="$campana->titulo">
    @if ($nombre)
        <p style="margin:0 0 16px;">Hola, {{ $nombre }}.</p>
    @endif
    {{-- Texto plano del comercio, escapado, párrafo por párrafo; los saltos de renglón se respetan. --}}
    @foreach ($campana->parrafos() as $parrafo)
        <p style="margin:0 0 16px;white-space:pre-line;">{{ $parrafo }}</p>
    @endforeach
    @if ($campana->boton_texto)
        <p style="margin:8px 0 8px;"><a href="{{ $enlaceBoton }}" style="display:inline-block;background:#1c1917;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:bold;">{{ $campana->boton_texto }}</a></p>
    @endif
    <p style="margin:16px 0 0;font-size:12px;color:#78716c;">
        Le escribimos porque aceptó recibir promociones de {{ $tienda->nombre }}.
        @if ($enlaceBaja)
            <a href="{{ $enlaceBaja }}" style="color:#78716c;">Dejar de recibirlas</a>.
        @else
            (Correo de prueba: el de sus compradores lleva aquí el enlace para darse de baja.)
        @endif
    </p>
</x-correo>
