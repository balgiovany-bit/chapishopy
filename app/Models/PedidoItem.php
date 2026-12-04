<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Renglón del pedido con precio, nombre y SKU congelados al comprar. */
class PedidoItem extends Model
{
    use PerteneceATienda;

    protected $table = 'pedido_items';

    protected $fillable = ['nombre_producto', 'descripcion_variante', 'sku', 'cantidad', 'precio_unitario', 'costo_unitario', 'subtotal'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'cantidad_devuelta' => 'integer',
            'precio_unitario' => 'decimal:2',
            'costo_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class)->withTrashed();
    }
}
