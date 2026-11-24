<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Foto de un producto: solo el public_id de Cloudinary. */
class ImagenProducto extends Model
{
    use PerteneceATienda;

    protected $table = 'imagenes_producto';

    protected $fillable = ['public_id', 'orden', 'texto_alternativo'];

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
