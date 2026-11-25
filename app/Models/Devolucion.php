<?php

namespace App\Models;

use App\Enums\EstadoDevolucion;
use App\Enums\MetodoReembolso;
use App\Multitienda\PerteneceATienda;
use App\Servicios\Dinero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Devolución de un pedido entregado. La crea y la mueve ServicioDevoluciones. */
class Devolucion extends Model
{
    use PerteneceATienda;

    protected $table = 'devoluciones';

    protected $fillable = ['motivo', 'monto_envio'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoDevolucion::class,
            'metodo_reembolso' => MetodoReembolso::class,
            'numero' => 'integer',
            'monto_envio' => 'decimal:2',
            'monto_reembolsado' => 'decimal:2',
        ];
    }

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(DevolucionItem::class)->orderBy('id');
    }

    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizada_por');
    }

    public function notaDeCredito(): HasOne
    {
        return $this->hasOne(DocumentoFiscal::class);
    }

    /** Monto acreditado: renglones más el envío, si se devolvió. Requiere los renglones cargados. */
    public function total(): string
    {
        return Dinero::sumar($this->monto_envio, ...$this->items->pluck('monto')->all());
    }
}
