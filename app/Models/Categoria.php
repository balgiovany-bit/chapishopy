<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Categoría del catálogo, con un nivel de subcategoría. */
class Categoria extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'categorias';

    protected $fillable = ['nombre', 'slug', 'parent_id', 'orden', 'activa', 'solo_vitrina'];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
            'solo_vitrina' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'parent_id');
    }

    public function hijas(): HasMany
    {
        return $this->hasMany(Categoria::class, 'parent_id')->orderBy('orden')->orderBy('nombre');
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    /**
     * Si lo de esta categoría se vende solo en la tienda: ella o su categoría
     * superior está marcada. Requiere padre cargado; no consulta.
     */
    public function exigeSoloVitrina(): bool
    {
        return $this->solo_vitrina || ($this->padre?->solo_vitrina ?? false);
    }

    /**
     * Categorías marcadas «solo vitrina», directamente o por su categoría superior.
     *
     * @param  Builder<Categoria>  $consulta
     */
    public function scopeExigenSoloVitrina(Builder $consulta): void
    {
        $consulta->where(fn (Builder $o) => $o
            ->where('solo_vitrina', true)
            ->orWhereHas('padre', fn (Builder $padre) => $padre->where('solo_vitrina', true)));
    }

    /**
     * Activa y, si es subcategoría, con su categoría superior activa.
     *
     * @param  Builder<Categoria>  $consulta
     */
    public function scopeVisiblesEnVitrina(Builder $consulta): void
    {
        $consulta->where('activa', true)
            ->where(fn (Builder $nivel) => $nivel
                ->whereNull('parent_id')
                ->orWhereHas('padre', fn (Builder $padre) => $padre->where('activa', true)));
    }
}
