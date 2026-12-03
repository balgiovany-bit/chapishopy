<?php

namespace App\Servicios\Catalogo\Imagenes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Para las pruebas (IMAGENES_ALMACEN=simulado): no guarda el archivo en ninguna
 * parte, genera un public_id y muestra una imagen de relleno. AlmacenLocal
 * también usa ese relleno para las fotos sin archivo de los datos de ejemplo.
 */
class AlmacenSimulado implements AlmacenImagenes
{
    public function subir(UploadedFile $archivo, string $carpeta): string
    {
        return trim($carpeta, '/').'/'.Str::lower((string) Str::ulid());
    }

    public function eliminar(string $publicId): void {}

    public function contenido(string $publicId): ?string
    {
        return null;
    }

    /** Sin archivo no hay ícono: la vitrina usa el de la plataforma. */
    public function icono(string $publicId, int $lado, ?string $fondo = null): ?string
    {
        return null;
    }

    public function url(string $publicId, int $ancho = 800): string
    {
        // Neutro y sobrio, con un leve cambio de tono por imagen para que se distingan entre sí.
        $tono = 25 + hexdec(substr(md5($publicId), 0, 2)) % 20;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400">'
            .'<defs><linearGradient id="f" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0" stop-color="hsl('.$tono.',24%,96%)"/><stop offset="1" stop-color="hsl('.$tono.',18%,89%)"/>'
            .'</linearGradient></defs>'
            .'<rect width="400" height="400" fill="url(#f)"/>'
            .'<g fill="none" stroke="hsl('.$tono.',12%,74%)" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round" transform="translate(152 148) scale(4)">'
            .'<path d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007Z"/>'
            .'</g></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
