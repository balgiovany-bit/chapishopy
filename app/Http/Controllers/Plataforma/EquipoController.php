<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\RolPlataforma;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\ContrasenaMiembroRequest;
use App\Http\Requests\Plataforma\EstadoMiembroRequest;
use App\Http\Requests\Plataforma\MiembroEquipoRequest;
use App\Models\AdministradorPlataforma;
use App\Servicios\Plataforma\ServicioEquipoPlataforma;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Equipo de la plataforma. Solo el superadministrador llega aquí (Gate plataforma.equipo). */
class EquipoController extends Controller
{
    public function __construct(private readonly ServicioEquipoPlataforma $equipo) {}

    public function index(): View
    {
        return view('plataforma.equipo.index', [
            'miembros' => AdministradorPlataforma::orderByDesc('activo')->orderBy('nombre')
                ->get(['id', 'nombre', 'email', 'rol', 'activo', 'ultimo_acceso_at', 'dos_factores_confirmado_at', 'created_at']),
            'roles' => RolPlataforma::cases(),
        ]);
    }

    public function create(): View
    {
        return view('plataforma.equipo.create', ['roles' => RolPlataforma::cases()]);
    }

    public function store(MiembroEquipoRequest $request): RedirectResponse
    {
        $miembro = $this->equipo->crear($request->validated());

        return redirect()->route('plataforma.equipo.index')
            ->with('exito', "{$miembro->nombre} ya es parte del equipo. Entréguele su contraseña temporal por un medio seguro; al ingresar activará su doble factor.");
    }

    public function edit(AdministradorPlataforma $administrador): View
    {
        return view('plataforma.equipo.edit', ['miembro' => $administrador, 'roles' => RolPlataforma::cases()]);
    }

    public function update(MiembroEquipoRequest $request, AdministradorPlataforma $administrador): RedirectResponse
    {
        $this->equipo->actualizar($administrador, $request->safe()->only(['nombre', 'rol']), $request->user('plataforma'));

        return redirect()->route('plataforma.equipo.index')->with('exito', 'Cambios guardados.');
    }

    public function cambiarEstado(EstadoMiembroRequest $request, AdministradorPlataforma $administrador): RedirectResponse
    {
        $activo = (bool) $request->validated('activo');
        $this->equipo->cambiarEstado($administrador, $activo, $request->user('plataforma'));

        return redirect()->route('plataforma.equipo.index')
            ->with('exito', $activo ? "{$administrador->nombre} puede volver a ingresar." : "{$administrador->nombre} ya no puede ingresar.");
    }

    public function restablecerContrasena(ContrasenaMiembroRequest $request, AdministradorPlataforma $administrador): RedirectResponse
    {
        $this->equipo->restablecerContrasena($administrador, $request->validated('password'));

        return redirect()->route('plataforma.equipo.edit', $administrador)
            ->with('exito', 'Contraseña temporal asignada. Al ingresar deberá configurar de nuevo su doble factor.');
    }
}
