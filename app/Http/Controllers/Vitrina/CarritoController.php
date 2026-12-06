<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\CookieCarrito;
use App\Http\Requests\Vitrina\AgregarAlCarritoRequest;
use App\Http\Requests\Vitrina\CambiarCantidadRequest;
use App\Servicios\Excepciones\ReglaCarrito;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Carrito de la vitrina. El token viaja en una cookie persistente (cifrada por
 * Laravel, HttpOnly, SameSite=Lax) y se renueva con cada cambio.
 */
class CarritoController extends Controller
{
    use CookieCarrito;

    public function __construct(
        private readonly ServicioCarrito $carritos,
        private readonly ServicioCuentaCliente $cuentas,
    ) {}

    public function show(Request $request): View
    {
        $carrito = $this->carritos->buscar($this->tokenCarrito($request));

        return view('vitrina.carrito', [
            'resumen' => $this->carritos->resumen($carrito),
            // Comprar exige cuenta: sin sesión se avisa antes de pulsar.
            'conCuenta' => $this->cuentas->actual() !== null,
        ]);
    }

    public function agregar(AgregarAlCarritoRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $token = $this->carritos->agregar($this->tokenCarrito($request), (int) $request->validated('variante_id'), (int) $request->validated('cantidad'));
        } catch (ReglaCarrito $e) {
            return $this->rechazo($request, $e);
        }

        $this->recordarCarrito($token);

        // El carrito de quien inició sesión queda a su nombre (recordatorio de carrito abandonado).
        if ($cliente = $this->cuentas->actual()) {
            $this->carritos->asociarCliente($token, $cliente);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Producto agregado al carrito.',
                'unidades' => $this->carritos->unidades($token),
            ]);
        }

        return redirect()->route('vitrina.carrito.show')->with('exito', 'Producto agregado al carrito.');
    }

    public function actualizar(CambiarCantidadRequest $request, int $item): RedirectResponse|JsonResponse
    {
        try {
            $this->carritos->cambiarCantidad($this->tokenCarrito($request), $item, (int) $request->validated('cantidad'));
        } catch (ReglaCarrito $e) {
            return $this->rechazo($request, $e);
        }

        $this->recordarCarrito($this->tokenCarrito($request));

        return redirect()->route('vitrina.carrito.show')->with('exito', 'Cantidad actualizada.');
    }

    public function quitar(Request $request, int $item): RedirectResponse
    {
        $this->carritos->quitar($this->tokenCarrito($request), $item);

        return redirect()->route('vitrina.carrito.show')->with('exito', 'Producto quitado del carrito.');
    }

    private function rechazo(Request $request, ReglaCarrito $e): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $e->getMessage(), 'errors' => [$e->campo => [$e->getMessage()]]], 422);
        }

        return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
    }
}
