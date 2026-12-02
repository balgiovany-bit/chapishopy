<?php

namespace App\Http\Controllers\Vitrina;

use App\Enums\EstadoApartado;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Vitrina\Concerns\EnlacePedido;
use App\Http\Requests\Vitrina\AvisosClienteRequest;
use App\Http\Requests\Vitrina\ContrasenaClienteRequest;
use App\Http\Requests\Vitrina\IngresoClienteRequest;
use App\Http\Requests\Vitrina\RecuperarClienteRequest;
use App\Http\Requests\Vitrina\RegistroClienteRequest;
use App\Models\Apartado;
use App\Models\Cliente;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Pedido;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\ServicioCarrito;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioPerfilCliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Cuenta del comprador en la tienda de la URL: ingreso, registro, recuperación y "Mis pedidos". */
class CuentaController extends Controller
{
    use EnlacePedido;

    private const OFERTAS_EN_CUENTA = 4;

    private const AVISO_CORREO = 'Si el correo es correcto, le enviamos un enlace. Revise su bandeja de entrada (y la de correo no deseado).';

    public function __construct(
        private readonly ServicioCuentaCliente $cuentas,
        private readonly ServicioCarrito $carritos,
        private readonly CatalogoVitrina $catalogo,
    ) {}

    public function ingresar(Request $request): View
    {
        // Destinos de regreso de una lista cerrada: nunca una URL que venga de la petición.
        $volver = (string) $request->query('volver');
        if ($volver === 'checkout') {
            $request->session()->put('url.intended', route('vitrina.checkout.show'));
        } elseif (preg_match('/^producto:([a-z0-9]+(?:-[a-z0-9]+)*)$/', $volver, $coincidencia) === 1) {
            // Para apartar: vuelve a la ficha. Solo el enlace del producto; la ruta la arma el servidor.
            $request->session()->put('url.intended', route('vitrina.producto', ['producto' => $coincidencia[1]]));
        }

        return view('vitrina.cuenta.ingresar', ['paraComprar' => $this->vieneDelCheckout($request)]);
    }

    public function ingresarStore(IngresoClienteRequest $request): RedirectResponse
    {
        $this->cuentas->ingresar($request->validated('email'), $request->validated('password'), $this->tokenCarrito($request), $request);

        return redirect()->intended(route('vitrina.cuenta.show'));
    }

    public function registro(Request $request): View
    {
        return view('vitrina.cuenta.registro', ['paraComprar' => $this->vieneDelCheckout($request)]);
    }

    public function registroStore(RegistroClienteRequest $request): RedirectResponse
    {
        $nueva = $this->cuentas->registrar([
            'nombre' => $request->validated('nombre'),
            'email' => $request->validated('email'),
            'password' => $request->validated('password'),
            'acepta_marketing' => $request->boolean('acepta_marketing'),
        ], $this->tokenCarrito($request), $request);

        if ($nueva) {
            // Vuelve a donde iba (el checkout, si venía de comprar).
            return redirect()->intended(route('vitrina.cuenta.show'))
                ->with('exito', 'Su cuenta está lista. Le enviamos un correo para confirmarlo: hágalo para poder volver a entrar otro día.');
        }

        // Si el correo ya tenía cuenta no se revela: se le manda el enlace.
        return redirect()->route('vitrina.cuenta.ingresar')->with('exito', self::AVISO_CORREO);
    }

    /** Si al ingresar vuelve al checkout: la pantalla lo explica. */
    private function vieneDelCheckout(Request $request): bool
    {
        return $request->session()->get('url.intended') === route('vitrina.checkout.show');
    }

    private function tokenCarrito(Request $request): ?string
    {
        $token = $request->cookie($this->carritos->nombreCookie());

        return is_string($token) ? $token : null;
    }

    public function recuperar(): View
    {
        return view('vitrina.cuenta.recuperar');
    }

    public function recuperarStore(RecuperarClienteRequest $request): RedirectResponse
    {
        $this->cuentas->solicitarRecuperacion($request->validated('email'));

        return redirect()->route('vitrina.cuenta.ingresar')->with('exito', self::AVISO_CORREO);
    }

    public function verificar(Cliente $cliente, string $huella): RedirectResponse
    {
        abort_unless($this->cuentas->verificar($cliente, $huella), 403);

        return redirect()->route('vitrina.cuenta.show')->with('exito', 'Correo confirmado. Ya puede ingresar a su cuenta.');
    }

    public function contrasena(Request $request, Cliente $cliente, string $huella): View
    {
        abort_unless($this->cuentas->enlaceVigente($cliente, $huella), 403);

        return view('vitrina.cuenta.contrasena', ['accion' => $request->fullUrl(), 'cliente' => $cliente]);
    }

    public function contrasenaStore(ContrasenaClienteRequest $request, Cliente $cliente, string $huella): RedirectResponse
    {
        // De un solo uso: la huella sale de la contraseña actual, que ahora cambia.
        abort_unless($this->cuentas->enlaceVigente($cliente, $huella), 403);

        $this->cuentas->restablecer($cliente, $request->validated('password'), $request);

        return redirect()->route('vitrina.cuenta.ingresar')->with('exito', 'Contraseña guardada. Ya puede ingresar.');
    }

    public function show(): View
    {
        $cliente = $this->cuentas->actual();

        $pedidos = Pedido::where('cliente_id', $cliente->id)
            ->latest('id')
            ->get(['id', 'tienda_id', 'cliente_id', 'numero', 'estado', 'total', 'courier', 'guia_envio', 'created_at'])
            ->map(fn (Pedido $pedido) => ['pedido' => $pedido, 'enlace' => $this->enlacePedido($pedido)]);

        return view('vitrina.cuenta.show', [
            'cliente' => $cliente,
            'pedidos' => $pedidos,
            'direcciones' => $cliente->direcciones()
                ->with(['departamento:id,nombre', 'municipio:id,nombre'])
                ->orderByDesc('es_principal')->orderBy('id')
                ->get(['id', 'tienda_id', 'cliente_id', 'nombre_contacto', 'telefono', 'departamento_id', 'municipio_id', 'direccion', 'referencia', 'latitud', 'longitud', 'es_principal']),
            'maximoDirecciones' => ServicioPerfilCliente::MAXIMO_DIRECCIONES,
            // Lo que la tienda tiene rebajado ahora (precio anterior mayor que el actual).
            'ofertas' => $this->catalogo->paraSeccion('ofertas', null, [], self::OFERTAS_EN_CUENTA),
            // Lo apartado para recoger en la tienda: los activos primero.
            'apartados' => Apartado::where('cliente_id', $cliente->id)
                ->with('puntoRetiro:id,tienda_id,nombre,direccion,horario')
                ->latest('id')->limit(20)->get()
                ->sortBy(fn (Apartado $apartado) => $apartado->estado === EstadoApartado::Activo ? 0 : 1)->values(),
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
        ]);
    }

    /** Vuelve a mandar el enlace para confirmar el correo de la cuenta con sesión. */
    public function reenviarConfirmacion(): RedirectResponse
    {
        $this->cuentas->reenviarConfirmacion($this->cuentas->actual());

        return back()->with('exito', 'Le enviamos de nuevo el enlace. Revise su bandeja de entrada (y la de correo no deseado).');
    }

    public function avisos(AvisosClienteRequest $request): RedirectResponse
    {
        $this->cuentas->cambiarAvisos($this->cuentas->actual(), $request->boolean('acepta_marketing'));

        return back()->with('exito', 'Preferencia guardada.');
    }

    public function salir(Request $request): RedirectResponse
    {
        $this->cuentas->cerrarSesion($request);

        return redirect()->route('vitrina.portada');
    }
}
