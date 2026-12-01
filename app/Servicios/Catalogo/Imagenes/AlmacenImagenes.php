<?php

namespace App\Servicios\Catalogo\Imagenes;

use Illuminate\Http\UploadedFile;

/**
 * Dónde viven las imágenes: Cloudinary o el volumen compartido (AlmacenLocal).
 * Nunca en el disco propio de un contenedor: con dos réplicas, un archivo
 * escrito en una no existe para la otra.
 */
interface AlmacenImagenes
{
    /**
     * Sube el archivo con un nombre generado (nunca el original) y devuelve
     * su public_id.
     */
    public function subir(UploadedFile $archivo, string $carpeta): string;

    public function eliminar(string $publicId): void;

    public function url(string $publicId, int $ancho = 800): string;
}
