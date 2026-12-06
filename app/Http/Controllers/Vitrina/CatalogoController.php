<?php

namespace App\Http\Controllers\Vitrina;

use App\Enums\RubroTienda;
use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\ConsultaVitrinaRequest;
use App\Models\PuntoRetiro;
use App\Multitienda\ContextoTienda;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\Bloques\PreparadorPagina;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use App\Servicios\Vitrina\ServicioAvisosExistencia;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use App\Servicios\Vitrina\ServicioFavoritos;
use App\Servicios\Vitrina\ServicioResenas;
use Illuminate\View\View;

/**
 * Catálogo público de la tienda de la URL. La tienda ya la fijó el middleware
 * tienda.publica; los parámetros de ruta son slugs, nunca ids.
 */
class CatalogoController extends Controller
{
    public function __construct(
        private readonly CatalogoVitrina $catalogo,
        private readonly ServicioResenas $resenas,
        private readonly ContextoTienda $contexto,
    ) {}

    /** Inicio armado con el editor de la tienda: secciones en el orden que eligió el comercio. */
    public function portada(ServicioEditorTienda $editor, PreparadorPagina $preparador): View
    {
        return view('vitrina.portada', $preparador->preparar($editor->paginaPublica(), $this->contexto->tienda()) + [
            'hayProductos' => $this->catalogo->hayProductos(),
        ]);
    }

    /** Todos los productos, con orden y filtro de ofertas. */
    public function catalogo(ConsultaVitrinaRequest $request): View
    {
        $ofertas = $request->soloOfertas();

        return view('vitrina.catalogo', [
            'productos' => $this->catalogo->todos($request->pagina(), $request->orden(), $ofertas),
            'orden' => $request->orden(),
            'ofertas' => $ofertas,
        ]);
    }

    public function categoria(ConsultaVitrinaRequest $request, string $categoria): View
    {
        $encontrada = $this->catalogo->categoria($categoria);
        abort_if($encontrada === null, 404);

        $filtros = $this->catalogo->filtrosDe($encontrada);
        $elegidos = $this->catalogo->filtrosElegidos($filtros, $request->filtros());

        return view('vitrina.categoria', [
            'categoria' => $encontrada,
            'filtros' => $filtros,
            'elegidos' => $elegidos,
            'productos' => $this->catalogo->productosDe($encontrada, $request->pagina(), $elegidos),
        ]);
    }

    public function marca(ConsultaVitrinaRequest $request, string $marca): View
    {
        $encontrada = $this->catalogo->marca($marca);
        abort_if($encontrada === null, 404);

        return view('vitrina.marca', [
            'marca' => $encontrada,
            'productos' => $this->catalogo->productosDeMarca($encontrada, $request->pagina()),
        ]);
    }

    public function producto(string $producto, ServicioCuentaCliente $cuentas, ServicioFavoritos $favoritos, ServicioAvisosExistencia $avisos): View
    {
        $ficha = $this->catalogo->producto($producto);
        abort_if($ficha === null, 404);
        // Lo de esta persona (el corazón de la ficha) no sale de la caché del catálogo.
        $cliente = $cuentas->actual();

        $tienda = $this->contexto->tienda();
        $soloVitrina = $ficha['producto']->solo_vitrina;

        return view('vitrina.producto', $ficha + [
            // Lo que solo está en vitrina: dónde conseguirlo (las sucursales activas de esta tienda).
            'sucursales' => $soloVitrina
                ? PuntoRetiro::where('activo', true)->with('municipio:id,nombre')->orderBy('nombre')
                    ->get(['id', 'tienda_id', 'municipio_id', 'nombre', 'direccion', 'horario', 'latitud', 'longitud'])
                : collect(),
            // En una armería, el arma o la munición se compra con la licencia de la DIGECAM.
            'pideLicencia' => $soloVitrina && $tienda->rubro === RubroTienda::Armeria,
            'telefonoTienda' => $soloVitrina ? $tienda->telefono : null,
            'selector' => $this->catalogo->selector($ficha['producto']),
            'resenas' => $this->resenas->publicadas($ficha['producto']),
            'comprador' => [
                'conCuenta' => $cliente !== null,
                'favorito' => $cliente === null ? null : $favoritos->de($cliente, $ficha['producto']),
                // Variantes de esta ficha con «Avísame cuando haya» pendiente.
                'avisos' => $cliente === null ? [] : $avisos->variantesPendientes($cliente, $ficha['producto']),
            ],
            'whatsapp' => EnlaceWhatsApp::para($tienda, "Hola, me interesa «{$ficha['producto']->nombre}»: ".route('vitrina.producto', ['producto' => $ficha['producto']->slug])),
        ]);
    }

    public function buscar(ConsultaVitrinaRequest $request): View
    {
        $consulta = $request->consulta();

        return view('vitrina.buscar', [
            'consulta' => $consulta,
            'productos' => $this->catalogo->buscar($consulta, $request->pagina()),
            'terminosValidos' => $this->catalogo->terminos($consulta) !== [],
        ]);
    }

    public function pagina(string $pagina, PreparadorPagina $preparador, ServicioLimitesPlan $limites): View
    {
        $encontrada = $this->catalogo->pagina($pagina);
        abort_if($encontrada === null, 404);

        // Página armada con secciones: se pinta como la portada, con lo que incluye el plan vigente.
        if ($encontrada['pagina']->conSecciones()) {
            $tienda = $this->contexto->tienda();
            $secciones = PaginaInicio::desdeJson($encontrada['pagina']->secciones, $tienda->id)
                ?->limitadaA($limites->funcionesDe($tienda)) ?? PaginaInicio::desdeArreglo([], $tienda->id);

            return view('vitrina.pagina', $preparador->preparar($secciones, $tienda) + $encontrada);
        }

        return view('vitrina.pagina', $encontrada);
    }
}
