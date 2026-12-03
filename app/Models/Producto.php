<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Builder;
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
        'categoria_id', 'marca_id', 'nombre', 'slug', 'descripcion', 'descripcion_corta',
        'destacado', 'solo_vitrina', 'meta_titulo', 'meta_descripcion',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'destacado' => 'boolean',
            'solo_vitrina' => 'boolean',
        ];
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class);
    }

    public function opciones(): HasMany
    {
        return $this->hasMany(Opcion::class)->orderBy('orden')->orderBy('id');
    }

    public function variantes(): HasMany
    {
        return $this->hasMany(Variante::class);
    }

    /** Las que se venden: activas y vivas, en orden estable. */
    public function variantesActivas(): HasMany
    {
        return $this->hasMany(Variante::class)->where('activa', true)->orderBy('id');
    }

    /** Valores de sus campos («Marca del vehículo» = «Toyota»). */
    public function especificaciones(): HasMany
    {
        return $this->hasMany(EspecificacionProducto::class);
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(ImagenProducto::class)->orderBy('orden')->orderBy('id');
    }

    /**
     * Lo que la vitrina puede mostrar: publicado, con al menos una variante
     * activa y sin una categoría (o categoría superior) apagada.
     *
     * @param  Builder<Producto>  $consulta
     */
    public function scopeVisiblesEnVitrina(Builder $consulta): void
    {
        $consulta->where('activo', true)
            ->whereHas('variantes', fn (Builder $variantes) => $variantes->where('activa', true))
            ->where(fn (Builder $sinCategoriaApagada) => $sinCategoriaApagada
                ->whereNull('categoria_id')
                ->orWhereHas('categoria', fn (Builder $categoria) => $categoria->visiblesEnVitrina()));
    }

    /** Precio más bajo entre las variantes activas. Requiere variantesActivas cargada; no consulta. */
    public function precioDesde(): ?string
    {
        return $this->varianteMasBarata()?->precio;
    }

    /** Precio tachado de la variante más barata, si es mayor que su precio. No consulta. */
    public function precioComparacionDesde(): ?string
    {
        $variante = $this->varianteMasBarata();

        return $variante?->precio_comparacion !== null && bccomp($variante->precio_comparacion, $variante->precio, 2) === 1
            ? $variante->precio_comparacion
            : null;
    }

    /** Si los precios de las variantes activas difieren ("desde Q..."). No consulta. */
    public function tienePreciosDistintos(): bool
    {
        return $this->variantesActivas->pluck('precio')->unique()->count() > 1;
    }

    /**
     * Se compra solo en la tienda: el producto está marcado o su categoría lo
     * exige (armas, municiones). Requiere categoria.padre cargada; no consulta.
     */
    public function seVendeSoloEnTienda(): bool
    {
        return $this->solo_vitrina || ($this->categoria?->exigeSoloVitrina() ?? false);
    }

    /** Ninguna variante activa tiene existencias. No consulta. */
    public function agotado(): bool
    {
        return $this->variantesActivas->every(fn (Variante $variante) => $variante->stock <= 0);
    }

    private function varianteMasBarata(): ?Variante
    {
        return $this->variantesActivas->reduce(
            fn (?Variante $menor, Variante $variante) => $menor === null || bccomp($variante->precio, $menor->precio, 2) === -1 ? $variante : $menor,
        );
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
