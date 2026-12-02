<?php

namespace App\Http\Controllers\Panel;

use App\Enums\PlantillaVitrina;
use App\Enums\RegimenFiscal;
use App\Enums\RubroTienda;
use App\Http\Controllers\Controller;
use App\Http\Requests\Catalogo\GuardarCategoriaRequest;
use App\Http\Requests\Panel\Asistente\AsistenteCobroRequest;
use App\Http\Requests\Panel\Asistente\AsistenteEntregaRequest;
use App\Http\Requests\Panel\Asistente\AsistenteEstiloRequest;
use App\Http\Requests\Panel\Asistente\AsistentePortadaRequest;
use App\Http\Requests\Panel\Asistente\AsistenteProductoRequest;
use App\Http\Requests\Panel\Asistente\AsistenteTiendaRequest;
use App\Models\Categoria;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Catalogo\ServicioCamposProducto;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioImagenes;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Excepciones\LimitePlanExcedido;
use App\Servicios\Excepciones\ReglaCatalogo;
use App\Servicios\Excepciones\ReglaContenido;
use App\Servicios\Pagos\ServicioMetodosPago;
use App\Servicios\Panel\ServicioAsistenteInicio;
use App\Servicios\Panel\ServicioPuestaEnMarcha;
use App\Servicios\Pedidos\ServicioEnvios;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\Vitrina\Bloques\Disenos;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Throwable;

/**
 * Asistente de inicio (solo el dueño, como los datos de la tienda): una tarea
 * por pantalla, guardada por los mismos servicios que el panel.
 */
class AsistenteInicioController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioAsistenteInicio $asistente,
    ) {}

    public function mostrar(ServicioPuestaEnMarcha $puestaEnMarcha, ServicioCamposProducto $campos, ServicioMetodosPago $metodos, ServicioApariencia $apariencia, string $paso = 'bienvenida'): View|RedirectResponse
    {
        abort_unless(isset(ServicioAsistenteInicio::PASOS[$paso]), 404);
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        // Va en orden: un paso esencial pendiente no se salta.
        if (! $this->asistente->permitido($tienda, $paso)) {
            $pendiente = $this->asistente->pasoPendienteEsencial($tienda);

            return redirect()->route('panel.asistente.mostrar', $pendiente)
                ->with('info', 'Primero termine «'.ServicioAsistenteInicio::PASOS[$pendiente]['titulo'].'»: los pasos se desbloquean en orden.');
        }

        $datos = match ($paso) {
            'tienda' => ['rubros' => RubroTienda::cases(), 'regimenes' => RegimenFiscal::cases()] + $this->ubicaciones(),
            'estilo' => ['plantillas' => PlantillaVitrina::cases(), 'paletas' => TemaVitrina::PALETAS, 'actual' => $apariencia->actual()],
            'portada' => ['disenos' => Disenos::todos()],
            'categoria' => ['categorias' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre']), 'sugeridas' => $tienda->rubro?->categoriasSugeridas() ?? []],
            'producto' => $this->datosProducto($campos, $tienda),
            'entrega' => $this->ubicaciones() + [
                'tarifas' => TarifaEnvio::where('activa', true)->count(),
                'puntos' => PuntoRetiro::where('activo', true)->orderBy('nombre')->get(['id', 'tienda_id', 'nombre', 'direccion']),
            ],
            'cobro' => ['transferencia' => $metodos->instruccionesTransferencia(), 'contraEntrega' => $metodos->aceptaContraEntrega()],
            'abrir' => ['faltan' => $puestaEnMarcha->faltantesParaAbrir($tienda)],
            default => [],
        };

        return view('panel.asistente.paso', $datos + [
            'tienda' => $tienda,
            'paso' => $paso,
            'numero' => array_search($paso, array_keys(ServicioAsistenteInicio::PASOS), true) + 1,
            'hechos' => $this->asistente->hechos($tienda),
            'pendiente' => $this->asistente->pasoPendienteEsencial($tienda),
            'siguiente' => $this->asistente->siguienteDe($paso),
            'urlVitrina' => route('vitrina.portada', [PorSegmentoRuta::PARAMETRO => $tienda->slug]),
        ]);
    }

    public function tienda(AsistenteTiendaRequest $request, ServicioTiendas $tiendas): RedirectResponse
    {
        $tiendas->actualizarDatos($this->autorizada(), $request->validated());

        return $this->avanzar('tienda', 'Sus datos quedaron guardados. Ya puede crear sus categorías.');
    }

    public function estilo(AsistenteEstiloRequest $request, ServicioApariencia $apariencia): RedirectResponse
    {
        $this->autorizada();
        [, $primario, $secundario] = TemaVitrina::PALETAS[(int) $request->validated('paleta')];

        try {
            $apariencia->actualizar([
                'plantilla' => $request->validated('plantilla'),
                'color_primario' => $primario,
                'color_secundario' => $secundario,
                // El asistente no decide si se muestra la marca de la plataforma: se conserva.
                'mostrar_marca_plataforma' => $apariencia->actual()->mostrar_marca_plataforma,
            ], $request->file('logo'));
        } catch (Throwable $error) {
            report($error);

            return back()->withInput()->with('error', 'No pudimos guardar el logo. Intente de nuevo en unos minutos.');
        }

        return $this->avanzar('estilo', 'Su estilo quedó guardado.');
    }

    public function portada(AsistentePortadaRequest $request): RedirectResponse
    {
        $this->autorizada();

        try {
            $this->asistente->aplicarDiseno($request->validated('diseno'), $request->validated('titulo'), $request->validated('subtitulo'), $request->file('imagen'));
        } catch (Throwable $error) {
            report($error);

            return back()->withInput()->with('error', 'No pudimos guardar la portada. Intente de nuevo en unos minutos.');
        }

        return $this->avanzar('portada', 'Portada lista. Después puede afinarla en el editor de la tienda.');
    }

    public function categoria(GuardarCategoriaRequest $request, ServicioCategorias $categorias): RedirectResponse
    {
        $this->autorizada();

        try {
            $categoria = $categorias->crear($request->safe()->only(['nombre']));
        } catch (ReglaCatalogo $e) {
            return back()->withInput()->withErrors(['nombre' => $e->getMessage()]);
        }

        return redirect()->route('panel.asistente.mostrar', 'categoria')->with('exito', "Categoría «{$categoria->nombre}» creada. Agregue otra o siga al siguiente paso.");
    }

    /** Deseleccionar una categoría elegida en el recorrido (la policy ya revisó que sea de esta tienda). */
    public function quitarCategoria(Categoria $categoria, ServicioCategorias $categorias): RedirectResponse
    {
        $this->autorizada();

        try {
            $categorias->quitarVacia($categoria);
        } catch (ReglaCatalogo $e) {
            return redirect()->route('panel.asistente.mostrar', 'categoria')->with('error', $e->getMessage());
        }

        return redirect()->route('panel.asistente.mostrar', 'categoria')->with('exito', "Se quitó «{$categoria->nombre}».");
    }

    public function producto(AsistenteProductoRequest $request, ServicioProductos $productos, ServicioImagenes $imagenes): RedirectResponse
    {
        $this->autorizada();

        try {
            $producto = $productos->crear($request->safe()->except(['foto']), $request->user());
            if ($request->hasFile('foto')) {
                $imagenes->subir($producto, [$request->file('foto')]);
            }
            $productos->publicar($producto, $request->user());
        } catch (ReglaCatalogo|LimitePlanExcedido $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('panel.asistente.mostrar', 'producto')->with('exito', "«{$producto->nombre}» ya está publicado. Agregue otro o siga al siguiente paso.");
    }

    public function entrega(AsistenteEntregaRequest $request, ServicioEnvios $envios): RedirectResponse
    {
        $this->autorizada();
        $datos = $request->validated();

        if ($datos['envio']) {
            $envios->tarifaParaTodoElPais($datos['costo'], isset($datos['dias_estimados']) ? (int) $datos['dias_estimados'] : null);
        }
        if ($datos['retiro']) {
            $envios->guardarPunto(null, [
                'nombre' => $datos['punto_nombre'],
                'direccion' => $datos['punto_direccion'],
                'horario' => $datos['punto_horario'] ?? null,
                'departamento_id' => (int) $datos['punto_departamento_id'],
                'municipio_id' => (int) $datos['punto_municipio_id'],
                'activo' => true,
            ]);
        }

        return $this->avanzar('entrega', 'Sus entregas quedaron guardadas. Puede afinar costos por departamento en Envíos.');
    }

    public function cobro(AsistenteCobroRequest $request, ServicioMetodosPago $metodos): RedirectResponse
    {
        $this->autorizada();
        $datos = $request->validated();

        $metodos->guardar(
            $datos['transferencia'] ? $this->asistente->instruccionesTransferencia($datos['banco'], $datos['cuenta'], $datos['titular'], $datos['tipo_cuenta'] ?? null) : null,
            $datos['contra_entrega'],
        );

        return $this->avanzar('cobro', 'Sus formas de cobro quedaron guardadas. Ya puede darle estilo a su vitrina.');
    }

    public function abrir(ServicioTiendas $tiendas): RedirectResponse
    {
        $tienda = $this->autorizada();

        try {
            $tiendas->publicarDesdePanel($tienda);
        } catch (ReglaContenido $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->asistente->marcar(ServicioAsistenteInicio::TERMINADO);

        return redirect()->route('panel.inicio')->with('exito', '¡Su tienda está abierta al público! Compártala con sus clientes.');
    }

    private function autorizada(): Tienda
    {
        $tienda = $this->contexto->tienda();
        $this->authorize('update', $tienda);

        return $tienda;
    }

    private function avanzar(string $paso, string $mensaje): RedirectResponse
    {
        return redirect()->route('panel.asistente.mostrar', $this->asistente->siguienteDe($paso) ?? 'abrir')->with('exito', $mensaje);
    }

    /** @return array{departamentos: Collection<int, Departamento>, municipios: Collection<int, Municipio>} */
    private function ubicaciones(): array
    {
        return [
            'departamentos' => Departamento::orderBy('nombre')->get(['id', 'nombre']),
            'municipios' => Municipio::orderBy('nombre')->get(['id', 'departamento_id', 'nombre']),
        ];
    }

    /** @return array<string, mixed> */
    private function datosProducto(ServicioCamposProducto $campos, Tienda $tienda): array
    {
        $campos->asegurarBasicos($tienda);

        return [
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre', 'parent_id']),
            'productos' => Producto::latest('id')->limit(5)->get(['id', 'tienda_id', 'nombre', 'activo']),
            'campos' => $campos->campos(),
        ];
    }
}
