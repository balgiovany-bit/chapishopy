<?php

namespace App\Models;

use App\Enums\EstadoResena;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Reseña de un producto por un cliente que lo recibió. La crea y la modera ServicioResenas. */
class Resena extends Model
{
    use PerteneceATienda;

    protected $table = 'resenas';

    protected $fillable = ['calificacion', 'comentario'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoResena::class,
            'calificacion' => 'integer',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class)->withTrashed();
    }

    public function cliente(): BelongsTo
    {
        // Una cuenta cerrada sigue apareciendo, como «Cuenta cerrada».
        return $this->belongsTo(Cliente::class)->withTrashed();
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }
}
