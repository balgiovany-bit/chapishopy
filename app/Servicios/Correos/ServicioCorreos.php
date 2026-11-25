<?php

namespace App\Servicios\Correos;

use App\Enums\TipoCorreo;
use App\Jobs\EnviarCorreoDeTienda;
use App\Mail\AvisoNuevoPedido;
use App\Mail\AvisoPagoTardio;
use App\Mail\DocumentoFiscalEmitido;
use App\Mail\PedidoEnRuta;
use App\Mail\PedidoRecibido;
use App\Mail\RecordatorioCarrito;
use App\Models\Carrito;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Fiscal\RenderizadorFactura;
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
            TipoCorreo::DocumentoFiscal => $this->documento($tienda, $id),
            TipoCorreo::AvisoNuevoPedido => $this->paraTienda($tienda, $id, fn (Pedido $pedido) => new AvisoNuevoPedido($tienda, $pedido, route('panel.pedidos.show', $pedido))),
            TipoCorreo::AvisoPagoTardio => $this->paraTienda($tienda, $id, fn (Pedido $pedido) => new AvisoPagoTardio($tienda, $pedido, route('panel.pedidos.show', $pedido))),
            TipoCorreo::RecordatorioCarrito => $this->recordatorio($tienda, $id),
        };

        if (filled($destinatario) && $correo !== null) {
            Mail::to($destinatario)->send($correo);
        }
    }

    /** @return array{0: ?string, 1: ?Mailable} */
    private function paraComprador(int $pedidoId, \Closure $crear): array
    {
        $pedido = Pedido::with(['items', 'cliente'])->find($pedidoId);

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

    private function enlacePedido(Tienda $tienda, Pedido $pedido): string
    {
        return URL::temporarySignedRoute('vitrina.pedido.show', now()->addDays((int) config('plataforma.dias_enlace_pedido')), [
            'tienda' => $tienda->slug,
            'numero' => $pedido->numero,
        ]);
    }
}
