<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\EnlacePedido;
use App\Http\Requests\Vitrina\SubirComprobanteRequest;
use App\Models\Pedido;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Fiscal\RenderizadorFactura;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pagos\ServicioPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * El comprador consulta su pedido, sube su comprobante o reintenta el pago con
 * enlaces firmados y con caducidad (middleware "signed"): nadie recorre pedidos
 * ajenos cambiando el número. El pedido se busca dentro de la tienda de la URL.
 */
class PedidoController extends Controller
{
    use EnlacePedido;

    public function __construct(
        private readonly ServicioPagos $pagos,
        private readonly ServicioMetodosPago $metodos,
        private readonly RenderizadorFactura $facturas,
    ) {}

    public function show(int $numero): View
    {
        $pedido = $this->pedido($numero)->load(['items', 'estados', 'puntoRetiro', 'municipio:id,nombre', 'departamento:id,nombre', 'pagos.comprobantes', 'documentoFiscal:id,tienda_id,pedido_id,principal,tipo_dte,estado']);

        return view('vitrina.pedido', [
            'pedido' => $pedido,
            'pago' => $pedido->pagos->last(),
            'instrucciones' => $this->metodos->instruccionesTransferencia(),
            'urlComprobante' => $this->enlacePedido($pedido, 'vitrina.pedido.comprobante'),
            'urlPagar' => $this->enlacePedido($pedido, 'vitrina.pedido.pagar'),
            'urlFactura' => $pedido->documentoFiscal?->certificado() ? $this->enlacePedido($pedido, 'vitrina.pedido.factura') : null,
        ]);
    }

    /** El PDF de la factura, solo cuando el documento ya está certificado. */
    public function factura(int $numero): Response
    {
        $documento = $this->pedido($numero)->documentoFiscal;

        abort_unless($documento?->certificado(), 404);

        return response($this->facturas->pdf($documento), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->facturas->nombreArchivo($documento).'"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function subirComprobante(SubirComprobanteRequest $request, int $numero): RedirectResponse
    {
        $pedido = $this->pedido($numero);

        try {
            $this->pagos->subirComprobante($pedido, $request->file('comprobante'));
        } catch (ReglaCheckout $e) {
            return redirect()->to($this->enlacePedido($pedido))->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->to($this->enlacePedido($pedido))->with('exito', 'Recibimos su comprobante. La tienda lo revisará y le confirmará el pago.');
    }

    /** Reintentar el pago con tarjeta (por ejemplo, después de un rechazo). */
    public function pagarConTarjeta(int $numero): RedirectResponse
    {
        $pedido = $this->pedido($numero);
        $enlace = $this->enlacePedido($pedido);

        try {
            return redirect()->away($this->pagos->iniciarCobroTarjeta($pedido, $enlace));
        } catch (ReglaCheckout $e) {
            return redirect()->to($enlace)->withErrors([$e->campo => $e->getMessage()]);
        } catch (Throwable $error) {
            report($error);

            return redirect()->to($enlace)->with('error', 'No pudimos abrir la pasarela de pago. Intente de nuevo en unos minutos.');
        }
    }

    private function pedido(int $numero): Pedido
    {
        return Pedido::where('numero', $numero)->firstOrFail();
    }
}
