<?php

namespace App\Http\Controllers\Vitrina;

use App\Enums\MetodoEntrega;
use App\Enums\MetodoPago;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\EnlacePedido;
use App\Http\Requests\Vitrina\CheckoutRequest;
use App\Http\Requests\Vitrina\CotizarCheckoutRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Pagos\ServicioPagos;
use App\Servicios\Pedidos\ServicioPedidos;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioPerfilCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Checkout de la vitrina. Los montos que se muestran son informativos: el
 * pedido los recalcula en el servidor al crearse.
 */
class CheckoutController extends Controller
{
    use EnlacePedido;

    public function __construct(
        private readonly ServicioCarrito $carritos,
        private readonly ServicioPedidos $pedidos,
        private readonly ServicioPagos $pagos,
        private readonly ServicioMetodosPago $metodosPago,
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioPerfilCliente $perfil,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $resumen = $this->carritos->resumen($this->carritos->buscar($this->token($request)));

        if ($resumen->estaVacio()) {
            return redirect()->route('vitrina.carrito.show')->with('info', 'Agregue productos a su carrito para comprar.');
        }

        if ($resumen->hayAvisos()) {
            return redirect()->route('vitrina.carrito.show')->with('error', 'Algunos productos de su carrito necesitan atención antes de continuar.');
        }

        $cliente = $this->cuentas->actual();

        // Se muestran los 22 departamentos; los que no tienen tarifa aparecen marcados y no se eligen.
        $conCobertura = TarifaEnvio::where('activa', true)->distinct()->pluck('departamento_id')->flip();

        return view('vitrina.checkout', [
            'resumen' => $resumen,
            // Una llave nueva por carga del formulario: el doble clic reusa la misma.
            'llave' => old('llave_idempotencia', (string) Str::uuid()),
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'conCobertura' => $conCobertura,
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
            'puntos' => PuntoRetiro::where('activo', true)->with('municipio:id,nombre')->orderBy('nombre')->get(),
            'metodos' => MetodoEntrega::cases(),
            'metodosPago' => $this->metodosPago->disponibles(),
            // Comprar exige cuenta: el formulario viene lleno con sus datos (puede cambiarlos, salvo el correo).
            'cliente' => $cliente,
            // Y con su dirección principal, si guardó alguna.
            'direccionGuardada' => $cliente ? $this->perfil->principal($cliente) : null,
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        try {
            // La ruta exige cuenta (cliente.cuenta): el pedido es de quien tiene la sesión.
            $pedido = $this->pedidos->crearDesdeCarrito($this->token($request), $request->datosPedido(), $this->cuentas->actual());
        } catch (ReglaCheckout $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        $enlace = $this->enlacePedido($pedido);

        if ($request->validated('metodo_pago') === MetodoPago::Tarjeta->value) {
            // El comprador escribe su tarjeta en la página de la pasarela, nunca aquí.
            try {
                return redirect()->away($this->pagos->iniciarCobroTarjeta($pedido, $enlace));
            } catch (Throwable $error) {
                report($error);

                return redirect()->to($enlace)->with('error', 'Recibimos su pedido, pero no pudimos abrir la pasarela de pago. Intente pagar desde aquí.');
            }
        }

        return redirect()->to($enlace)->with('exito', '¡Gracias! Recibimos su pedido. Guarde este enlace para consultar su estado.');
    }

    /** Totales en vivo para el formulario. Solo lectura. */
    public function cotizar(CotizarCheckoutRequest $request): JsonResponse
    {
        $resumen = $this->carritos->resumen($this->carritos->buscar($this->token($request)));

        $cotizacion = $this->pedidos->cotizar(
            $resumen->subtotal,
            $request->validated('metodo_entrega'),
            $request->integer('departamento_id') ?: null,
            $request->integer('municipio_id') ?: null,
            $request->integer('punto_retiro_id') ?: null,
            $request->validated('cupon'),
        );

        return response()->json($cotizacion);
    }

    private function token(Request $request): ?string
    {
        $token = $request->cookie($this->carritos->nombreCookie());

        return is_string($token) ? $token : null;
    }
}
