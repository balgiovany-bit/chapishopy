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

    /**
     * Los bytes de la imagen en unos 800 px de ancho, conservando la
     * transparencia, para procesarla en el servidor (quitar el fondo del logo).
     * Null si no hay archivo.
     */
    public function contenido(string $publicId): ?string;

    /**
     * Versión cuadrada en PNG (la imagen centrada, sin deformar) para el ícono
     * de la pestaña y de la pantalla de inicio. Sin $fondo, el relleno es
     * transparente. Null si la imagen no tiene archivo.
     */
    public function icono(string $publicId, int $lado, ?string $fondo = null): ?string;
}
