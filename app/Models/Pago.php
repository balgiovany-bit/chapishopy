<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pago de un pedido. El monto lo fija ServicioPagos desde el total del
 * pedido; el estado lo cambian la confirmación de la pasarela o el comercio.
 * Nunca guarda datos de tarjeta.
 */
class Pago extends Model
{
    use PerteneceATienda;

    protected $table = 'pagos';

    protected $fillable = ['metodo', 'proveedor'];

    protected function casts(): array
    {
        return [
            'metodo' => MetodoPago::class,
            'estado' => EstadoPago::class,
            'monto' => 'decimal:2',
            'payload' => 'array',
            'confirmado_at' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function comprobantes(): HasMany
    {
        return $this->hasMany(ComprobanteTransferencia::class)->orderBy('id');
    }
}
