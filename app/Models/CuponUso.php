<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Uso de un cupón en un pedido. Hace cumplir el límite por cliente. Solo se inserta. */
class CuponUso extends Model
{
    use PerteneceATienda;

    public const UPDATED_AT = null;

    protected $table = 'cupon_usos';

    protected $fillable = ['cupon_id', 'cliente_id', 'pedido_id'];

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }
}
