<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Producto que un comprador guardó en «Mis favoritos». Lo crea y lo quita ServicioFavoritos. */
class Favorito extends Model
{
    use PerteneceATienda;

    public const UPDATED_AT = null;

    protected $table = 'favoritos';

    protected $fillable = ['producto_id'];

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
