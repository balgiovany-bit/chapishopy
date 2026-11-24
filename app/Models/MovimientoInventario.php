<?php

namespace App\Models;

use App\Enums\TipoMovimientoInventario;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Libro de inventario: explica por qué el stock está donde está.
 * Solo se inserta, desde ServicioInventario; nunca se edita ni se borra.
 */
class MovimientoInventario extends Model
{
    use PerteneceATienda;

    public const UPDATED_AT = null;

    protected $table = 'movimientos_inventario';

    protected $fillable = ['tipo', 'cantidad', 'stock_resultante', 'referencia_tipo', 'referencia_id', 'nota'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimientoInventario::class,
            'cantidad' => 'integer',
            'stock_resultante' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los movimientos de inventario no se modifican.'));
        static::deleting(fn () => throw new LogicException('Los movimientos de inventario no se borran.'));
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class)->withTrashed();
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
