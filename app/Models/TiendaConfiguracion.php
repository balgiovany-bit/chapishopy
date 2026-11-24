<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/** Ajustes que varían sin merecer columna. Único (tienda_id, clave). */
class TiendaConfiguracion extends Model
{
    use PerteneceATienda;

    protected $table = 'tienda_configuraciones';

    protected $fillable = ['clave', 'valor'];
}
