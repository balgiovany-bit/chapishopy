<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DireccionCliente extends Model
{
    use PerteneceATienda;

    protected $table = 'direcciones_cliente';

    protected $fillable = [
        'nombre_contacto', 'telefono', 'departamento_id', 'municipio_id', 'direccion', 'referencia', 'latitud', 'longitud', 'es_principal',
    ];

    protected function casts(): array
    {
        return ['es_principal' => 'boolean'];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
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
