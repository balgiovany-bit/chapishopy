<?php

namespace App\Servicios\Catalogo\Imagenes;

use Carbon\CarbonImmutable;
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
class AlmacenLocal implements AlmacenImagenes, AlmacenListable
{
    public const DISCO = 'imagenes';

    /** @var list<int> */
    public const ANCHOS = [400, 800, 1600];

    /** @var list<int> pestaña del navegador y pantalla de inicio del teléfono */
    public const LADOS_ICONO = [64, 180];

    private const CALIDAD_WEBP = 82;

    /** tiendas/{id}/{carpeta}/{ulid}: lo único que se acepta al leer o borrar. */
    private const FORMATO_ID = '#^tiendas/\d+/[a-z]+/[0-9a-z]{26}$#';

    /** El disco de las fotos públicas; AlmacenComprobantes usa este mismo código con su disco privado. */
    public function __construct(private readonly string $disco = self::DISCO) {}

    public function subir(UploadedFile $archivo, string $carpeta): string
    {
        $publicId = trim($carpeta, '/').'/'.Str::lower((string) Str::ulid());
        $original = $this->leer($archivo);
        $disco = Storage::disk($this->disco);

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

    /**
     * Las imágenes de una carpeta, con la fecha de su archivo de 800 px. Una
     * carpeta sin ese archivo (subida a medias) no se lista: no se toca.
     */
    public function listar(string $carpeta): array
    {
        $disco = Storage::disk($this->disco);
        $imagenes = [];

        foreach ($disco->directories(trim($carpeta, '/')) as $publicId) {
            if (preg_match(self::FORMATO_ID, $publicId) === 1 && $disco->exists("{$publicId}/800.webp")) {
                $imagenes[] = ['public_id' => $publicId, 'creada' => CarbonImmutable::createFromTimestamp($disco->lastModified("{$publicId}/800.webp"))];
            }
        }

        return $imagenes;
    }

    public function eliminar(string $publicId): void
    {
        if (preg_match(self::FORMATO_ID, $publicId) === 1) {
            Storage::disk($this->disco)->deleteDirectory($publicId);
        }
    }

    public function contenido(string $publicId): ?string
    {
        $ruta = "{$publicId}/800.webp";
        $disco = Storage::disk($this->disco);

        return preg_match(self::FORMATO_ID, $publicId) === 1 && $disco->exists($ruta) ? $disco->get($ruta) : null;
    }

    /** Los bytes del ancho guardado más cercano por arriba al pedido. Null si no hay archivo. */
    public function archivo(string $publicId, int $ancho): ?string
    {
        $ruta = "{$publicId}/{$this->anchoGuardado($ancho)}.webp";
        $disco = Storage::disk($this->disco);

        return preg_match(self::FORMATO_ID, $publicId) === 1 && $disco->exists($ruta) ? $disco->get($ruta) : null;
    }

    /** Si la foto tiene archivo; un registro sin archivo es relleno (datos de ejemplo). */
    public function guardada(string $publicId): bool
    {
        return preg_match(self::FORMATO_ID, $publicId) === 1 && Storage::disk($this->disco)->exists("{$publicId}/800.webp");
    }

    public function url(string $publicId, int $ancho = 800): string
    {
        $ruta = "{$publicId}/{$this->anchoGuardado($ancho)}.webp";

        // Los datos de ejemplo y lo subido con el almacén simulado no tienen archivo.
        if (preg_match(self::FORMATO_ID, $publicId) !== 1 || ! Storage::disk($this->disco)->exists($ruta)) {
            return (new AlmacenSimulado)->url($publicId, $ancho);
        }

        return url('storage/'.self::DISCO.'/'.$ruta);
    }

    /**
     * El ícono se hace la primera vez que se pide, a partir del ancho de 400, y
     * queda junto a la imagen: al borrarla se borra con ella. Solo los lados
     * que usa la vitrina, para que nadie llene el volumen pidiendo tamaños.
     */
    public function icono(string $publicId, int $lado, ?string $fondo = null): ?string
    {
        $color = $fondo !== null && preg_match('/^#[0-9A-Fa-f]{6}$/', $fondo) === 1 ? strtolower(substr($fondo, 1)) : null;
        $disco = Storage::disk($this->disco);
        $fuente = "{$publicId}/400.webp";

        if (preg_match(self::FORMATO_ID, $publicId) !== 1 || ! in_array($lado, self::LADOS_ICONO, true) || ! $disco->exists($fuente)) {
            return null;
        }

        $ruta = "{$publicId}/icono-{$lado}".($color !== null ? "-{$color}" : '').'.png';
        if (! $disco->exists($ruta)) {
            $disco->put($ruta, $this->cuadrar($disco->get($fuente), $lado, $color));
        }

        return url('storage/'.self::DISCO.'/'.$ruta);
    }

    private function anchoGuardado(int $ancho): int
    {
        return collect(self::ANCHOS)->first(fn (int $disponible) => $disponible >= $ancho) ?? self::ANCHOS[array_key_last(self::ANCHOS)];
    }

    /** La imagen centrada en un cuadrado, sin deformarla, con un margen pequeño. */
    private function cuadrar(string $contenido, int $lado, ?string $color): string
    {
        $imagen = @imagecreatefromstring($contenido);
        if ($imagen === false) {
            throw new RuntimeException('La imagen no se pudo leer.');
        }

        $lienzo = imagecreatetruecolor($lado, $lado);
        imagesavealpha($lienzo, true);
        if ($color === null) {
            imagealphablending($lienzo, false);
            imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
        } else {
            imagefill($lienzo, 0, 0, imagecolorallocate($lienzo, ...sscanf($color, '%02x%02x%02x')));
            imagealphablending($lienzo, true);
        }

        $util = $lado * ($color === null ? 1 : 0.84);
        $escala = min($util / imagesx($imagen), $util / imagesy($imagen));
        $ancho = max(1, (int) round(imagesx($imagen) * $escala));
        $alto = max(1, (int) round(imagesy($imagen) * $escala));
        imagecopyresampled($lienzo, $imagen, intdiv($lado - $ancho, 2), intdiv($lado - $alto, 2), 0, 0, $ancho, $alto, imagesx($imagen), imagesy($imagen));

        ob_start();
        imagepng($lienzo, null, 9);

        return (string) ob_get_clean();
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
