<?php

namespace App\Models;

use Database\Factories\MunicipioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catálogo nacional compartido por todas las tiendas. */
class Municipio extends Model
{
    /** @use HasFactory<MunicipioFactory> */
    use HasFactory;

    protected $table = 'municipios';

    protected $fillable = ['nombre', 'codigo'];

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }
}
