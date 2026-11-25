<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Página de contenido de la vitrina. El contenido se guarda ya saneado por
 * ServicioPaginas: es la única salida que la vitrina imprime sin escapar.
 */
class Pagina extends Model
{
    use PerteneceATienda, SoftDeletes;

    /** Tope por tienda: acota el abuso de una cuenta gratuita. */
    public const MAXIMO_POR_TIENDA = 20;

    protected $table = 'paginas';

    protected $fillable = ['titulo', 'contenido', 'publicada', 'orden', 'meta_titulo', 'meta_descripcion'];

    protected function casts(): array
    {
        return [
            'publicada' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /** @param  Builder<Pagina>  $consulta */
    public function scopePublicadas(Builder $consulta): void
    {
        $consulta->where('publicada', true)->orderBy('orden')->orderBy('titulo');
    }
}
