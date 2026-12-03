<?php

namespace App\Servicios\Contenido;

use App\Enums\FuncionPlan;
use App\Http\Middleware\CabecerasSeguridad;
use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Tienda;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\Bloques\Disenos;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\NormalizadorBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View as Vistas;

/**
 * Lo que necesita el editor visual de secciones, sea de la página de inicio o
 * de una página secundaria: el esquema, lo que permite el plan, los destinos
 * de los enlaces y las direcciones a las que guarda. También prepara la
 * vitrina para pintar una vista previa desde el panel.
 */
class DatosEditorSecciones
{
    /** Productos que el selector del editor ofrece para «elegidos por usted». */
    private const PRODUCTOS_EN_SELECTOR = 500;

    public function __construct(
        private readonly ServicioLimitesPlan $limites,
        private readonly AlmacenImagenes $almacen,
        private readonly ServicioApariencia $apariencia,
    ) {}

    /**
     * @param  array{guardar: string, vistaPrevia: string, imagenes: string}  $urls
     * @param  bool  $paginaSecundaria  Ofrece los diseños de página en vez de los de inicio.
     * @return array<string, mixed>
     */
    public function para(Tienda $tienda, PaginaInicio $pagina, array $urls, bool $paginaSecundaria = false): array
    {
        $funciones = $this->limites->funcionesDe($tienda);
        $tema = TemaVitrina::desde($tienda->apariencia()->first());

        return [
            'bloques' => $pagina->aArreglo()['bloques'],
            'esquema' => EsquemaBloques::tipos(),
            'defectos' => collect(EsquemaBloques::tipos())->map(fn ($t, string $tipo) => EsquemaBloques::ajustesPorDefecto($tipo))->all(),
            'elementos' => collect(EsquemaBloques::tipos())->map(fn (array $t) => collect($t['campos'])
                ->filter(fn (array $campo) => $campo['tipo'] === 'lista')
                ->map(fn (array $campo) => (new NormalizadorBloques(0))->elemento($campo['campos']))
                ->all())->all(),
            'colores' => ['primario' => $tema->primario, 'secundario' => $tema->secundario],
            'esquemas' => EsquemaBloques::ESQUEMAS,
            'iconos' => EsquemaBloques::ICONOS,
            'maximo' => EsquemaBloques::MAXIMO_BLOQUES,
            'maximoBasico' => EsquemaBloques::MAXIMO_BLOQUES_PLAN_BASICO,
            'avanzadas' => in_array(FuncionPlan::SeccionesPortada, $funciones, true),
            'redes' => in_array(FuncionPlan::RedesYWhatsApp, $funciones, true),
            'tieneWhatsApp' => EnlaceWhatsApp::para($tienda, '') !== null,
            'disenos' => collect(Disenos::para($paginaSecundaria))->map(fn (array $d, string $clave) => [
                'nombre' => $d['nombre'],
                'descripcion' => $d['descripcion'],
                'bloques' => Disenos::bloques($clave),
            ])->all(),
            'categorias' => Categoria::orderBy('nombre')->get(['id', 'tienda_id', 'nombre'])->map(fn ($c) => ['id' => $c->id, 'nombre' => $c->nombre])->all(),
            'paginas' => Pagina::orderBy('titulo')->get(['id', 'tienda_id', 'titulo'])->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->titulo])->all(),
            'productos' => Producto::orderBy('nombre')->limit(self::PRODUCTOS_EN_SELECTOR)->get(['id', 'tienda_id', 'nombre'])->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre])->all(),
            'imagenes' => $this->miniaturas($pagina),
            'urls' => $urls,
        ];
    }

    /** @return array<string, string> public_id => URL de miniatura, para el editor */
    public function miniaturas(PaginaInicio $pagina): array
    {
        return collect($pagina->imagenes())->mapWithKeys(fn (string $id) => [$id => $this->almacen->url($id, 400)])->all();
    }

    /** Deja la vitrina lista para pintarse dentro del marco del editor, con la tienda del panel. */
    public function prepararVistaPrevia(Tienda $tienda): void
    {
        $tienda->load('apariencia');
        Vistas::share('tiendaPublica', $tienda);
        Vistas::share('tema', TemaVitrina::desde($tienda->apariencia, $this->apariencia->personalizacion(), $this->limites->funcionesDe($tienda)));
        URL::defaults([PorSegmentoRuta::PARAMETRO => $tienda->slug]);
        // En la petición original, no en la copia del Form Request: es la que lee CabecerasSeguridad.
        app('request')->attributes->set(CabecerasSeguridad::PERMITIR_MARCO_PROPIO, true);
    }
}
