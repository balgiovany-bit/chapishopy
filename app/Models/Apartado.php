<?php

namespace App\Models;

use App\Enums\EstadoApartado;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unidades apartadas por un comprador para pagar y recoger en una sucursal.
 * Nombre, SKU y precio se congelan al apartar. Todo lo demás lo fija
 * ServicioApartados con forceFill: nada viene del formulario.
 */
class Apartado extends Model
{
    use PerteneceATienda;

    protected $table = 'apartados';

    /** Lo único que podría venir de un formulario; el resto lo fija el servicio. */
    protected $fillable = ['cantidad'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoApartado::class,
            'precio_unitario' => 'decimal:2',
            'cantidad' => 'integer',
            'numero' => 'integer',
            'vence_at' => 'datetime',
            'cerrado_at' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function variante(): BelongsTo
    {
        return $this->belongsTo(Variante::class)->withTrashed();
    }

    public function puntoRetiro(): BelongsTo
    {
        return $this->belongsTo(PuntoRetiro::class);
    }

    /** Total informativo: se paga en la tienda. */
    public function total(): string
    {
        return bcmul((string) $this->precio_unitario, (string) $this->cantidad, 2);
    }

    /**
     * Código de seis dígitos que el comprador muestra en la sucursal. Se deriva
     * con HMAC de la llave de la aplicación (no se guarda), como el de retiro.
     */
    public function codigo(): string
    {
        $huella = hash_hmac('sha256', 'apartado|'.$this->tienda_id.'|'.$this->id.'|'.$this->numero, (string) config('app.key'));

        return str_pad((string) (hexdec(substr($huella, 0, 12)) % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
