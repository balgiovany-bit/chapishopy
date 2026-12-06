<?php

namespace App\Http\Controllers\Vitrina;

use App\Enums\EstadoPedido;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\CookieCarrito;
use App\Http\Controllers\Vitrina\Concerns\EnlacePedido;
use App\Http\Requests\Vitrina\ResenaRequest;
use App\Http\Requests\Vitrina\SubirComprobanteRequest;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Excepciones\ReglaResena;
use App\Servicios\Fiscal\RenderizadorFactura;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pagos\ServicioPagos;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioResenas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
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
    use CookieCarrito, EnlacePedido;

    public function __construct(
        private readonly ServicioPagos $pagos,
        private readonly ServicioMetodosPago $metodos,
        private readonly RenderizadorFactura $facturas,
        private readonly ServicioResenas $resenas,
        private readonly ContextoTienda $contexto,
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
            'porCalificar' => $this->resenas->porCalificar($pedido),
            'urlResena' => $this->enlacePedido($pedido, 'vitrina.pedido.resena'),
            'urlVolverAComprar' => $pedido->estado === EstadoPedido::Entregado ? $this->enlacePedido($pedido, 'vitrina.pedido.volver-a-comprar') : null,
            'whatsapp' => EnlaceWhatsApp::para($this->contexto->tienda(), "Hola, le escribo por mi pedido #{$pedido->numero}."),
            'notas' => $pedido->notasDeCredito()->where('estado', 'certificado')->get(['id', 'tienda_id', 'pedido_id', 'tipo_dte', 'total', 'fecha_certificacion'])
                ->map(fn (DocumentoFiscal $nota) => [
                    'total' => $nota->total,
                    'fecha' => $nota->fecha_certificacion,
                    'url' => URL::temporarySignedRoute('vitrina.pedido.nota', now()->addDays((int) config('plataforma.dias_enlace_pedido')), ['numero' => $pedido->numero, 'documento' => $nota->id]),
                ]),
        ]);
    }

    /** Reseña de un producto recibido: el enlace firmado del pedido entregado es la prueba de compra. */
    /** Lo de un pedido entregado vuelve al carrito, con el precio y las existencias de hoy. */
    public function volverAComprar(Request $request, int $numero, ServicioCarrito $carritos, ServicioCuentaCliente $cuentas): RedirectResponse
    {
        $pedido = $this->pedido($numero);
        abort_unless($pedido->estado === EstadoPedido::Entregado, 404);

        $resultado = $carritos->volverAComprar($this->tokenCarrito($request), $pedido);
        $this->recordarCarrito($resultado['token']);
        if ($cliente = $cuentas->actual()) {
            $carritos->asociarCliente($resultado['token'], $cliente);
        }

        $avisos = array_map(fn (array $r) => "De {$r['nombre']} solo quedaban {$r['quedan']}.", $resultado['recortados']);
        if ($resultado['omitidos'] !== []) {
            $avisos[] = 'Ya no están disponibles: '.implode(', ', $resultado['omitidos']).'.';
        }
        $redireccion = redirect()->route('vitrina.carrito.show');
        if ($resultado['agregados'] > 0) {
            $redireccion->with('exito', "Los productos de su pedido #{$pedido->numero} están en su carrito.");
        }

        return $avisos === [] ? $redireccion : $redireccion->with('aviso', implode(' ', $avisos));
    }

    public function resenar(ResenaRequest $request, int $numero): RedirectResponse
    {
        $pedido = $this->pedido($numero);

        try {
            $this->resenas->crearDesdePedido($pedido, (int) $request->validated('producto_id'), (int) $request->validated('calificacion'), $request->validated('comentario'));
        } catch (ReglaResena $e) {
            return redirect()->to($this->enlacePedido($pedido))->withErrors(['resena' => $e->getMessage()]);
        }

        return redirect()->to($this->enlacePedido($pedido))->with('exito', 'Gracias por su opinión. La tienda la publicará después de revisarla.');
    }

    /** El PDF de la factura, solo cuando el documento ya está certificado. */
    public function factura(int $numero): Response
    {
        return $this->descarga($this->pedido($numero)->documentoFiscal);
    }

    /** El PDF de una nota de crédito de este pedido (nunca de otro, ni la factura por esta vía). */
    public function notaDeCredito(int $numero, int $documento): Response
    {
        return $this->descarga($this->pedido($numero)->notasDeCredito()->whereKey($documento)->first());
    }

    private function descarga(?DocumentoFiscal $documento): Response
    {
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
