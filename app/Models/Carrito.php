<?php

namespace App\Models;

use App\Enums\EstadoCarrito;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Carrito persistente. Lo identifica el token de una cookie (aquí se guarda su
 * SHA-256, no el token) y guarda variantes y cantidades, nunca precios.
 */
class Carrito extends Model
{
    use PerteneceATienda;

    protected $table = 'carritos';

    protected $fillable = ['token', 'ultima_actividad_at'];

    protected $attributes = [
        'estado' => 'activo',
    ];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoCarrito::class,
            'ultima_actividad_at' => 'datetime',
            'recordatorio_enviado_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(CarritoItem::class)->orderBy('id');
    }

    public function cliente(): BelongsTo
    {
        // Una cuenta cerrada sigue apareciendo, como «Cuenta cerrada».
        return $this->belongsTo(Cliente::class)->withTrashed();
    }
}
