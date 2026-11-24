<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Producto del catálogo. Sin precio ni stock: viven en sus variantes. */
class Producto extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id', 'nombre', 'slug', 'descripcion', 'descripcion_corta',
        'destacado', 'meta_titulo', 'meta_descripcion',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'destacado' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class)->orderBy('orden')->orderBy('id');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class);
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenProducto::class)->orderBy('orden')->orderBy('id');
    }

    public function tieneOpciones(): bool
    {
        return $this->opciones()->exists();
    }

    /**
     * Para scopeBindings: /productos/{producto}/opciones/{opcion} busca la
     * opción dentro de este producto. Laravel pluraliza en inglés ("opcions"),
     * así que el nombre de cada relación se declara aquí.
     */
    protected function childRouteBindingRelationshipName($childType): string
    {
        return match ($childType) {
            'opcion' => 'opciones',
            'variante' => 'variantes',
            'imagen' => 'imagenes',
            default => parent::childRouteBindingRelationshipName($childType),
        };
    }
}
