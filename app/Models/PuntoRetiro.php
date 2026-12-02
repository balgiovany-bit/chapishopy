<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Lugar donde el comprador recoge su pedido. Envío a costo cero. */
class PuntoRetiro extends Model
{
    use PerteneceATienda;

    protected $table = 'puntos_retiro';

    protected $fillable = ['nombre', 'direccion', 'latitud', 'longitud', 'horario', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }
}
