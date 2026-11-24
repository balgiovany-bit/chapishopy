<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** S, M, G: un valor posible de una opción. */
class ValorOpcion extends Model
{
    use PerteneceATienda;

    protected $table = 'valores_opcion';

    protected $fillable = ['valor', 'orden'];

    public function opcion(): BelongsTo
    {
        return $this->belongsTo(Opcion::class);
    }
}
