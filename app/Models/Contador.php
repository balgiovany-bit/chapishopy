<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/** Consecutivo por tienda y clave. Solo lo mueve ServicioContadores, con la fila bloqueada. */
class Contador extends Model
{
    use PerteneceATienda;

    protected $table = 'contadores';

    protected $fillable = ['clave'];

    protected function casts(): array
    {
        return ['valor' => 'integer'];
    }
}
