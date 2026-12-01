<?php

namespace App\Models;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Un dato que la tienda pide a sus productos: «Marca del vehículo», «Material».
 * Origen "rubro" (básico del tipo de tienda) o "propio" (lo agregó el dueño).
 * Borrado lógico: el nombre se libera al borrarlo.
 */
class CampoProducto extends Model
{
    use PerteneceATienda, SoftDeletes;

    public const TIPOS = [
        'texto' => 'Texto',
        'numero' => 'Número',
        'lista' => 'Lista de opciones',
        'si_no' => 'Sí o no',
    ];

    protected $table = 'campos_producto';

    protected $fillable = ['nombre', 'tipo', 'opciones', 'unidad', 'ayuda', 'obligatorio', 'orden'];

    protected function casts(): array
    {
        return [
            'opciones' => 'array',
            'obligatorio' => 'boolean',
            'orden' => 'integer',
        ];
    }

    public function especificaciones(): HasMany
    {
        return $this->hasMany(EspecificacionProducto::class);
    }

    public function esPropio(): bool
    {
        return $this->origen === 'propio';
    }

    public function etiquetaTipo(): string
    {
        return self::TIPOS[$this->tipo] ?? $this->tipo;
    }

    /** El valor guardado como lo lee el comprador: «Sí», «2.5 kg». */
    public function mostrar(string $valor): string
    {
        if ($this->tipo === 'si_no') {
            return $valor === '1' ? 'Sí' : 'No';
        }

        return $this->unidad ? "{$valor} {$this->unidad}" : $valor;
    }
}
