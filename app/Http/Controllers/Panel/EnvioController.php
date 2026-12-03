<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarPuntoRetiroRequest;
use App\Http\Requests\Panel\GuardarTarifaRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pedidos\ServicioEnvios;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Tarifas de envío por zona y puntos de retiro de la tienda activa. */
class EnvioController extends Controller
{
    public function __construct(private readonly ServicioEnvios $envios) {}

    public function index(): View
    {
        return view('panel.envios.index', [
            'tarifas' => TarifaEnvio::with(['departamento:id,nombre', 'municipio:id,nombre'])
                ->orderBy('departamento_id')->orderBy('municipio_clave')->get(),
            'puntos' => PuntoRetiro::with('municipio:id,nombre')->orderBy('nombre')->get(),
        ] + $this->ubicaciones());
    }

    public function guardarTarifa(GuardarTarifaRequest $request): RedirectResponse
    {
        return $this->guardar(fn () => $this->envios->guardarTarifa(null, $request->validated()), 'Tarifa creada.');
    }

    public function editarTarifa(TarifaEnvio $tarifa): View
    {
        return view('panel.envios.tarifa', ['tarifa' => $tarifa] + $this->ubicaciones());
    }

    public function actualizarTarifa(GuardarTarifaRequest $request, TarifaEnvio $tarifa): RedirectResponse
    {
        return $this->guardar(fn () => $this->envios->guardarTarifa($tarifa, $request->validated()), 'Tarifa actualizada.');
    }

    public function crearPunto(): View
    {
        return view('panel.envios.punto', ['punto' => new PuntoRetiro(['activo' => true])] + $this->ubicaciones());
    }

    public function guardarPunto(GuardarPuntoRetiroRequest $request): RedirectResponse
    {
        return $this->guardar(fn () => $this->envios->guardarPunto(null, $request->validated()), 'Tienda física agregada.', aMiTienda: true);
    }

    public function editarPunto(PuntoRetiro $punto): View
    {
        return view('panel.envios.punto', ['punto' => $punto] + $this->ubicaciones());
    }

    public function actualizarPunto(GuardarPuntoRetiroRequest $request, PuntoRetiro $punto): RedirectResponse
    {
        return $this->guardar(fn () => $this->envios->guardarPunto($punto, $request->validated()), 'Tienda física actualizada.', aMiTienda: true);
    }

    private function guardar(callable $operacion, string $exito, bool $aMiTienda = false): RedirectResponse
    {
        try {
            $operacion();
        } catch (ReglaCheckout $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        // Las tiendas físicas se administran en «Mi tienda», junto a la ubicación principal.
        return ($aMiTienda ? redirect()->to(route('panel.tienda.edit').'#tiendas-fisicas') : redirect()->route('panel.envios.index'))
            ->with('exito', $exito);
    }

    /** @return array{departamentos: Collection, municipios: Collection} */
    private function ubicaciones(): array
    {
        return [
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
        ];
    }
}
