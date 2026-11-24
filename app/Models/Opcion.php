<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Talla, Color, Material: un eje de combinación de un producto. */
class Opcion extends Model
{
    use PerteneceATienda;

    public const MAXIMO_POR_PRODUCTO = 3;

    protected $table = 'opciones';

    protected $fillable = ['nombre', 'orden'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function valores(): HasMany
    {
        return $this->hasMany(ValorOpcion::class)->orderBy('orden')->orderBy('id');
    }
}
