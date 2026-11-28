<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Marca del catálogo de una tienda. Borrado lógico; el enlace se libera al borrarla. */
class Marca extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'marcas';

    protected $fillable = ['nombre', 'slug'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }
}
