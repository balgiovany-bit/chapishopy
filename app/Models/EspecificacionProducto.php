<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** El valor de un campo en un producto: «Marca del vehículo» = «Toyota». */
class EspecificacionProducto extends Model
{
    use PerteneceATienda;

    protected $table = 'producto_especificaciones';

    protected $fillable = ['valor'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function campo(): BelongsTo
    {
        return $this->belongsTo(CampoProducto::class, 'campo_producto_id');
    }
}
