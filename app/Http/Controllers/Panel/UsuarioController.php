<?php

namespace App\Http\Controllers\Panel;

use App\Enums\RolUsuario;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarUsuarioRequest;
use App\Http\Requests\Panel\GuardarUsuarioRequest;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Panel\ServicioUsuarios;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cuentas del equipo de la tienda. Los listados salen de la relación de la
 * tienda activa; el acceso a una cuenta concreta lo decide UserPolicy.
 */
class UsuarioController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioUsuarios $usuarios,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    public function index(): View
    {
        $tienda = $this->contexto->tienda();

        return view('panel.usuarios.index', [
            'usuarios' => $tienda->usuarios()
                ->select(['id', 'tienda_id', 'name', 'email', 'rol', 'activo', 'ultimo_acceso_at', 'dos_factores_confirmado_at', 'invitacion_aceptada_at'])
                ->orderBy('name')
                ->paginate(15),
            'limite' => $this->limites->planDe($tienda)?->limite_empleados,
            'empleadosActivos' => $this->limites->empleadosActivos($tienda),
        ]);
    }

    public function create(): View
    {
        return view('panel.usuarios.create', ['roles' => RolUsuario::asignables()]);
    }

    public function store(GuardarUsuarioRequest $request): RedirectResponse
    {
        try {
            $usuario = $this->usuarios->crear($this->contexto->tienda(), $request->user(), $request->validated());
        } catch (LimitePlanExcedido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.usuarios.index')
            ->with('exito', "Invitamos a {$usuario->name}. Le llegará un correo para definir su contraseña.");
    }

    public function edit(User $usuario): View
    {
        return view('panel.usuarios.edit', ['usuario' => $usuario, 'roles' => RolUsuario::asignables()]);
    }

    public function update(ActualizarUsuarioRequest $request, User $usuario): RedirectResponse
    {
        try {
            $this->usuarios->actualizar($usuario, $request->safe()->only(['nombre', 'rol', 'activo']));
        } catch (LimitePlanExcedido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.usuarios.index')->with('exito', 'Cambios guardados.');
    }
}
