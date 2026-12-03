<?php

namespace Tests\Feature\Vitrina;

use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Models\Variante;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Mockery;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Editor de la página de inicio: quién entra, qué se guarda, qué ven los
 * compradores y que nada de una tienda aparezca en otra.
 */
class EditorTiendaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa', 'nombre' => 'Tienda Alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta', 'nombre' => 'Tienda Beta']);
    }

    private function guardar(Tienda $tienda, array $bloques)
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode($bloques)]);
    }

    private function bloquesGuardados(Tienda $tienda): ?PaginaInicio
    {
        return $this->enTienda($tienda, fn () => PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), $tienda->id));
    }

    public function test_el_dueno_abre_el_editor_y_un_empleado_no(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('data-datos-editor', false)
            ->assertSee('Agregar sección');

        $empleado = $this->crearEmpleado($this->alfa, ['rol' => RolUsuario::Empleado]);
        $this->actingAs($empleado, 'web')->get(route('panel.editor.edit'))->assertForbidden();
        $this->actingAs($empleado, 'web')->putJson(route('panel.editor.update'), ['bloques' => '[]'])->assertForbidden();
    }

    /** Pedido del usuario (03/12/2026): «Guardar y aplicar cambios» se entiende mejor que «Publicar», y se puede rehacer. */
    public function test_el_editor_guarda_y_aplica_y_ofrece_deshacer_y_rehacer(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))->assertOk()
            ->assertSee('Guardar y aplicar cambios')
            ->assertDontSee('>Publicar<', false)
            ->assertSee('data-deshacer', false)
            ->assertSee('data-rehacer', false);

        $this->guardar($this->alfa, [])->assertOk()->assertJsonPath('mensaje', 'Cambios guardados. Sus compradores ya los ven.');
    }

    public function test_sin_guardar_la_portada_sale_de_la_personalizacion_de_siempre(): void
    {
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertSee('data-tipo="portada"', false)
            ->assertSee('Tienda Alfa');
    }

    public function test_guardar_publica_la_pagina_normalizada_y_la_vitrina_la_muestra_al_momento(): void
    {
        $this->crearProductoSimple($this->alfa, 'Huipil ceremonial');
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk();

        $this->guardar($this->alfa, [
            ['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hecho en Sololá', 'texto' => 'Tejido a mano.', 'extra' => 'no']],
            ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Lo más nuevo', 'origen' => 'novedades']],
            ['tipo' => 'cinta', 'visible' => false],
        ])->assertOk()->assertJsonPath('bloques.0.ajustes.titulo', 'Hecho en Sololá');

        $guardada = $this->bloquesGuardados($this->alfa);
        $this->assertSame(['texto', 'productos', 'cinta'], array_map(fn ($b) => $b->tipo, $guardada->bloques));
        $this->assertArrayNotHasKey('extra', $guardada->bloques[0]->ajustes);

        // La caché de la vitrina se invalida: se ve sin esperar.
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertSee('Hecho en Sololá')
            ->assertSee('Huipil ceremonial')
            ->assertDontSee('data-tipo="cinta"', false);

        // La otra tienda no cambia.
        $this->get(route('vitrina.portada', ['tienda' => 'beta']))->assertOk()->assertDontSee('Hecho en Sololá');
        $this->assertNull($this->bloquesGuardados($this->beta));
    }

    public function test_una_portada_a_pantalla_completa_guardada_antes_muestra_el_texto_en_medio(): void
    {
        // Así quedó Textiles de Xela con el diseño «Impacto»: texto centrado y pegado abajo.
        $this->guardar($this->alfa, [['tipo' => 'portada', 'ajustes' => ['altura' => 'completa', 'alineacion' => 'centro', 'titulo' => 'Diseñado para destacar']]]);

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()
            ->assertSee('data-texto-vertical="centro"', false)
            ->assertSee('min-h-[min(calc(100svh-4rem),40rem)]', false);

        $this->guardar($this->alfa, [['tipo' => 'portada', 'ajustes' => ['vertical' => 'abajo', 'titulo' => 'Abajo']]]);
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()->assertSee('data-texto-vertical="abajo"', false);
    }

    public function test_los_textos_del_comercio_se_muestran_escapados(): void
    {
        $this->guardar($this->alfa, [['tipo' => 'texto', 'ajustes' => ['titulo' => '<script>alert(1)</script>', 'texto' => '<img src=x onerror=alert(1)>']]]);

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_un_enlace_a_una_categoria_de_otra_tienda_no_se_resuelve(): void
    {
        $propia = $this->crearCategoria($this->alfa, 'Textiles');
        $ajena = $this->crearCategoria($this->beta, 'Secreta de Beta');

        $this->guardar($this->alfa, [
            ['tipo' => 'texto', 'ajustes' => ['titulo' => 'Uno', 'boton_texto' => 'Ver textiles', 'boton_enlace' => 'categoria:'.$propia->id]],
            ['tipo' => 'texto', 'ajustes' => ['titulo' => 'Dos', 'boton_texto' => 'Ver la ajena', 'boton_enlace' => 'categoria:'.$ajena->id]],
        ])->assertOk();

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertSee(route('vitrina.categoria', ['tienda' => 'alfa', 'categoria' => $propia->slug]), false)
            ->assertSee('Ver textiles')
            ->assertDontSee('Ver la ajena')
            ->assertDontSee($ajena->slug, false);
    }

    public function test_una_imagen_de_otra_tienda_no_se_guarda(): void
    {
        $ajena = 'tiendas/'.$this->beta->id.'/bloques/01kaaaaaaaaaaaaaaaaaaaaaaa';

        $this->guardar($this->alfa, [['tipo' => 'portada', 'ajustes' => ['imagen' => $ajena]]])->assertOk();

        $this->assertNull($this->bloquesGuardados($this->alfa)->bloques[0]->a('imagen'));
    }

    public function test_subir_una_imagen_la_guarda_en_la_carpeta_de_la_tienda(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.imagenes'), ['imagen' => UploadedFile::fake()->image('portada.jpg', 1600, 900)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('public_id', fn (string $id) => str_starts_with($id, 'tiendas/'.$this->alfa->id.'/bloques/'));

        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.imagenes'), ['imagen' => $svg], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_quitar_una_imagen_de_la_pagina_la_borra_del_almacen(): void
    {
        $imagen = 'tiendas/'.$this->alfa->id.'/bloques/01kaaaaaaaaaaaaaaaaaaaaaaa';
        $banner = 'tiendas/'.$this->alfa->id.'/apariencia/01kbbbbbbbbbbbbbbbbbbbbbbb';
        $this->guardar($this->alfa, [
            ['tipo' => 'portada', 'ajustes' => ['imagen' => $imagen]],
            ['tipo' => 'portada', 'ajustes' => ['imagen' => $banner]],
        ])->assertOk();

        $almacen = Mockery::spy(app(AlmacenImagenes::class));
        $this->app->instance(AlmacenImagenes::class, $almacen);

        $this->guardar($this->alfa, [['tipo' => 'texto']])->assertOk();

        $almacen->shouldHaveReceived('eliminar')->with($imagen)->once();
        // El banner pertenece a la apariencia: el editor no lo borra.
        $almacen->shouldNotHaveReceived('eliminar', [$banner]);
    }

    public function test_la_vista_previa_no_guarda_y_es_la_unica_que_se_deja_enmarcar(): void
    {
        $respuesta = $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.vista-previa'), ['bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Borrador sin publicar']]])]);

        $respuesta->assertOk()
            ->assertSee('Borrador sin publicar')
            ->assertSee('data-vista-previa="si"', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->assertStringContainsString("frame-ancestors 'self'", $respuesta->headers->get('Content-Security-Policy'));

        $this->assertNull($this->bloquesGuardados($this->alfa));
        $publica = $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertDontSee('Borrador sin publicar')->assertHeader('X-Frame-Options', 'DENY');
        $this->assertStringContainsString("frame-ancestors 'none'", $publica->headers->get('Content-Security-Policy'));
    }

    public function test_el_plan_sin_secciones_avanzadas_no_las_muestra(): void
    {
        $this->alfa->suscripcionVigente()->firstOrFail()->plan->forceFill(['funciones' => []])->save();

        $this->guardar($this->alfa, [
            ['tipo' => 'testimonios', 'ajustes' => ['titulo' => 'Opiniones avanzadas']],
            ['tipo' => 'texto', 'ajustes' => ['titulo' => 'Texto básico']],
        ])->assertOk();

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertSee('Texto básico')
            ->assertDontSee('Opiniones avanzadas');
    }

    public function test_productos_elegidos_y_en_oferta(): void
    {
        $uno = $this->crearProductoSimple($this->alfa, 'Morral bordado', '150.00');
        $dos = $this->crearProductoSimple($this->alfa, 'Faja de Totonicapán', '90.00');
        $ajeno = $this->crearProductoSimple($this->beta, 'Producto de Beta');
        $this->enTienda($this->alfa, fn () => Variante::where('producto_id', $dos->id)->update(['precio_comparacion' => '120.00']));

        $this->guardar($this->alfa, [
            ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Elegidos', 'origen' => 'elegidos', 'productos' => [$dos->id, $ajeno->id, $uno->id]]],
            ['tipo' => 'productos', 'ajustes' => ['titulo' => 'Ofertas', 'origen' => 'ofertas']],
        ])->assertOk();

        $html = $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()->assertDontSee('Producto de Beta')->getContent();
        $elegidos = substr($html, strpos($html, 'Elegidos'), strpos($html, 'Ofertas') - strpos($html, 'Elegidos'));
        $this->assertLessThan(strpos($elegidos, 'Morral bordado'), strpos($elegidos, 'Faja de Totonicapán'), 'Conserva el orden elegido');

        $ofertas = substr($html, strpos($html, 'Ofertas'));
        $this->assertStringContainsString('Faja de Totonicapán', $ofertas);
        $this->assertStringNotContainsString('Morral bordado', $ofertas);
        $this->assertStringContainsString('−25 %', $ofertas);
    }

    public function test_la_pagina_de_todos_los_productos_ordena_y_filtra(): void
    {
        $this->crearProductoSimple($this->alfa, 'Caro', '300.00');
        $barato = $this->crearProductoSimple($this->alfa, 'Barato', '10.00');
        $this->crearProductoSimple($this->beta, 'De la otra tienda', '1.00');
        $this->enTienda($this->alfa, fn () => Variante::where('producto_id', $barato->id)->update(['precio_comparacion' => '20.00']));

        $html = $this->get(route('vitrina.catalogo', ['tienda' => 'alfa', 'orden' => 'precio_menor']))
            ->assertOk()->assertDontSee('De la otra tienda')->getContent();
        $this->assertLessThan(strpos($html, '>Caro<'), strpos($html, '>Barato<'));

        $this->get(route('vitrina.catalogo', ['tienda' => 'alfa', 'ofertas' => 1]))->assertOk()->assertSee('Barato')->assertDontSee('>Caro<', false);
        $this->get(route('vitrina.catalogo', ['tienda' => 'alfa', 'orden' => 'inventado', 'pagina' => 'x']))->assertOk();
    }
}
