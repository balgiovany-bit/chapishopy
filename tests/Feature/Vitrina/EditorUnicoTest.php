<?php

namespace Tests\Feature\Vitrina;

use App\Enums\RolUsuario;
use App\Models\Pagina;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use App\Servicios\Vitrina\MenuVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Un solo editor (pedido del usuario, 03/12/2026: «que ya no vayan separadas
 * las cosas»). Secciones, Estilo, Logo, Menú y Pie son pestañas del editor de
 * la tienda, con la misma vista previa y un solo «Guardar y aplicar cambios».
 * Nada cambia en la vitrina hasta guardar, y lo que se guarda pasa por las
 * mismas validaciones que las pantallas de Apariencia y Menú.
 */
class EditorUnicoTest extends TestCase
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

    /** Lo que manda el editor: las pestañas tal como las llena el formulario. */
    private function apariencia(array $cambios = []): array
    {
        return array_replace_recursive([
            'color_primario' => '#17644E',
            'color_secundario' => '#FBB324',
            'plantilla' => 'clasica',
            'mostrar_marca_plataforma' => '1',
            'vitrina' => [
                'tipografia' => 'plantilla', 'esquinas' => 'plantilla', 'fondo' => 'marfil', 'foto_producto' => 'plantilla',
                'columnas' => '4', 'mostrar_descripcion' => '1', 'anuncio' => '', 'logo_tamano' => 'mediano', 'pie' => 'claro',
                'redes' => ['facebook' => '', 'instagram' => ''], 'whatsapp_flotante' => '0', 'mostrar_ubicaciones' => '1',
            ],
        ], $cambios);
    }

    private function menu(array $cambios = []): array
    {
        return array_replace(['modo' => 'automatico', 'estilo' => 'simple', 'elementos' => [], 'boton_texto' => '', 'boton_destino' => '', 'boton_url' => ''], $cambios);
    }

    private function guardar(Tienda $tienda, array $datos, array $bloques = [['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode($bloques)] + $datos);
    }

    private function aparienciaDe(Tienda $tienda): TiendaApariencia
    {
        return $this->enTienda($tienda, fn () => TiendaApariencia::firstOrCreate([]));
    }

    private function configuracion(Tienda $tienda, string $clave): ?string
    {
        return $this->enTienda($tienda, fn () => TiendaConfiguracion::where('clave', $clave)->value('valor'));
    }

    public function test_el_editor_trae_las_pestanas_con_lo_guardado(): void
    {
        $this->enTienda($this->alfa, fn () => TiendaApariencia::firstOrCreate([])->fill(['color_primario' => '#2F4B7C'])->save());
        $this->crearCategoria($this->alfa, 'Cafés especiales');
        $this->crearCategoria($this->beta, 'Categoría ajena');

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))->assertOk()
            ->assertSee('role="tablist"', false)
            ->assertSee('data-pestana="secciones"', false)
            ->assertSee('data-pestana="estilo"', false)
            ->assertSee('data-pestana="logo"', false)
            ->assertSee('data-pestana="menu"', false)
            ->assertSee('data-pestana="pie"', false)
            ->assertSee('name="apariencia[color_primario]"', false)
            ->assertSee('value="#2F4B7C"', false)
            ->assertSee('name="menu[modo]"', false)
            ->assertSee('Cafés especiales')
            ->assertDontSee('Categoría ajena');

        // Una página secundaria solo tiene secciones: el estilo es de toda la tienda.
        $this->actingAs($this->duenoDe($this->alfa), 'web')->post(route('panel.paginas.store'), ['titulo' => 'Nosotros', 'modo' => 'secciones', 'publicada' => '1']);
        $pagina = $this->enTienda($this->alfa, fn () => Pagina::where('titulo', 'Nosotros')->sole());
        $this->get(route('panel.paginas.secciones.edit', $pagina))->assertOk()
            ->assertDontSee('role="tablist"', false)
            ->assertDontSee('name="apariencia[color_primario]"', false);
    }

    /**
     * 03/12/2026, el usuario: «de la nada corre y no puedo bajar, y a veces se queda
     * en blanco». scrollIntoView dentro de la vista previa corría también la página
     * del editor (overflow: hidden no impide el desplazamiento por código). Ahora solo
     * se desplaza la ventana de la vista previa, sus contenedores usan overflow: clip
     * y la página vuelve a su lugar si algo la corre. El navegador lo comprobó;
     * esto evita que vuelva.
     */
    public function test_la_pagina_del_editor_no_se_corre_al_mostrar_una_seccion(): void
    {
        $js = file_get_contents(resource_path('js/editor/editor.js'));
        $this->assertStringNotContainsString('scrollIntoView(', $js);
        $this->assertStringContainsString('fijarPagina();', $js);

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('overflow-clip p-4 md:flex lg:p-6" data-area-vista-previa', false)
            ->assertSee('data-marco class="relative h-full w-full overflow-clip', false);
    }

    public function test_apariencia_y_menu_llevan_a_su_pestana_y_un_empleado_sigue_sin_entrar(): void
    {
        $dueno = $this->duenoDe($this->alfa);
        $this->actingAs($dueno, 'web')->get(route('panel.apariencia.edit'))->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']));
        $this->actingAs($dueno, 'web')->get(route('panel.menu.edit'))->assertRedirect(route('panel.editor.edit', ['pestana' => 'menu']));
        $this->actingAs($dueno, 'web')->get(route('panel.editor.edit', ['pestana' => 'menu']))->assertOk()
            ->assertSee('data-pestana-inicial="menu"', false);
        // Una pestaña que no existe abre las secciones.
        $this->get(route('panel.editor.edit', ['pestana' => '"><script>']))->assertOk()
            ->assertSee('data-pestana-inicial="secciones"', false)->assertDontSee('"><script>', false);

        $empleado = $this->crearEmpleado($this->alfa, ['rol' => RolUsuario::Empleado]);
        $this->actingAs($empleado, 'web')->get(route('panel.apariencia.edit'))->assertForbidden();
        $this->actingAs($empleado, 'web')->get(route('panel.menu.edit'))->assertForbidden();
        $this->actingAs($empleado, 'web')->putJson(route('panel.editor.update'), ['bloques' => '[]', 'apariencia' => $this->apariencia()])->assertForbidden();
        $this->actingAs($empleado, 'web')->post(route('panel.editor.logo'), ['imagen' => UploadedFile::fake()->image('logo.png', 400, 200)], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_un_solo_guardado_aplica_secciones_estilo_y_menu_solo_en_su_tienda(): void
    {
        $categoria = $this->crearCategoria($this->alfa, 'Cafés especiales');

        $this->guardar($this->alfa, [
            'apariencia' => $this->apariencia([
                'color_primario' => '#2f4b7c',
                'plantilla' => 'moderna',
                'vitrina' => ['tipografia' => 'elegante', 'anuncio' => 'Envío gratis desde Q300', 'pie' => 'oscuro'],
            ]),
            'menu' => $this->menu([
                'modo' => 'propio', 'estilo' => 'pildora',
                'elementos' => [['texto' => 'Nuestros cafés', 'destino' => 'categoria:'.$categoria->id, 'url' => '']],
                'boton_texto' => 'Ofertas', 'boton_destino' => 'ofertas',
            ]),
        ], [['tipo' => 'texto', 'ajustes' => ['titulo' => 'Recién tostado']]])
            ->assertOk()
            ->assertJsonPath('mensaje', 'Cambios guardados. Sus compradores ya los ven.');

        $apariencia = $this->aparienciaDe($this->alfa);
        $this->assertSame('#2F4B7C', $apariencia->color_primario);
        $this->assertSame('moderna', $apariencia->plantilla->value);
        $this->assertSame('elegante', $this->enTienda($this->alfa, fn () => app(ServicioApariencia::class)->personalizacion()->tipografia));
        $this->assertTrue(MenuVitrina::desdeJson($this->configuracion($this->alfa, MenuVitrina::CLAVE))->propio);

        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()
            ->assertSee('Recién tostado')
            ->assertSee('--color-tienda: #2F4B7C', false)
            ->assertSee('Envío gratis desde Q300')
            ->assertSee('Nuestros cafés');

        $this->get(route('vitrina.portada', ['tienda' => 'beta']))->assertOk()
            ->assertDontSee('Recién tostado')
            ->assertDontSee('--color-tienda: #2F4B7C', false)
            ->assertDontSee('Envío gratis desde Q300')
            ->assertDontSee('Nuestros cafés');
        $this->assertNotSame('#2F4B7C', $this->aparienciaDe($this->beta)->color_primario);
    }

    /**
     * Lo que el formulario de las pestañas manda tal como viene (como lo arma
     * FormData en el navegador) pasa la validación y no cambia nada: los
     * nombres de los campos y las reglas del servidor coinciden.
     */
    public function test_el_formulario_de_las_pestanas_se_guarda_tal_como_viene(): void
    {
        $categoria = $this->crearCategoria($this->alfa, 'Cafés especiales');
        $this->guardar($this->alfa, [
            'apariencia' => $this->apariencia(['color_primario' => '#6B3E26', 'vitrina' => ['anuncio' => 'Abierto los domingos']]),
            'menu' => $this->menu(['modo' => 'propio', 'elementos' => [['texto' => 'Cafés', 'destino' => 'categoria:'.$categoria->id]]]),
        ])->assertOk();
        $antes = [$this->configuracion($this->alfa, MenuVitrina::CLAVE), $this->aparienciaDe($this->alfa)->only(['color_primario', 'plantilla', 'logo_public_id'])];

        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))->assertOk()->getContent();
        $campos = $this->camposDelFormulario($html);
        $this->assertSame('#6B3E26', $campos['apariencia[color_primario]']);
        $this->assertSame('categoria:'.$categoria->id, $campos['menu[elementos][0][destino]']);

        parse_str(http_build_query($campos), $datos);
        $this->guardar($this->alfa, $datos)->assertOk();

        $this->assertSame($antes, [$this->configuracion($this->alfa, MenuVitrina::CLAVE), $this->aparienciaDe($this->alfa)->only(['color_primario', 'plantilla', 'logo_public_id'])]);
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertSee('Abierto los domingos')->assertSee('Cafés');
    }

    /** @return array<string, string> nombre => valor, con la regla de FormData: casillas y radios marcados, gana el último. */
    private function camposDelFormulario(string $html): array
    {
        $documento = new \DOMDocument;
        @$documento->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xpath = new \DOMXPath($documento);
        $formulario = $xpath->query('//form[@data-ajustes-tienda]')->item(0);
        $this->assertNotNull($formulario);

        $campos = [];
        foreach ($xpath->query('.//input[@name] | .//select[@name]', $formulario) as $campo) {
            $nombre = $campo->getAttribute('name');
            if ($campo->nodeName === 'select') {
                $elegida = $xpath->query('.//option[@selected]', $campo)->item(0);
                $campos[$nombre] = $elegida?->getAttribute('value') ?? '';

                continue;
            }
            $tipo = $campo->getAttribute('type');
            if (in_array($tipo, ['radio', 'checkbox'], true) && ! $campo->hasAttribute('checked')) {
                continue;
            }
            $campos[$nombre] = $campo->getAttribute('value');
        }

        return $campos;
    }

    public function test_si_algo_no_es_valido_no_se_guarda_nada(): void
    {
        $this->guardar($this->alfa, [
            'apariencia' => $this->apariencia(['color_primario' => 'red;}body{display:none']),
            'menu' => $this->menu(['modo' => 'propio', 'elementos' => [['texto' => 'Inicio', 'destino' => 'inicio']]]),
        ])->assertUnprocessable()->assertJsonValidationErrors('apariencia.color_primario');

        $this->assertNull($this->configuracion($this->alfa, PaginaInicio::CLAVE), 'Las secciones no se guardan solas');
        $this->assertNull($this->configuracion($this->alfa, MenuVitrina::CLAVE), 'El menú no se guarda solo');

        $this->guardar($this->alfa, [
            'apariencia' => $this->apariencia(['color_primario' => '#2F4B7C']),
            'menu' => $this->menu(['modo' => 'propio', 'elementos' => [['texto' => 'Afuera', 'destino' => 'otro', 'url' => 'javascript:alert(1)']]]),
        ])->assertUnprocessable()->assertJsonValidationErrors('menu.elementos.0.url');

        $this->assertNotSame('#2F4B7C', $this->aparienciaDe($this->alfa)->color_primario, 'La apariencia no se guarda sola');
        $this->assertNull($this->configuracion($this->alfa, PaginaInicio::CLAVE));
    }

    public function test_guardar_sin_pestanas_solo_toca_las_secciones(): void
    {
        $this->enTienda($this->alfa, fn () => TiendaApariencia::firstOrCreate([])->fill(['color_primario' => '#6B3E26'])->save());

        $this->guardar($this->alfa, [])->assertOk();

        $this->assertSame('#6B3E26', $this->aparienciaDe($this->alfa)->color_primario);
        $this->assertNull($this->configuracion($this->alfa, MenuVitrina::CLAVE));
        $this->assertNotNull($this->configuracion($this->alfa, PaginaInicio::CLAVE));
    }

    public function test_el_logo_se_sube_aparte_y_cambia_la_tienda_solo_al_guardar(): void
    {
        $respuesta = $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.logo'), ['imagen' => UploadedFile::fake()->image('logo.png', 600, 200)], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonStructure(['public_id', 'url', 'grande']);
        $logo = $respuesta->json('public_id');
        $this->assertStringStartsWith('tiendas/'.$this->alfa->id.'/apariencia/', $logo);
        $this->assertNull($this->aparienciaDe($this->alfa)->logo_public_id, 'Subirlo no lo aplica');

        $this->guardar($this->alfa, ['apariencia' => $this->apariencia(['logo' => $logo])])->assertOk();
        $this->assertSame($logo, $this->aparienciaDe($this->alfa)->logo_public_id);
        $this->assertNull($this->aparienciaDe($this->beta)->logo_public_id);

        // Guardar otra vez con el mismo logo no lo borra; quitarlo sí, al confirmar.
        $almacen = Mockery::spy(app(AlmacenImagenes::class));
        $this->app->instance(AlmacenImagenes::class, $almacen);
        $this->guardar($this->alfa, ['apariencia' => $this->apariencia(['logo' => $logo, 'color_primario' => '#2F4B7C'])])->assertOk();
        $almacen->shouldNotHaveReceived('eliminar');
        $this->assertSame($logo, $this->aparienciaDe($this->alfa)->logo_public_id);

        $this->guardar($this->alfa, ['apariencia' => $this->apariencia(['logo' => ''])])->assertOk();
        $this->assertNull($this->aparienciaDe($this->alfa)->logo_public_id);
        $almacen->shouldHaveReceived('eliminar')->with($logo)->once();

        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.logo'), ['imagen' => $svg], ['Accept' => 'application/json'])
            ->assertUnprocessable();
    }

    public function test_no_acepta_como_logo_una_imagen_de_otra_tienda_ni_el_banner(): void
    {
        $ajeno = 'tiendas/'.$this->beta->id.'/apariencia/01kaaaaaaaaaaaaaaaaaaaaaaa';
        $this->guardar($this->alfa, ['apariencia' => $this->apariencia(['logo' => $ajeno])])
            ->assertUnprocessable()->assertJsonValidationErrors('apariencia.logo');

        $banner = 'tiendas/'.$this->alfa->id.'/apariencia/01kbbbbbbbbbbbbbbbbbbbbbbb';
        $this->enTienda($this->alfa, fn () => TiendaApariencia::firstOrCreate([])->fill(['banner_public_id' => $banner])->save());
        $this->guardar($this->alfa, ['apariencia' => $this->apariencia(['logo' => $banner])])
            ->assertUnprocessable()->assertJsonValidationErrors('apariencia.logo');

        $this->assertNull($this->aparienciaDe($this->alfa)->logo_public_id);
    }

    public function test_la_vista_previa_muestra_el_borrador_completo_sin_guardarlo(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.vista-previa'), [
                'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Borrador']]]),
                'apariencia' => $this->apariencia(['color_primario' => '#6D2E46', 'vitrina' => ['anuncio' => 'Anuncio sin publicar']]),
                'menu' => $this->menu(['modo' => 'propio', 'elementos' => [['texto' => 'Enlace sin publicar', 'destino' => 'catalogo']]]),
            ])
            ->assertOk()
            ->assertSee('Borrador')
            ->assertSee('--color-tienda: #6D2E46', false)
            ->assertSee('Anuncio sin publicar')
            ->assertSee('Enlace sin publicar');

        $this->assertNotSame('#6D2E46', $this->aparienciaDe($this->alfa)->color_primario);
        $this->assertNull($this->configuracion($this->alfa, MenuVitrina::CLAVE));
        $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->assertOk()
            ->assertDontSee('Anuncio sin publicar')
            ->assertDontSee('Enlace sin publicar')
            ->assertDontSee('--color-tienda: #6D2E46', false);
    }

    public function test_la_vista_previa_descarta_valores_raros_sin_fallar(): void
    {
        $ajeno = 'tiendas/'.$this->beta->id.'/apariencia/01kaaaaaaaaaaaaaaaaaaaaaaa';

        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->post(route('panel.editor.vista-previa'), [
                'bloques' => '[]',
                'apariencia' => $this->apariencia([
                    'color_primario' => '#12', // a medio escribir
                    'color_secundario' => 'red;}body{display:none',
                    'plantilla' => 'inventada',
                    'logo' => $ajeno,
                    'vitrina' => ['tipografia' => 'x" onload="alert(1)', 'anuncio' => ['no', 'es', 'texto']],
                ]),
                'menu' => ['modo' => 'propio', 'elementos' => [['texto' => ['x'], 'destino' => 'otro', 'url' => 'javascript:alert(1)'], 'basura']],
            ])
            ->assertOk()
            ->assertSee('--color-tienda: #17644E', false)
            ->assertDontSee('display:none', false)
            ->assertDontSee('onload="alert(1)', false)
            ->assertDontSee('javascript:alert(1)', false)
            ->getContent();

        $this->assertStringNotContainsString('tiendas/'.$this->beta->id.'/', $html);
    }
}
