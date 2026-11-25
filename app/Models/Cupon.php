<?php

namespace App\Models;

use App\Enums\TipoCupon;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cupón de descuento. "usos" no es asignable: solo lo incrementa
 * ServicioCupones con una sentencia condicional dentro del pedido.
 */
class Cupon extends Model
{
    use PerteneceATienda;

    protected $table = 'cupones';

    protected $fillable = [
        'codigo', 'tipo', 'valor', 'monto_minimo', 'inicia_at', 'termina_at',
        'limite_usos', 'limite_por_cliente', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoCupon::class,
            'valor' => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'inicia_at' => 'datetime',
            'termina_at' => 'datetime',
            'limite_usos' => 'integer',
            'usos' => 'integer',
            'limite_por_cliente' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /** El código se guarda y se compara en mayúsculas, sin espacios alrededor. */
    protected function codigo(): Attribute
    {
        return Attribute::make(set: fn (?string $valor) => $valor === null ? null : mb_strtoupper(trim($valor)));
    }

    public function usosRegistrados(): HasMany
    {
        return $this->hasMany(CuponUso::class);
    }
}
