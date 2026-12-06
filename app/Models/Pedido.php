<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MetodoEntrega;
use App\Enums\MetodoPago;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Builder;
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
        'metodo_entrega', 'direccion_entrega', 'referencia_entrega', 'latitud_entrega', 'longitud_entrega',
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
        // Una cuenta cerrada sigue apareciendo, como «Cuenta cerrada».
        return $this->belongsTo(Cliente::class)->withTrashed();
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

    /**
     * Pedidos que la tienda ya cobró: los de un estado pagado, menos los de
     * contra entrega que todavía no se entregan (su pago sigue pendiente).
     *
     * @param  Builder<Pedido>  $consulta
     */
    public function scopeCobrados(Builder $consulta): void
    {
        $consulta->whereIn('estado', array_values(array_filter(EstadoPedido::cases(), fn (EstadoPedido $estado) => $estado->fuePagado())))
            ->whereDoesntHave('pagos', fn (Builder $pagos) => $pagos->where('metodo', MetodoPago::ContraEntrega)->where('estado', EstadoPago::Pendiente));
    }

    /**
     * Los filtros del listado del panel (ya validados): estado, y número
     * («#12» o «12») o nombre o correo del cliente. Los usa también la
     * exportación, para que el archivo traiga lo mismo que la pantalla.
     *
     * @param  Builder<Pedido>  $consulta
     * @param  array{estado?: ?string, buscar?: ?string}  $filtros
     */
    public function scopeFiltrados(Builder $consulta, array $filtros): void
    {
        $buscar = $filtros['buscar'] ?? null;

        $consulta
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($buscar, fn ($q) => ctype_digit(ltrim((string) $buscar, '#'))
                ? $q->where('numero', (int) ltrim((string) $buscar, '#'))
                : $q->whereHas('cliente', fn ($cliente) => $cliente->where('nombre', 'like', '%'.$buscar.'%')->orWhere('email', 'like', '%'.$buscar.'%')));
    }

    /**
     * Código de seis cifras que el comprador muestra al recoger en tienda.
     * Se deriva del pedido con la llave de la aplicación: no se guarda, no se
     * adivina con el número de pedido y es siempre el mismo para ese pedido.
     */
    public function codigoRetiro(): string
    {
        $huella = hash_hmac('sha256', 'retiro|'.$this->tienda_id.'|'.$this->id.'|'.$this->numero, (string) config('app.key'));

        return str_pad((string) (hexdec(substr($huella, 0, 12)) % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
