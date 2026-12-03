<?php

namespace App\Servicios\Catalogo\Imagenes;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Fotos en el disco "imagenes", que en Docker es un volumen compartido por las
 * dos réplicas de PHP, el worker y Nginx (que lo sirve en /storage/imagenes).
 * Se usa cuando no hay credenciales de Cloudinary.
 *
 * Cada foto se vuelve a codificar en WebP en tres anchos fijos: así la vitrina
 * no descarga 4 MB para una miniatura, el archivo pierde sus metadatos (GPS de
 * la cámara incluido) y lo que se sirve nunca es el archivo que subió el usuario.
 */
class AlmacenLocal implements AlmacenImagenes
{
    public const DISCO = 'imagenes';

    /** @var list<int> */
    public const ANCHOS = [400, 800, 1600];

    private const CALIDAD_WEBP = 82;

    /** tiendas/{id}/{carpeta}/{ulid}: lo único que se acepta al leer o borrar. */
    private const FORMATO_ID = '#^tiendas/\d+/[a-z]+/[0-9a-z]{26}$#';

    public function subir(UploadedFile $archivo, string $carpeta): string
    {
        $publicId = trim($carpeta, '/').'/'.Str::lower((string) Str::ulid());
        $original = $this->leer($archivo);
        $disco = Storage::disk(self::DISCO);

        try {
            foreach (self::ANCHOS as $ancho) {
                $disco->put("{$publicId}/{$ancho}.webp", $this->codificar($original, $ancho));
            }
        } catch (Throwable $error) {
            $disco->deleteDirectory($publicId);

            throw $error;
        }

        return $publicId;
    }

    public function eliminar(string $publicId): void
    {
        if (preg_match(self::FORMATO_ID, $publicId) === 1) {
            Storage::disk(self::DISCO)->deleteDirectory($publicId);
        }
    }

    /** Si la foto tiene archivo; un registro sin archivo es relleno (datos de ejemplo). */
    public function guardada(string $publicId): bool
    {
        return preg_match(self::FORMATO_ID, $publicId) === 1 && Storage::disk(self::DISCO)->exists("{$publicId}/800.webp");
    }

    public function url(string $publicId, int $ancho = 800): string
    {
        $elegido = collect(self::ANCHOS)->first(fn (int $disponible) => $disponible >= $ancho) ?? self::ANCHOS[array_key_last(self::ANCHOS)];
        $ruta = "{$publicId}/{$elegido}.webp";

        // Los datos de ejemplo y lo subido con el almacén simulado no tienen archivo.
        if (preg_match(self::FORMATO_ID, $publicId) !== 1 || ! Storage::disk(self::DISCO)->exists($ruta)) {
            return (new AlmacenSimulado)->url($publicId, $ancho);
        }

        return url('storage/'.self::DISCO.'/'.$ruta);
    }

    private function leer(UploadedFile $archivo): GdImage
    {
        // Una foto de 6000 × 6000 (el máximo que admite ImagenSegura) ocupa unos 150 MB descomprimida.
        $limite = (string) ini_get('memory_limit');
        if ($limite !== '-1' && str_ends_with(strtoupper($limite), 'M') && (int) $limite < 256) {
            ini_set('memory_limit', '256M');
        }

        $imagen = @imagecreatefromstring((string) $archivo->getContent());
        if ($imagen === false) {
            throw new RuntimeException('La imagen no se pudo leer.');
        }

        imagepalettetotruecolor($imagen);
        imagealphablending($imagen, false);
        imagesavealpha($imagen, true);

        return $this->enderezar($imagen, $archivo);
    }

    /** Aplica la orientación EXIF de las fotos de teléfono, que el WebP ya no lleva. */
    private function enderezar(GdImage $imagen, UploadedFile $archivo): GdImage
    {
        if (! function_exists('exif_read_data') || @exif_imagetype($archivo->getRealPath()) !== IMAGETYPE_JPEG) {
            return $imagen;
        }

        $orientacion = (int) (@exif_read_data($archivo->getRealPath())['Orientation'] ?? 1);

        if (in_array($orientacion, [2, 4, 5, 7], true)) {
            imageflip($imagen, IMG_FLIP_HORIZONTAL);
        }

        $giro = match ($orientacion) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };

        return $giro === 0 ? $imagen : (imagerotate($imagen, $giro, 0) ?: $imagen);
    }

    private function codificar(GdImage $original, int $ancho): string
    {
        $anchoOriginal = imagesx($original);
        $imagen = $original;

        if ($anchoOriginal > $ancho) {
            $alto = max(1, (int) round(imagesy($original) * $ancho / $anchoOriginal));
            $imagen = imagecreatetruecolor($ancho, $alto);
            imagealphablending($imagen, false);
            imagesavealpha($imagen, true);
            imagecopyresampled($imagen, $original, 0, 0, 0, 0, $ancho, $alto, $anchoOriginal, imagesy($original));
        }

        ob_start();
        $hecho = imagewebp($imagen, null, self::CALIDAD_WEBP);
        $contenido = (string) ob_get_clean();

        if (! $hecho || $contenido === '') {
            throw new RuntimeException('La imagen no se pudo codificar.');
        }

        return $contenido;
    }
}
