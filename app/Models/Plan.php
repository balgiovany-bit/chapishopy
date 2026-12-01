<?php

namespace App\Models;

use App\Enums\FuncionPlan;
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
        'limite_productos', 'limite_variantes_producto', 'limite_imagenes_producto', 'limite_empleados', 'limite_campos_propios',
        'comision_porcentaje', 'activo', 'orden', 'funciones',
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
            'limite_campos_propios' => 'integer',
            'activo' => 'boolean',
            'orden' => 'integer',
            'funciones' => 'array',
        ];
    }

    /** Nulo es "todas": un plan anterior a las funciones por plan no pierde nada. */
    public function incluye(FuncionPlan $funcion): bool
    {
        return $this->funciones === null || in_array($funcion->value, $this->funciones, true);
    }

    /** @return list<FuncionPlan> */
    public function funcionesIncluidas(): array
    {
        return array_values(array_filter(FuncionPlan::cases(), fn (FuncionPlan $funcion) => $this->incluye($funcion)));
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
