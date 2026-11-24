<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catálogo de la plataforma, común a todas las tiendas. Los límites viven en
 * columnas: agregar un plan es insertar una fila. Nulo significa sin límite.
 * Se consultan solo a través de ServicioLimitesPlan.
 */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $table = 'planes';

    protected $fillable = [
        'nombre', 'slug', 'descripcion', 'precio_mensual',
        'limite_productos', 'limite_variantes_producto', 'limite_imagenes_producto', 'limite_empleados',
        'comision_porcentaje', 'activo', 'orden',
    ];

    protected function casts(): array
    {
        return [
            // Cadenas para no perder precisión; se operan con bcmath.
            'precio_mensual' => 'decimal:2',
            'comision_porcentaje' => 'decimal:2',
            'limite_productos' => 'integer',
            'limite_variantes_producto' => 'integer',
            'limite_imagenes_producto' => 'integer',
            'limite_empleados' => 'integer',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    public function esGratuito(): bool
    {
        return bccomp((string) $this->precio_mensual, '0', 2) === 0;
    }
}
