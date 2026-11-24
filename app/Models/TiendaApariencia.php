<?php

namespace App\Models;

use App\Enums\PlantillaVitrina;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/**
 * Apariencia de la vitrina, uno a uno con la tienda. Los colores se validan
 * como hexadecimales y se inyectan como variables CSS; la plantilla es un enum.
 */
class TiendaApariencia extends Model
{
    use PerteneceATienda;

    protected $table = 'tienda_apariencia';

    protected $fillable = [
        'logo_public_id', 'banner_public_id', 'color_primario', 'color_secundario',
        'plantilla', 'mostrar_marca_plataforma',
    ];

    protected function casts(): array
    {
        return [
            'plantilla' => PlantillaVitrina::class,
            'mostrar_marca_plataforma' => 'boolean',
        ];
    }
}
