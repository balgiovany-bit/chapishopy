<?php

namespace App\Servicios\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Enums\MetodoPago;
use App\Enums\TipoCorreo;
use App\Models\ComprobanteTransferencia;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Correos\ServicioCorreos;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Ciclo del pago de un pedido. El monto sale siempre del total del pedido,
 * calculado en el servidor. Un pago solo se aprueba por la pasarela
 * confirmada contra su API (ProcesadorWebhook) o por el comercio: el
 * comprobante de una transferencia, o el cobro contra entrega.
 */
class ServicioPagos
{
    public function __construct(
        private readonly ServicioMetodosPago $metodos,
        private readonly ProveedoresPasarela $proveedores,
        private readonly ServicioEstadosPedido $estados,
        private readonly AlmacenComprobantes $comprobantes,
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    /**
     * Se llama dentro de la transacción que crea el pedido.
     *
     * @throws ReglaCheckout
     */
    public function crearParaPedido(Pedido $pedido, MetodoPago $metodo): Pago
    {
        if (! $this->metodos->disponible($metodo)) {
            throw new ReglaCheckout('Ese método de pago no está disponible en esta tienda.', 'metodo_pago');
        }

        $pago = new Pago(['metodo' => $metodo]);
        $pago->forceFill(['estado' => EstadoPago::Pendiente, 'monto' => $pedido->total, 'moneda' => 'GTQ']);
        $pago->pedido()->associate($pedido);
        $pago->save();

        return $pago;
    }

    /**
     * Crea el cobro en la pasarela y devuelve la dirección a la que se envía
     * al comprador. Fuera de la transacción del pedido: es una llamada de red.
     *
     * @throws ReglaCheckout
     */
    public function iniciarCobroTarjeta(Pedido $pedido, string $urlRetorno): string
    {
        $anterior = Pago::where('pedido_id', $pedido->id)->where('metodo', MetodoPago::Tarjeta)->latest('id')->first();

        // Tarjeta rechazada: el comprador reintenta con un pago nuevo mientras el pedido siga pendiente.
        $pago = $anterior?->estado === EstadoPago::Rechazado && $pedido->estado === EstadoPedido::Pendiente
            ? $this->crearParaPedido($pedido, MetodoPago::Tarjeta)
            : $this->pagoPendiente($pedido, MetodoPago::Tarjeta);
        $credencial = $this->metodos->credencialDeTarjeta() ?? throw new ReglaCheckout('El pago con tarjeta no está disponible en este momento.', 'metodo_pago');
        $pasarela = $this->proveedores->para($credencial->proveedor) ?? throw new ReglaCheckout('El pago con tarjeta no está disponible en este momento.', 'metodo_pago');

        $cobro = $pasarela->iniciarCobro($credencial, $pago, $urlRetorno);
        $pago->forceFill(['proveedor' => $credencial->proveedor, 'referencia_externa' => $cobro['referencia']])->save();

        return $cobro['url'];
    }

    /**
     * El comprador sube la foto de su comprobante. Fuera de la transacción la
     * subida; si algo falla después, el archivo se borra del almacén.
     *
     * @throws ReglaCheckout
     */
    public function subirComprobante(Pedido $pedido, UploadedFile $archivo): ComprobanteTransferencia
    {
        $pago = $this->pagoPendiente($pedido, MetodoPago::Transferencia);

        if ($pago->comprobantes()->whereNull('validado_at')->whereNull('rechazado_motivo')->exists()) {
            throw new ReglaCheckout('Ya recibimos su comprobante y la tienda lo está revisando.', 'comprobante');
        }

        $publicId = $this->comprobantes->guardar($archivo, $pedido->tienda_id);

        try {
            $comprobante = new ComprobanteTransferencia(['public_id' => $publicId]);
            $comprobante->pago()->associate($pago);
            $comprobante->save();
            $this->notificaciones->comprobantePorValidar($pedido);

            return $comprobante;
        } catch (Throwable $error) {
            $this->comprobantes->eliminar($publicId);

            throw $error;
        }
    }

    /** @throws ReglaCheckout */
    public function validarComprobante(ComprobanteTransferencia $comprobante, User $usuario): void
    {
        DB::transaction(function () use ($comprobante, $usuario) {
            $bloqueado = ComprobanteTransferencia::whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            if (! $bloqueado->enRevision()) {
                throw new ReglaCheckout('Ese comprobante ya fue revisado.', 'comprobante');
            }

            $bloqueado->forceFill(['validado_por' => $usuario->id, 'validado_at' => now()])->save();
            $pago = Pago::with('pedido')->findOrFail($bloqueado->pago_id);
            $this->aprobar($pago, $usuario, 'Transferencia verificada por la tienda.');

            $this->auditoria->registrar(EventoAuditoria::ComprobanteValidado, $bloqueado, ['pedido' => $pago->pedido->numero, 'monto' => $pago->monto]);
        });
    }

    /** @throws ReglaCheckout */
    public function rechazarComprobante(ComprobanteTransferencia $comprobante, User $usuario, string $motivo): void
    {
        DB::transaction(function () use ($comprobante, $usuario, $motivo) {
            $bloqueado = ComprobanteTransferencia::whereKey($comprobante->id)->lockForUpdate()->firstOrFail();

            if (! $bloqueado->enRevision()) {
                throw new ReglaCheckout('Ese comprobante ya fue revisado.', 'comprobante');
            }

            $bloqueado->forceFill(['validado_por' => $usuario->id, 'rechazado_motivo' => $motivo])->save();
            $this->auditoria->registrar(EventoAuditoria::ComprobanteRechazado, $bloqueado, ['motivo' => $motivo]);
            ServicioCorreos::encolar(TipoCorreo::ComprobanteRechazado, $bloqueado->tienda_id, $bloqueado->id);
        });
    }

    /**
     * El comercio marca el pedido como pagado (contra entrega cobrado, o una
     * transferencia que verificó por su cuenta): el pago pendiente se aprueba.
     *
     * @throws ReglaCheckout
     */
    public function marcarPagadoPorComercio(Pedido $pedido, User $usuario, ?string $nota): void
    {
        DB::transaction(function () use ($pedido, $usuario, $nota) {
            $actual = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if (! $actual->estado->puedePasarA(EstadoPedido::Pagado)) {
                throw new ReglaCheckout('Un pedido '.mb_strtolower($actual->estado->etiqueta()).' no puede pasar a pagado.', 'estado');
            }

            $pago = Pago::with('pedido')->where('pedido_id', $pedido->id)->where('estado', EstadoPago::Pendiente)->lockForUpdate()->latest('id')->first();

            if ($pago === null) {
                $this->estados->cambiar($pedido, EstadoPedido::Pagado, $usuario, $nota);

                return;
            }

            $this->aprobar($pago, $usuario, $nota ?: 'Pago registrado por la tienda.');
        });
    }

    /**
     * Aplica la confirmación de la API de la pasarela a un pago con tarjeta ya
     * bloqueado. La usan el webhook y la conciliación, así que los dos exigen
     * lo mismo: estado aprobado y monto y moneda iguales a los del pedido (no
     * a los del aviso). Devuelve el motivo si no se aprobó, o null.
     *
     * @param  array{estado: string, monto: ?string, moneda: ?string}  $confirmacion
     * @param  'webhook'|'conciliacion'  $origen
     */
    public function aprobarSiLaPasarelaConfirma(Pago $pago, array $confirmacion, string $origen, array $payload = []): ?string
    {
        if ($confirmacion['estado'] !== 'aprobado') {
            return 'La pasarela no confirma el pago.';
        }

        if ($confirmacion['moneda'] !== $pago->moneda || $confirmacion['monto'] === null
            || bccomp((string) $confirmacion['monto'], $pago->pedido->total, 2) !== 0) {
            return 'El monto o la moneda no coinciden con el pedido.';
        }

        $nota = $origen === 'webhook' ? 'Pago confirmado por la pasarela.' : 'Pago confirmado al conciliar con la pasarela.';
        $pedidoPagado = $this->aprobar($pago, null, $nota, $payload);
        $this->auditoria->registrar(EventoAuditoria::PagoConfirmado, $pago, ['pedido' => $pago->pedido->numero, 'monto' => $pago->monto, 'origen' => $origen]);

        return $pedidoPagado ? null : 'Pago aprobado sobre un pedido que ya no estaba pendiente: requiere revisión de la tienda.';
    }

    /**
     * Aprueba un pago y, si el pedido seguía pendiente, lo pasa a PAGADO. Si
     * el pedido ya se había cancelado (por vencido o a mano) y su stock se
     * liberó, pasa a REVISION: hay dinero de por medio y lo decide la tienda.
     * En cualquier otro estado el pedido no se toca.
     *
     * @return bool si el pedido quedó pagado
     */
    public function aprobar(Pago $pago, ?User $usuario, string $nota, array $payload = []): bool
    {
        $pago->forceFill([
            'estado' => EstadoPago::Aprobado,
            'confirmado_at' => now(),
            'payload' => $payload ?: $pago->payload,
        ])->save();

        $pedido = Pedido::whereKey($pago->pedido_id)->lockForUpdate()->firstOrFail();

        if ($pedido->estado === EstadoPedido::Pendiente) {
            $this->estados->cambiar($pedido, EstadoPedido::Pagado, $usuario, $nota);

            return true;
        }

        if ($pedido->estado === EstadoPedido::Cancelado) {
            $this->estados->revisarPagoTardio($pedido, $usuario, $nota.' El pago llegó después de que el pedido se canceló y su stock se liberó: '
                .'márquelo pagado para volver a apartarlo y despacharlo, o cancélelo y reembolse al comprador.');
            ServicioCorreos::encolar(TipoCorreo::AvisoPagoTardio, $pedido->tienda_id, $pedido->id);
        }

        return false;
    }

    /** @throws ReglaCheckout */
    private function pagoPendiente(Pedido $pedido, MetodoPago $metodo): Pago
    {
        $pago = Pago::where('pedido_id', $pedido->id)->where('metodo', $metodo)->latest('id')->first();

        if ($pago === null || $pago->estado !== EstadoPago::Pendiente || $pedido->estado !== EstadoPedido::Pendiente) {
            throw new ReglaCheckout('Este pedido ya no tiene un pago pendiente por '.mb_strtolower($metodo->etiqueta()).'.', 'pago');
        }

        return $pago;
    }
}
