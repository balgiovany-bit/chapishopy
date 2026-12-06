<?php

namespace App\Http\Controllers\Panel;

use App\Enums\FuncionPlan;
use App\Enums\RegimenFiscal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\ActualizarTiendaRequest;
use App\Http\Requests\Panel\CambiarEnlaceTiendaRequest;
use App\Http\Requests\Panel\CambiarPaginaUbicacionesRequest;
use App\Http\Requests\Panel\GuardarAvisoStockRequest;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\PuntoRetiro;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioAvisoStock;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Fiscal\FrasesFel;
use App\Servicios\Fiscal\ServicioDatosFiscales;
use App\Servicios\Panel\ServicioDesbloqueo;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\UbicacionesVitrina;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Datos generales y fiscales de la tienda activa. Nunca recibe un id de tienda. */
class TiendaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioTiendas $tiendas,
        private readonly ServicioDatosFiscales $datosFiscales,
    ) {}

    public function edit(ServicioLimitesPlan $limites, ServicioApariencia $apariencia, ServicioDesbloqueo $desbloqueo, UbicacionesVitrina $ubicaciones, ServicioAvisoStock $avisoStock): View
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        return view('panel.tienda.edit', [
            'tienda' => $tienda,
            'regimenes' => RegimenFiscal::cases(),
            'avisoStock' => $avisoStock->ajustes(),
            'escenariosIsr' => FrasesFel::ESCENARIOS_ISR,
            'escenarioIsr' => $this->datosFiscales->escenarioIsr(),
            'departamentos' => Departamento::orderBy('codigo')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
            'puedeCambiarEnlace' => in_array(FuncionPlan::EnlacePropio, $limites->funcionesDe($tienda), true),
            // Sus otros locales y la página «Nuestras ubicaciones», junto a la ubicación principal.
            'puntos' => PuntoRetiro::with('municipio:id,nombre')->orderByDesc('activo')->orderBy('nombre')
                ->get(['id', 'tienda_id', 'municipio_id', 'nombre', 'direccion', 'horario', 'latitud', 'longitud', 'activo']),
            'mostrarUbicaciones' => $apariencia->personalizacion()->mostrarUbicaciones,
            'hayUbicaciones' => $ubicaciones->hay($tienda),
            'bloqueoPuntos' => $desbloqueo->motivo($tienda, 'entregas'),
        ]);
    }

    public function enlace(CambiarEnlaceTiendaRequest $request): RedirectResponse
    {
        try {
            $this->tiendas->cambiarEnlace($this->contexto->tienda(), $request->validated('slug'));
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.tienda.edit')->with('exito', 'Listo: su tienda ya usa el enlace nuevo.');
    }

    public function avisoStock(GuardarAvisoStockRequest $request, ServicioAvisoStock $avisoStock): RedirectResponse
    {
        $minimo = (int) $request->validated('minimo');
        $avisoStock->guardar($minimo, $request->boolean('correo'));

        return redirect()->to(route('panel.tienda.edit').'#aviso-stock')->with('exito', $minimo === 0
            ? 'Listo: le avisaremos cuando un producto se agote.'
            : "Listo: le avisaremos cuando un producto tenga {$minimo} o menos.");
    }

    public function ubicaciones(CambiarPaginaUbicacionesRequest $request, ServicioApariencia $apariencia): RedirectResponse
    {
        $mostrar = $request->boolean('mostrar_ubicaciones');
        $apariencia->mostrarUbicaciones($mostrar);

        return redirect()->to(route('panel.tienda.edit').'#tiendas-fisicas')->with('exito', $mostrar
            ? 'Listo: su tienda muestra la página «Nuestras ubicaciones».'
            : 'Listo: la página «Nuestras ubicaciones» quedó oculta.');
    }

    public function update(ActualizarTiendaRequest $request): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        $datos = $request->safe()->only([
            'nombre', 'descripcion', 'rubro', 'email', 'telefono', 'nit', 'regimen_fiscal', 'codigo_establecimiento', 'direccion', 'departamento_id', 'municipio_id', 'latitud', 'longitud',
        ]);
        // Los datos del emisor del DTE son opcionales en el formulario: si no llegan, se conservan.
        if (($datos['codigo_establecimiento'] ?? null) === null) {
            unset($datos['codigo_establecimiento']);
        }
        $this->tiendas->actualizarDatos($tienda, $datos);

        if ($request->validated('escenario_isr') !== null) {
            $this->datosFiscales->guardarEscenarioIsr((int) $request->validated('escenario_isr'));
        }

        return redirect()->route('panel.tienda.edit')->with('exito', 'Datos de la tienda guardados.');
    }

    public function publicar(): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        try {
            $this->tiendas->publicarDesdePanel($tienda);
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Su tienda está abierta al público.');
    }

    public function ocultar(): RedirectResponse
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        try {
            $this->tiendas->ocultarDesdePanel($tienda);
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('exito', 'Su vitrina quedó oculta. Puede volver a publicarla cuando quiera.');
    }
}
