<?php

namespace App\Servicios\Correos;

use App\Enums\AvisoSuscripcion as AvisoSuscripcionEnum;
use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\TipoCorreo;
use App\Jobs\EnviarCorreoDeTienda;
use App\Mail\AvisoContrasenaRestablecida;
use App\Mail\AvisoNuevoPedido;
use App\Mail\AvisoPagoTardio;
use App\Mail\AvisoSuscripcion;
use App\Mail\ComprobanteRechazado;
use App\Mail\DocumentoFiscalEmitido;
use App\Mail\EnlaceCuentaCliente;
use App\Mail\PedidoCancelado;
use App\Mail\PedidoEnRuta;
use App\Mail\PedidoEntregado;
use App\Mail\PedidoListoRetiro;
use App\Mail\PedidoNoEntregado;
use App\Mail\PedidoRecibido;
use App\Mail\ProductoDisponible;
use App\Mail\QuejaRecibida;
use App\Mail\QuejaRespondida;
use App\Mail\RecordatorioCarrito;
use App\Mail\ResumenStockBajo;
use App\Models\AvisoExistencia;
use App\Models\Carrito;
use App\Models\Cliente;
use App\Models\ComprobanteTransferencia;
use App\Models\DocumentoFiscal;
use App\Models\MensajeSoporte;
use App\Models\Pedido;
use App\Models\SolicitudSoporte;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioAvisoStock;
use App\Servicios\Fiscal\RenderizadorFactura;
use App\Servicios\Vitrina\ServicioAvisosExistencia;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

/**
 * Arma y envía los correos de la tienda activa. Se usa solo desde el job
 * EnviarCorreoDeTienda; para pedir un correo se llama a encolar(), que lo
 * despacha cuando la transacción en curso se confirma.
 */
class ServicioCorreos
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly RenderizadorFactura $facturas,
    ) {}

    public static function encolar(TipoCorreo $tipo, int $tiendaId, int $registroId): void
    {
        EnviarCorreoDeTienda::dispatch($tiendaId, $tipo, $registroId)->afterCommit();
    }

    public function enviar(TipoCorreo $tipo, int $id): void
    {
        $tienda = $this->contexto->tienda()->loadMissing('dueno');

        [$destinatario, $correo] = match ($tipo) {
            TipoCorreo::PedidoRecibido => $this->paraComprador($id, fn (Pedido $pedido) => new PedidoRecibido($tienda, $pedido, $this->enlacePedido($tienda, $pedido))),
            TipoCorreo::PedidoEnRuta => $this->paraComprador($id, fn (Pedido $pedido) => new PedidoEnRuta($tienda, $pedido, $this->enlacePedido($tienda, $pedido))),
            TipoCorreo::PedidoListoRetiro => $this->paraComprador($id, fn (Pedido $pedido) => new PedidoListoRetiro($tienda, $pedido, $this->enlacePedido($tienda, $pedido))),
            TipoCorreo::PedidoNoEntregado => $this->paraComprador($id, fn (Pedido $pedido) => new PedidoNoEntregado($tienda, $pedido, $this->enlacePedido($tienda, $pedido))),
            TipoCorreo::PedidoEntregado => $this->paraComprador($id, fn (Pedido $pedido) => new PedidoEntregado($tienda, $pedido, $this->enlacePedido($tienda, $pedido))),
            TipoCorreo::PedidoCancelado => $this->paraComprador($id, fn (Pedido $pedido) => $this->cancelado($tienda, $pedido)),
            TipoCorreo::ComprobanteRechazado => $this->comprobanteRechazado($tienda, $id),
            TipoCorreo::DocumentoFiscal => $this->documento($tienda, $id),
            TipoCorreo::AvisoNuevoPedido => $this->paraTienda($tienda, $id, fn (Pedido $pedido) => new AvisoNuevoPedido($tienda, $pedido, route('panel.pedidos.show', $pedido))),
            TipoCorreo::AvisoPagoTardio => $this->paraTienda($tienda, $id, fn (Pedido $pedido) => new AvisoPagoTardio($tienda, $pedido, route('panel.pedidos.show', $pedido))),
            TipoCorreo::RecordatorioCarrito => $this->recordatorio($tienda, $id),
            TipoCorreo::CuentaVerificar, TipoCorreo::CuentaReclamar, TipoCorreo::CuentaRecuperar => $this->enlaceCuenta($tienda, $tipo, $id),
            TipoCorreo::AvisoSuscripcion => $this->avisoSuscripcion($tienda, $id),
            TipoCorreo::ContrasenaRestablecida => $this->avisoContrasena($tienda, $id),
            TipoCorreo::QuejaRecibida => $this->quejaRecibida($tienda, $id),
            TipoCorreo::QuejaRespondida => $this->quejaRespondida($tienda, $id),
            TipoCorreo::ResumenStockBajo => $this->resumenStockBajo($tienda),
            TipoCorreo::ProductoDisponible => $this->productoDisponible($tienda, $id),
        };

        if (filled($destinatario) && $correo !== null) {
            Mail::to($destinatario)->send($correo);
        }
    }

    /**
     * Al dueño: el aviso marcado en la suscripción (el último que tocó). Si la
     * suscripción ya no es de esta tienda o no tiene aviso, no se envía nada.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function avisoSuscripcion(Tienda $tienda, int $suscripcionId): array
    {
        $suscripcion = Suscripcion::with('plan:id,nombre')->find($suscripcionId);
        $aviso = AvisoSuscripcionEnum::tryFrom((string) $suscripcion?->aviso_enviado);

        if ($suscripcion === null || $suscripcion->tienda_id !== $tienda->id || $aviso === null) {
            return [null, null];
        }

        return [$tienda->dueno?->email, new AvisoSuscripcion($tienda, $suscripcion, $aviso, route('panel.inicio'))];
    }

    /**
     * Al dueño o empleado cuya contraseña restableció soporte. Solo avisa: la
     * contraseña temporal se la entrega el superadministrador por otro medio.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function avisoContrasena(Tienda $tienda, int $usuarioId): array
    {
        $usuario = $tienda->usuarios()->find($usuarioId);

        if ($usuario === null || ! $usuario->tieneContrasenaTemporal()) {
            return [null, null];
        }

        return [$usuario->email, new AvisoContrasenaRestablecida($tienda, $usuario, route('panel.ingresar'))];
    }

    /**
     * El motivo es la nota del último cambio a cancelado, la misma que el
     * comprador ve en su pedido. «Pagado» se lee de los pagos aprobados, no
     * del estado anterior: un pago tardío deja el pedido en revisión.
     */
    private function cancelado(Tienda $tienda, Pedido $pedido): ?PedidoCancelado
    {
        if ($pedido->estado !== EstadoPedido::Cancelado) {
            return null;
        }

        $motivo = $pedido->estados()->where('estado_nuevo', EstadoPedido::Cancelado)->latest('id')->value('nota');
        $pagado = $pedido->pagos()->where('estado', EstadoPago::Aprobado)->exists();

        return new PedidoCancelado($tienda, $pedido, $motivo, $pagado, $this->enlacePedido($tienda, $pedido));
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function comprobanteRechazado(Tienda $tienda, int $comprobanteId): array
    {
        $comprobante = ComprobanteTransferencia::with('pago.pedido.cliente')->find($comprobanteId);
        $pedido = $comprobante?->pago?->pedido;

        if ($pedido === null || blank($comprobante->rechazado_motivo)) {
            return [null, null];
        }

        return [$pedido->cliente?->email, new ComprobanteRechazado($tienda, $pedido, $comprobante->rechazado_motivo, $this->enlacePedido($tienda, $pedido))];
    }

    /**
     * Al comprador que presentó la queja. La solicitud no lleva ámbito de
     * tienda, así que aquí se exige que sea de esta tienda y de comprador.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function quejaRecibida(Tienda $tienda, int $solicitudId): array
    {
        $solicitud = $this->quejaDe($tienda, $solicitudId);

        return $solicitud === null ? [null, null] : [$solicitud->email_contacto, new QuejaRecibida($tienda, $solicitud, $this->enlaceQueja($tienda, $solicitud))];
    }

    /**
     * Al comprador, con la respuesta pública de la tienda o de la plataforma.
     * Una nota interna o un mensaje del propio comprador no se envían nunca.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function quejaRespondida(Tienda $tienda, int $mensajeId): array
    {
        $mensaje = MensajeSoporte::find($mensajeId);
        $solicitud = $mensaje === null ? null : $this->quejaDe($tienda, $mensaje->solicitud_id);

        if ($solicitud === null || $mensaje->interno || $mensaje->autor_tipo === 'comprador') {
            return [null, null];
        }

        return [$solicitud->email_contacto, new QuejaRespondida($tienda, $solicitud, $mensaje, $this->enlaceQueja($tienda, $solicitud))];
    }

    private function quejaDe(Tienda $tienda, int $solicitudId): ?SolicitudSoporte
    {
        return SolicitudSoporte::whereKey($solicitudId)->where('tienda_id', $tienda->id)->where('origen', 'comprador')->first();
    }

    /** Sin caducidad, como el que se muestra al presentarla: es el único acceso del comprador sin cuenta. */
    private function enlaceQueja(Tienda $tienda, SolicitudSoporte $solicitud): string
    {
        return URL::signedRoute('vitrina.quejas.show', ['tienda' => $tienda->slug, 'solicitud' => $solicitud->id]);
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function paraComprador(int $pedidoId, \Closure $crear): array
    {
        $pedido = Pedido::with(['items', 'cliente', 'puntoRetiro'])->find($pedidoId);

        return $pedido === null ? [null, null] : [$pedido->cliente?->email, $crear($pedido)];
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function paraTienda(Tienda $tienda, int $pedidoId, \Closure $crear): array
    {
        $pedido = Pedido::with(['items', 'cliente'])->find($pedidoId);

        return $pedido === null ? [null, null] : [$tienda->dueno?->email, $crear($pedido)];
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function documento(Tienda $tienda, int $documentoId): array
    {
        $documento = DocumentoFiscal::with('pedido.cliente')->find($documentoId);

        if ($documento === null || ! $documento->certificado()) {
            return [null, null];
        }

        return [$documento->pedido->cliente?->email, new DocumentoFiscalEmitido(
            $tienda,
            $documento,
            $this->facturas->pdf($documento),
            $this->facturas->nombreArchivo($documento),
            $this->enlacePedido($tienda, $documento->pedido),
        )];
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function recordatorio(Tienda $tienda, int $carritoId): array
    {
        $carrito = Carrito::with(['items.variante.producto', 'cliente'])->find($carritoId);

        if ($carrito === null || $carrito->cliente === null) {
            return [null, null];
        }

        return [$carrito->cliente->email, new RecordatorioCarrito($tienda, $carrito, route('vitrina.carrito.show', ['tienda' => $tienda->slug]))];
    }

    /**
     * Los enlaces de cuenta se firman aquí, dentro del job: ningún secreto viaja
     * en la cola. El de contraseña lleva la huella de la contraseña actual.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function enlaceCuenta(Tienda $tienda, TipoCorreo $tipo, int $clienteId): array
    {
        $cliente = Cliente::find($clienteId);

        if ($cliente === null) {
            return [null, null];
        }

        $enlace = $tipo === TipoCorreo::CuentaVerificar
            ? URL::temporarySignedRoute('vitrina.cuenta.verificar', now()->addHours(24), [
                'tienda' => $tienda->slug, 'cliente' => $cliente->id, 'huella' => ServicioCuentaCliente::huellaCorreo($cliente),
            ])
            : URL::temporarySignedRoute('vitrina.cuenta.contrasena', now()->addMinutes(60), [
                'tienda' => $tienda->slug, 'cliente' => $cliente->id, 'huella' => ServicioCuentaCliente::huellaContrasena($cliente),
            ]);

        return [$cliente->email, new EnlaceCuentaCliente($tienda, $cliente, $tipo, $enlace)];
    }

    /**
     * Al dueño que lo pidió: las variantes con el mínimo o menos, leídas al
     * enviar. Si ya no hay ninguna (o la tienda apagó el correo), no se envía.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function resumenStockBajo(Tienda $tienda): array
    {
        $avisoStock = app(ServicioAvisoStock::class);
        $variantes = $avisoStock->ajustes()['correo'] ? $avisoStock->conPocoStock(ResumenStockBajo::MAXIMO) : collect();

        if ($variantes->isEmpty()) {
            return [null, null];
        }

        return [$tienda->dueno?->email, new ResumenStockBajo($tienda, $variantes, $avisoStock->minimo(), route('panel.productos.index'))];
    }

    /**
     * Al comprador que pidió «Avísame cuando haya». Si al enviar la variante ya
     * no tiene stock (se vendió en esos minutos), el aviso vuelve a quedar
     * pendiente y no sale nada.
     *
     * @return array{0: ?string, 1: ?Mailable}
     */
    private function productoDisponible(Tienda $tienda, int $avisoId): array
    {
        $aviso = AvisoExistencia::with(['cliente', 'variante.valores', 'variante.producto'])->find($avisoId);
        $variante = $aviso?->variante;

        if ($aviso === null || $aviso->cliente === null || $variante?->producto === null) {
            return [null, null];
        }
        if ($variante->stock <= 0) {
            app(ServicioAvisosExistencia::class)->devolverAPendiente($aviso);

            return [null, null];
        }

        return [$aviso->cliente->email, new ProductoDisponible($tienda, $variante, route('vitrina.producto', ['tienda' => $tienda->slug, 'producto' => $variante->producto->slug]))];
    }

    private function enlacePedido(Tienda $tienda, Pedido $pedido): string
    {
        return URL::temporarySignedRoute('vitrina.pedido.show', now()->addDays((int) config('plataforma.dias_enlace_pedido')), [
            'tienda' => $tienda->slug,
            'numero' => $pedido->numero,
        ]);
    }
}
