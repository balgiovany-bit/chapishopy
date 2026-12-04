<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Combinación concreta de un producto, con su SKU, precio y stock.
 *
 * El stock no es asignable masivamente: solo lo cambia ServicioInventario,
 * con una sentencia atómica y su movimiento en el libro.
 */
class Variante extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'variantes';

    protected $fillable = ['sku', 'precio', 'precio_comparacion', 'costo', 'peso_gramos', 'imagen_public_id', 'huella', 'activa'];

    protected function casts(): array
    {
        return [
            // Cadenas: el dinero se opera con bcmath.
            'precio' => 'decimal:2',
            'precio_comparacion' => 'decimal:2',
            // Interno de la tienda: nunca en la vitrina (CatalogoVitrina elige sus columnas).
            'costo' => 'decimal:2',
            'stock' => 'integer',
            'peso_gramos' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function valores(): BelongsToMany
    {
        return $this->belongsToMany(ValorOpcion::class, 'variante_valores');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoInventario::class)->latest('id');
    }

    /** "Rojo / M". Requiere la relación valores cargada; no consulta. */
    public function descripcion(): string
    {
        if (! $this->relationLoaded('valores') || $this->valores->isEmpty()) {
            return 'Única';
        }

        return $this->valores->sortBy('opcion_id')->pluck('valor')->implode(' / ');
    }
}
