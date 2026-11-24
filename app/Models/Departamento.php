<?php

namespace App\Models;

use Database\Factories\DepartamentoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Catálogo nacional compartido por todas las tiendas. */
class Departamento extends Model
{
    /** @use HasFactory<DepartamentoFactory> */
    use HasFactory;

    protected $table = 'departamentos';

    protected $fillable = ['nombre', 'codigo'];

    public function municipios(): HasMany
    {
        return $this->hasMany(Municipio::class);
    }
}
