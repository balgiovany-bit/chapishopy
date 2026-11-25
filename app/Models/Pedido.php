<?php

namespace App\Models;

use App\Enums\EstadoPedido;
use App\Enums\MetodoEntrega;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Pedido de un comprador. Los montos los calcula ServicioPedidos en el
 * servidor y no son asignables masivamente; el estado solo lo cambia
 * ServicioEstadosPedido, que valida la transición y deja su rastro.
 */
class Pedido extends Model
{
    use PerteneceATienda, SoftDeletes;

    protected $table = 'pedidos';

    protected $fillable = [
        'metodo_entrega', 'direccion_entrega', 'referencia_entrega',
        'nombre_facturacion', 'nit_facturacion', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'estado' => EstadoPedido::class,
            'metodo_entrega' => MetodoEntrega::class,
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'costo_envio' => 'decimal:2',
            'total' => 'decimal:2',
            'comision_plataforma' => 'decimal:2',
            'stock_liberado_at' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PedidoItem::class)->orderBy('id');
    }

    public function estados(): HasMany
    {
        return $this->hasMany(PedidoEstado::class)->orderBy('id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderBy('id');
    }

    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class)->orderBy('id');
    }

    /** Notas de crédito (NCRE) del pedido: por devoluciones o por cancelación. */
    public function notasDeCredito(): HasMany
    {
        return $this->hasMany(DocumentoFiscal::class)->where('tipo_dte', 'NCRE')->orderBy('id');
    }

    /** La factura del pedido (FACT o FPEQ); las notas de crédito no son principales. */
    public function documentoFiscal(): HasOne
    {
        return $this->hasOne(DocumentoFiscal::class)->where('principal', 1);
    }

    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }

    public function puntoRetiro(): BelongsTo
    {
        return $this->belongsTo(PuntoRetiro::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function municipio(): BelongsTo
    {
        return $this->belongsTo(Municipio::class);
    }
}
