<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Una transición del pedido: de dónde, a dónde, quién y por qué. Solo se inserta. */
class PedidoEstado extends Model
{
    use PerteneceATienda;

    public const UPDATED_AT = null;

    protected $table = 'pedido_estados';

    protected $fillable = ['estado_anterior', 'estado_nuevo', 'nota'];

    protected function casts(): array
    {
        return [
            'estado_anterior' => EstadoPedido::class,
            'estado_nuevo' => EstadoPedido::class,
            'created_at' => 'datetime',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
