<?php

namespace App\Servicios\Contenido;

use GdImage;

/**
 * Quita el fondo liso de un logo (pedido del usuario, 03/12/2026: «el logo
 * tiene un fondo y no se ve estético»). Con GD, sin servicios de terceros:
 *
 * 1. El color del fondo es el que domina en el borde de la imagen. Si el borde
 *    no es de un solo color (una foto, un degradado), no se toca: adivinar ahí
 *    estropearía el logo.
 * 2. Todo píxel parecido a ese color se vuelve transparente, y los de la orilla
 *    del dibujo se vuelven semitransparentes, para que el borde no quede dentado.
 * 3. Se recorta el margen vacío, para que el logo ocupe su espacio en el encabezado.
 *
 * Devuelve un PNG, o null si la imagen no se puede leer o su fondo no es liso.
 */
class QuitadorFondoLogo
{
    /** Distancia de color (0 a 441) hasta la que un píxel es fondo. */
    private const TRANSPARENTE = 48;

    /** Desde aquí el píxel es dibujo; entre los dos, semitransparente. */
    private const OPACO = 96;

    /** Parte del borde que debe tener el color del fondo para considerarlo liso. */
    private const BORDE_LISO = 0.7;

    /** Lado máximo que se procesa: el logo nunca se muestra más grande. */
    private const LADO_MAXIMO = 1000;

    public function procesar(string $contenido): ?string
    {
        $imagen = @imagecreatefromstring($contenido);
        if (! $imagen instanceof GdImage) {
            return null;
        }

        $imagen = $this->preparar($imagen);
        $fondo = $this->colorDelFondo($imagen);
        if ($fondo === null) {
            return null;
        }

        $this->volverTransparente($imagen, $fondo);
        $recortada = $this->recortar($imagen);
        if ($recortada === null) {
            return null;
        }

        ob_start();
        imagepng($recortada, null, 9);

        return (string) ob_get_clean();
    }

    private function preparar(GdImage $imagen): GdImage
    {
        imagepalettetotruecolor($imagen);
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $escala = min(1, self::LADO_MAXIMO / max($ancho, $alto));

        $lienzo = imagecreatetruecolor(max(1, (int) round($ancho * $escala)), max(1, (int) round($alto * $escala)));
        imagealphablending($lienzo, false);
        imagesavealpha($lienzo, true);
        imagefill($lienzo, 0, 0, imagecolorallocatealpha($lienzo, 0, 0, 0, 127));
        imagecopyresampled($lienzo, $imagen, 0, 0, 0, 0, imagesx($lienzo), imagesy($lienzo), $ancho, $alto);

        return $lienzo;
    }

    /** @return array{int, int, int}|null el color dominante del borde, si es liso y opaco */
    private function colorDelFondo(GdImage $imagen): ?array
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        $muestras = [];
        $paso = max(1, intdiv($ancho + $alto, 400));

        for ($x = 0; $x < $ancho; $x += $paso) {
            $muestras[] = imagecolorat($imagen, $x, 0);
            $muestras[] = imagecolorat($imagen, $x, $alto - 1);
        }
        for ($y = 0; $y < $alto; $y += $paso) {
            $muestras[] = imagecolorat($imagen, 0, $y);
            $muestras[] = imagecolorat($imagen, $ancho - 1, $y);
        }

        // Por cubetas de color, para que el ruido de compresión no lo disperse.
        $cubetas = [];
        $transparentes = 0;
        foreach ($muestras as $color) {
            if ((($color >> 24) & 0x7F) > 64) {
                $transparentes++;

                continue;
            }
            $clave = (($color >> 20) & 0xF).'-'.(($color >> 12) & 0xF).'-'.(($color >> 4) & 0xF);
            $cubetas[$clave][] = $color;
        }

        // Un logo que ya es transparente no tiene fondo que quitar.
        if ($transparentes > count($muestras) / 2 || $cubetas === []) {
            return null;
        }

        uasort($cubetas, fn (array $a, array $b) => count($b) <=> count($a));
        $dominante = reset($cubetas);
        if (count($dominante) < count($muestras) * self::BORDE_LISO) {
            return null;
        }

        $suma = [0, 0, 0];
        foreach ($dominante as $color) {
            $suma[0] += ($color >> 16) & 0xFF;
            $suma[1] += ($color >> 8) & 0xFF;
            $suma[2] += $color & 0xFF;
        }

        return array_map(fn (int $canal) => (int) round($canal / count($dominante)), $suma);
    }

    /** @param  array{int, int, int}  $fondo */
    private function volverTransparente(GdImage $imagen, array $fondo): void
    {
        imagealphablending($imagen, false);
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);

        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                $color = imagecolorat($imagen, $x, $y);
                $r = ($color >> 16) & 0xFF;
                $g = ($color >> 8) & 0xFF;
                $b = $color & 0xFF;
                $distancia = sqrt(($r - $fondo[0]) ** 2 + ($g - $fondo[1]) ** 2 + ($b - $fondo[2]) ** 2);

                if ($distancia >= self::OPACO) {
                    continue;
                }

                $alfaActual = ($color >> 24) & 0x7F;
                $alfa = $distancia <= self::TRANSPARENTE
                    ? 127
                    : (int) round(127 * (self::OPACO - $distancia) / (self::OPACO - self::TRANSPARENTE));

                imagesetpixel($imagen, $x, $y, imagecolorallocatealpha($imagen, $r, $g, $b, max($alfa, $alfaActual)));
            }
        }
    }

    /** Recorta al dibujo con un margen del 4 %; null si no quedó nada. */
    private function recortar(GdImage $imagen): ?GdImage
    {
        $ancho = imagesx($imagen);
        $alto = imagesy($imagen);
        [$izquierda, $arriba, $derecha, $abajo] = [$ancho, $alto, -1, -1];

        for ($y = 0; $y < $alto; $y++) {
            for ($x = 0; $x < $ancho; $x++) {
                if (((imagecolorat($imagen, $x, $y) >> 24) & 0x7F) < 112) {
                    $izquierda = min($izquierda, $x);
                    $derecha = max($derecha, $x);
                    $arriba = min($arriba, $y);
                    $abajo = max($abajo, $y);
                }
            }
        }

        if ($derecha < 0) {
            return null;
        }

        $margen = (int) round(max($derecha - $izquierda, $abajo - $arriba) * 0.04);
        $izquierda = max(0, $izquierda - $margen);
        $arriba = max(0, $arriba - $margen);
        $derecha = min($ancho - 1, $derecha + $margen);
        $abajo = min($alto - 1, $abajo + $margen);

        $recorte = imagecrop($imagen, ['x' => $izquierda, 'y' => $arriba, 'width' => $derecha - $izquierda + 1, 'height' => $abajo - $arriba + 1]);
        if ($recorte === false) {
            return null;
        }
        imagealphablending($recorte, false);
        imagesavealpha($recorte, true);

        return $recorte;
    }
}
