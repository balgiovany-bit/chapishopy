<?php

namespace App\Servicios\Catalogo\Imagenes;

use Carbon\CarbonImmutable;

/**
 * Un almacén que sabe decir qué imágenes guarda en una carpeta. Solo el
 * volumen local: listar en Cloudinary exige su API de administración, que
 * manda el secreto en cada llamada, y este proyecto nunca lo hace viajar.
 */
interface AlmacenListable
{
    /** @return list<array{public_id: string, creada: CarbonImmutable}> */
    public function listar(string $carpeta): array;
}
