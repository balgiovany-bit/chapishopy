<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/**
 * Fila del pivote variante_valores. Se crea con este modelo (no con attach)
 * para que el trait asigne tienda_id desde el contexto.
 */
class VarianteValor extends Model
{
    use PerteneceATienda;

    public $timestamps = false;

    protected $table = 'variante_valores';

    protected $fillable = ['variante_id', 'valor_opcion_id'];
}
