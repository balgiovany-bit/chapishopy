<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Renglón del carrito: una variante y su cantidad. Sin precio (regla 12). */
class CarritoItem extends Model
{
    use PerteneceATienda;

    public const CANTIDAD_MAXIMA = 99;

    protected $table = 'carrito_items';

    protected $fillable = ['cantidad'];

    protected function casts(): array
    {
        return ['cantidad' => 'integer'];
    }

    public function carrito(): BelongsTo
    {
        return $this->belongsTo(Carrito::class);
    }

    public function variante(): BelongsTo
    {
        // Con las borradas: el renglón debe poder explicar por qué ya no está disponible.
        return $this->belongsTo(Variante::class)->withTrashed();
    }
}
