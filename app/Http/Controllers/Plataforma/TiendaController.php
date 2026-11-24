<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EstadoTienda;
use App\Http\Controllers\Controller;
use App\Http\Requests\Plataforma\CambiarEstadoTiendaRequest;
use App\Http\Requests\Plataforma\CrearTiendaRequest;
use App\Http\Requests\Plataforma\FiltrarListadoRequest;
use App\Models\Plan;
use App\Models\Tienda;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TiendaController extends Controller
{
    public function __construct(private readonly ServicioTiendas $tiendas) {}

    public function index(FiltrarListadoRequest $request): View
    {
        $filtros = $request->validated();

        $tiendas = Tienda::query()
            ->select(['id', 'nombre', 'slug', 'estado', 'correo_contacto', 'created_at'])
            ->with(['suscripcionVigente.plan:id,nombre', 'dueno:id,tienda_id,nombre,email,rol'])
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
        return view('plataforma.tiendas.create', [
            'planes' => Plan::where('activo', true)->orderBy('precio_mensual')->get(['id', 'nombre', 'precio_mensual']),
        ]);
    }

    public function store(CrearTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->tiendas->crearDesdePlataforma($request->validated());

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', 'Tienda creada. El dueño recibirá un correo para definir su contraseña.');
    }

    public function show(Tienda $tienda): View
    {
        $tienda->load([
            'suscripcionVigente.plan',
            'usuarios' => fn ($q) => $q->select(['id', 'tienda_id', 'nombre', 'email', 'rol', 'activo', 'ultimo_acceso_en', 'dos_factores_confirmado_en'])->orderBy('rol')->orderBy('nombre'),
            'impersonaciones' => fn ($q) => $q->with('administrador:id,nombre')->latest('id')->limit(10),
        ]);

        return view('plataforma.tiendas.show', ['tienda' => $tienda, 'estados' => EstadoTienda::cases()]);
    }

    public function cambiarEstado(CambiarEstadoTiendaRequest $request, Tienda $tienda): RedirectResponse
    {
        $estado = EstadoTienda::from($request->validated('estado'));
        $this->tiendas->cambiarEstado($tienda, $estado, $request->validated('motivo'));

        return redirect()->route('plataforma.tiendas.show', $tienda)
            ->with('exito', "La tienda quedó {$estado->etiqueta()}.");
    }
}
