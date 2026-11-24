<?php

namespace App\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Catálogo de la plataforma, común a todas las tiendas. */
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    protected $table = 'planes';

    protected $fillable = [
        'codigo', 'nombre', 'descripcion', 'precio_mensual',
        'limite_productos', 'limite_variantes', 'limite_usuarios', 'dias_prueba', 'activo',
    ];

    protected function casts(): array
    {
        return [
            // Cadena para no perder precisión; se opera con bcmath.
            'precio_mensual' => 'decimal:2',
            'limite_productos' => 'integer',
            'limite_variantes' => 'integer',
            'limite_usuarios' => 'integer',
            'dias_prueba' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }
}
