<?php

namespace App\Servicios\Catalogo\Imagenes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Para desarrollo y pruebas sin credenciales de Cloudinary. No guarda el
 * archivo en ninguna parte (la regla prohíbe el disco de la aplicación): genera
 * un public_id y muestra una imagen de relleno. En producción se usa Cloudinary.
 */
class AlmacenSimulado implements AlmacenImagenes
{
    public function subir(UploadedFile $archivo, string $carpeta): string
    {
        return trim($carpeta, '/').'/'.Str::lower((string) Str::ulid());
    }

    public function eliminar(string $publicId): void {}

    public function url(string $publicId, int $ancho = 800): string
    {
        // Un tono distinto por imagen para que se distingan entre sí.
        $tono = hexdec(substr(md5($publicId), 0, 2)) * 360 / 255;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400">'
            .'<rect width="400" height="400" fill="hsl('.(int) $tono.',35%,88%)"/>'
            .'<path d="M120 270l60-80 45 55 30-35 65 60z" fill="hsl('.(int) $tono.',30%,62%)"/>'
            .'<circle cx="255" cy="150" r="24" fill="hsl('.(int) $tono.',30%,72%)"/></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
