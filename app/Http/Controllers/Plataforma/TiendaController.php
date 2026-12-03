<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\CambiarEstadoTiendaRequest;
use App\Http\Requests\Plataforma\CambiarSuscripcionRequest;
use App\Http\Requests\Plataforma\CrearTiendaRequest;
use App\Http\Requests\Plataforma\FiltrarListadoRequest;
use App\Http\Requests\Plataforma\ReiniciarDosFactoresRequest;
use App\Http\Requests\Plataforma\RestablecerContrasenaUsuarioRequest;
use App\Models\Plan;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Las tiendas como clientes de la plataforma. Sin impersonar, el administrador
 * ve los datos de la cuenta (contacto, plan, estado) y agregados, nunca filas
 * operativas del comercio.
 */
class TiendaController extends Controller
{
    public function __construct(
        private readonly ServicioTiendas $tiendas,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    public function index(FiltrarListadoRequest $request): View
    {
        $filtros = $request->validated();

        $tiendas = Tienda::query()
            ->select(['id', 'nombre', 'slug', 'estado', 'regimen_fiscal', 'email', 'created_at'])
            ->with(['suscripcionVigente.plan:id,nombre', 'dueno:id,tienda_id,name,email,rol'])
            ->withCount('usuarios')
            ->when($filtros['buscar'] ?? null, function ($consulta, string $texto) {
                $consulta->where(fn ($q) => $q->where('nombre', 'like', "%{$texto}%")->orWhere('slug', 'like', "%{$texto}%"));
            })
            ->when($filtros['estado'] ?? null, fn ($consulta, string $estado) => $consulta->where('estado', $estado))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('plataforma.tiendas.index', [
            'tiendas' => $tiendas,
            'filtros' => $filtros,
            'estados' => EstadoTienda::cases(),
        ]);
    }

    public function create(): View
    {
        return view('plataforma.tiendas.create', ['planes' => $this->planesDisponibles()]);
    }

    public function store(CrearTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->tiendas->crearDesdePlataforma($request->validated());

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', 'Tienda creada en borrador. El dueño recibirá un correo para definir su contraseña.');
    }

    public function show(Tienda $tienda): View
    {
        $tienda->load([
            'suscripcionVigente.plan',
            'dueno:id,tienda_id,name,email,rol,ultimo_acceso_at,dos_factores_confirmado_at,invitacion_aceptada_at',
            // Solo datos de la cuenta, para el rescate de contraseña.
            'usuarios' => fn ($q) => $q->select(['id', 'tienda_id', 'name', 'email', 'rol', 'activo', 'contrasena_temporal_at'])->orderBy('id'),
            'departamento:id,nombre',
            'municipio:id,nombre',
            'suscripciones' => fn ($q) => $q->with('plan:id,nombre')->latest('id')->limit(6),
            'impersonaciones' => fn ($q) => $q->with('administrador:id,nombre')->latest('id')->limit(10),
        ]);

        return view('plataforma.tiendas.show', [
            'tienda' => $tienda,
            'empleadosActivos' => $this->limites->empleadosActivos($tienda),
            'planes' => $this->planesDisponibles(),
            'estadosSuscripcion' => EstadoSuscripcion::cases(),
        ]);
    }

    public function cambiarEstado(CambiarEstadoTiendaRequest $request, Tienda $tienda): RedirectResponse
    {
        $estado = EstadoTienda::from($request->validated('estado'));
        $this->tiendas->cambiarEstado($tienda, $estado, $request->validated('motivo'));

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', "La tienda quedó {$estado->etiqueta()}.");
    }

    public function cambiarSuscripcion(CambiarSuscripcionRequest $request, Tienda $tienda): RedirectResponse
    {
        $this->tiendas->cambiarSuscripcion(
            $tienda,
            Plan::findOrFail($request->validated('plan_id')),
            EstadoSuscripcion::from($request->validated('estado')),
            $request->validated('motivo'),
        );

        return redirect()->route('plataforma.tiendas.show', $tienda)->with('exito', 'Suscripción actualizada.');
    }

    /** Para el dueño que perdió el teléfono y sus códigos de recuperación. */
    public function reiniciarDosFactores(ReiniciarDosFactoresRequest $request, Tienda $tienda, ServicioSeguridadCuenta $seguridad): RedirectResponse
    {
        $dueno = $tienda->dueno()->firstOrFail();
        $seguridad->reiniciarDosFactoresPorSoporte($dueno, $request->user('plataforma'), $request->validated('motivo'));

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', "Doble factor de {$dueno->email} reiniciado. Al ingresar con su contraseña lo configurará de nuevo.");
    }

    /** Para el dueño o empleado que tampoco puede recuperar su contraseña por correo. */
    public function restablecerContrasena(RestablecerContrasenaUsuarioRequest $request, Tienda $tienda, User $usuario, ServicioSeguridadCuenta $seguridad): RedirectResponse
    {
        $seguridad->restablecerPorSoporte($usuario, $request->user('plataforma'), $request->validated('motivo'), $request->validated('password'));

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', "Contraseña temporal puesta a {$usuario->email}. Désela por teléfono: al entrar deberá cambiarla.");
    }

    private function planesDisponibles()
    {
        return Plan::where('activo', true)->orderBy('orden')->get(['id', 'nombre', 'precio_mensual']);
    }
}
