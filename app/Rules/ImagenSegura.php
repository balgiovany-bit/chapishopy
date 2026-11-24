<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * Valida el contenido real del archivo, no la extensión ni el tipo que declara
 * el navegador: debe ser un JPG, PNG o WebP que se pueda leer como imagen.
 * SVG no, porque admite scripts. También limita las dimensiones para que una
 * imagen pequeña en bytes no explote en memoria al procesarse.
 */
class ImagenSegura implements ValidationRule
{
    private const TIPOS_PERMITIDOS = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_WEBP => 'image/webp',
    ];

    private const LADO_MAXIMO = 6000;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail('El archivo no se pudo subir.');

            return;
        }

        $ruta = $value->getRealPath();
        $mimeReal = (new \finfo(FILEINFO_MIME_TYPE))->file($ruta);
        $datos = @getimagesize($ruta);

        if ($datos === false
            || ! isset(self::TIPOS_PERMITIDOS[$datos[2]])
            || self::TIPOS_PERMITIDOS[$datos[2]] !== $mimeReal) {
            $fail('La imagen debe ser JPG, PNG o WebP.');

            return;
        }

        if ($datos[0] > self::LADO_MAXIMO || $datos[1] > self::LADO_MAXIMO) {
            $fail('La imagen no debe medir más de '.self::LADO_MAXIMO.' píxeles por lado.');
        }
    }
}
