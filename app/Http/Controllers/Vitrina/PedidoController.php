<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\EnlacePedido;
use App\Http\Requests\Vitrina\SubirComprobanteRequest;
use App\Models\Pedido;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pagos\ServicioPagos;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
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
    ) {}

    public function show(int $numero): View
    {
        $pedido = $this->pedido($numero)->load(['items', 'estados', 'puntoRetiro', 'municipio:id,nombre', 'departamento:id,nombre', 'pagos.comprobantes']);

        return view('vitrina.pedido', [
            'pedido' => $pedido,
            'pago' => $pedido->pagos->last(),
            'instrucciones' => $this->metodos->instruccionesTransferencia(),
            'urlComprobante' => $this->enlacePedido($pedido, 'vitrina.pedido.comprobante'),
            'urlPagar' => $this->enlacePedido($pedido, 'vitrina.pedido.pagar'),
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
