<?php

namespace Tests\Feature\Vitrina;

use App\Enums\PlantillaVitrina;
use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Models\User;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Personalización ampliada de la vitrina: tipografía, esquinas, fondo,
 * textos de portada, secciones, ventajas, redes y tarjetas. Todo sale de
 * listas blancas o se imprime escapado; nada de lo que escribe el comercio
 * se interpreta como código. Se guarda en tienda_configuraciones, con ámbito.
 */
class PersonalizacionVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private const COLORES = ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica'];

    private function guardar(Tienda $tienda, array $vitrina, ?User $usuario = null): TestResponse
    {
        return $this->actingAs($usuario ?? $this->duenoDe($tienda))
            ->put(route('panel.apariencia.update'), self::COLORES + ['vitrina' => $vitrina]);
    }

    private function personalizacion(Tienda $tienda): PersonalizacionVitrina
    {
        return $this->enTienda($tienda, fn () => PersonalizacionVitrina::desdeJson(
            TiendaConfiguracion::where('clave', PersonalizacionVitrina::CLAVE)->value('valor')
        ));
    }

    private function portada(string $slug): TestResponse
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_el_dueno_personaliza_estilo_y_textos_y_solo_su_vitrina_cambia(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café de Altura']);
        $this->crearTiendaPublica(['slug' => 'textiles-xela', 'nombre' => 'Textiles de Xela']);
        $this->crearProductoSimple($cafe, 'Café molido');

        $this->guardar($cafe, [
            'tipografia' => 'elegante',
            'esquinas' => 'redondeadas',
            'fondo' => 'tenue',
            'portada_estilo' => 'intensa',
            'pie' => 'oscuro',
            'anuncio' => 'Envío gratis desde Q300',
            'portada_antetitulo' => 'Tostado artesanal',
            'portada_titulo' => 'El café de Antigua, a su puerta',
            'portada_subtitulo' => 'Cosecha 2026, tostado cada semana.',
            'portada_boton' => 'Comprar café',
        ])->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']))->assertSessionHasNoErrors();

        $this->portada('cafe-antigua')
            ->assertSee('data-tipografia="elegante"', false)
            ->assertSee('data-esquinas="redondeadas"', false)
            ->assertSee('data-fondo="tenue"', false)
            ->assertSee('data-portada="intensa"', false)
            ->assertSee('data-pie="oscuro"', false)
            ->assertSee('Envío gratis desde Q300')
            ->assertSee('Tostado artesanal')
            ->assertSee('El café de Antigua, a su puerta')
            ->assertSee('Cosecha 2026, tostado cada semana.')
            ->assertSee('Comprar café');

        $this->portada('textiles-xela')
            ->assertDontSee('data-tipografia="elegante"', false)
            ->assertDontSee('Envío gratis desde Q300')
            ->assertDontSee('El café de Antigua, a su puerta')
            ->assertSee('Textiles de Xela');
    }

    public function test_sin_personalizar_la_vitrina_usa_valores_suaves_por_defecto(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café de Altura']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café molido');

        $this->portada('cafe-antigua')
            ->assertSee('data-portada="suave"', false)
            ->assertSee('data-fondo="marfil"', false)
            ->assertSee('data-pie="claro"', false)
            ->assertSee('Café de Altura');

        $this->assertEquals(PersonalizacionVitrina::porDefecto(), $this->personalizacion($tienda));
    }

    public function test_un_valor_fuera_de_la_lista_blanca_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $casos = [
            'tipografia' => ['Comic Sans', '../../x', "elegante'><script>"],
            'esquinas' => ['0px', 'redondas'],
            'fondo' => ['#000000', 'url(javascript:alert(1))'],
            'portada_estilo' => ['neón'],
            'foto_producto' => ['panoramica'],
            'columnas' => ['7', 'x'],
            'pie' => ['transparente'],
        ];

        foreach ($casos as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->guardar($tienda, [$campo => $valor])->assertSessionHasErrors("vitrina.{$campo}");
            }
        }

        $this->assertEquals(PersonalizacionVitrina::porDefecto(), $this->personalizacion($tienda));
    }

    public function test_los_textos_se_imprimen_escapados(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café molido');

        $this->guardar($tienda, [
            'anuncio' => '<script>alert("anuncio")</script>',
            'portada_titulo' => '<img src=x onerror=alert(1)>',
            'nosotros_titulo' => 'Quiénes somos',
            'nosotros_texto' => "Primera línea\n<b>negrita</b>",
            'secciones' => ['nosotros' => ['visible' => '1', 'orden' => '1']],
        ])->assertSessionHasNoErrors();

        $html = $this->portada('cafe-antigua')->getContent();

        $this->assertStringNotContainsString('<script>alert("anuncio")', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<b>negrita</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;negrita&lt;/b&gt;', $html);
    }

    public function test_las_redes_solo_aceptan_https_del_sitio_de_cada_red(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $malas = [
            'facebook' => ['javascript:alert(1)', 'http://facebook.com/cafe', 'https://facebook.com.evil.test/cafe', 'https://evil.test/?facebook.com', 'https://user:clave@facebook.com/cafe'],
            'instagram' => ['https://facebook.com/cafe', 'data:text/html,hola', '//instagram.com/cafe'],
            'tiktok' => ['ftp://tiktok.com/@cafe'],
            'youtube' => ['https://youtube.com.evil.test'],
        ];

        foreach ($malas as $red => $direcciones) {
            foreach ($direcciones as $direccion) {
                $this->guardar($tienda, ['redes' => [$red => $direccion]])->assertSessionHasErrors("vitrina.redes.{$red}");
            }
        }

        $this->guardar($tienda, ['redes' => [
            'facebook' => 'https://www.facebook.com/cafeantigua',
            'instagram' => 'https://instagram.com/cafe.antigua',
            'tiktok' => 'https://www.tiktok.com/@cafeantigua',
            'youtube' => 'https://youtu.be/abc123',
        ]])->assertSessionHasNoErrors();

        $this->portada('cafe-antigua')
            ->assertSee('href="https://www.facebook.com/cafeantigua"', false)
            ->assertSee('href="https://instagram.com/cafe.antigua"', false)
            ->assertSee('href="https://www.tiktok.com/@cafeantigua"', false)
            ->assertSee('rel="noopener noreferrer me"', false);
    }

    public function test_las_secciones_se_muestran_en_el_orden_elegido_y_las_ocultas_no_salen(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $categoria = $this->crearCategoria($tienda, 'Café en grano');
        $this->crearProductoSimple($tienda, 'Café molido', categoria: $categoria, datos: ['destacado' => true]);

        $this->guardar($tienda, [
            'nosotros_titulo' => 'Nuestra finca',
            'nosotros_texto' => 'Cultivamos café desde 1950.',
            'ventajas' => [
                ['icono' => 'camion', 'texto' => 'Envíos a todo el país'],
                ['icono' => 'escudo', 'texto' => 'Pago protegido'],
            ],
            'secciones' => [
                'nosotros' => ['visible' => '1', 'orden' => '1'],
                'novedades' => ['visible' => '1', 'orden' => '2'],
                'ventajas' => ['visible' => '1', 'orden' => '3'],
                'categorias' => ['visible' => '0', 'orden' => '4'],
                'destacados' => ['visible' => '0', 'orden' => '5'],
            ],
        ])->assertSessionHasNoErrors();

        // Sin guardar con el editor, la portada se arma con estas secciones, en este orden.
        $this->portada('cafe-antigua')
            ->assertSeeInOrder(['Nuestra finca', 'Cultivamos café desde 1950.', '>Lo más nuevo</h2>', 'Envíos a todo el país', 'Pago protegido'], false)
            ->assertDontSee('data-tipo="categorias"', false)
            ->assertDontSee('>Destacados</h2>', false);
    }

    public function test_un_icono_de_ventaja_fuera_de_la_lista_se_rechaza_y_se_admiten_cuatro_como_maximo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($tienda, ['ventajas' => [['icono' => '../../salir', 'texto' => 'Hola']]])
            ->assertSessionHasErrors('vitrina.ventajas.0.icono');

        $cinco = array_fill(0, 5, ['icono' => 'camion', 'texto' => 'Envío']);
        $this->guardar($tienda, ['ventajas' => $cinco])->assertSessionHasErrors('vitrina.ventajas');
    }

    public function test_las_tarjetas_usan_la_foto_y_las_columnas_elegidas(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café molido', datos: ['descripcion_corta' => 'Tueste medio, 1 libra']);

        $this->guardar($tienda, ['foto_producto' => 'horizontal', 'columnas' => '3', 'mostrar_descripcion' => '0'])->assertSessionHasNoErrors();

        $this->portada('cafe-antigua')
            ->assertSee('aspect-4/3', false)
            ->assertSee('lg:grid-cols-3', false)
            ->assertDontSee('Tueste medio, 1 libra');
    }

    public function test_el_boton_flotante_de_whatsapp_usa_el_telefono_de_la_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'telefono' => '5555-1234']);
        $this->crearTiendaPublica(['slug' => 'otra', 'telefono' => '2222-9999']);

        $this->portada('cafe-antigua')->assertDontSee('data-whatsapp-flotante', false);

        $this->guardar($tienda, ['whatsapp_flotante' => '1'])->assertSessionHasNoErrors();

        $this->portada('cafe-antigua')
            ->assertSee('data-whatsapp-flotante', false)
            ->assertSee('https://wa.me/50255551234', false);

        $this->portada('otra')->assertDontSee('data-whatsapp-flotante', false);
    }

    public function test_la_tipografia_solo_carga_las_fuentes_que_usa(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($tienda, ['tipografia' => 'sistema'])->assertSessionHasNoErrors();
        $this->assertSame([], $this->personalizacion($tienda)->fuentes(PlantillaVitrina::Clasica));

        $this->guardar($tienda, ['tipografia' => 'amable'])->assertSessionHasNoErrors();
        $this->assertSame(['nunito'], $this->personalizacion($tienda)->fuentes(PlantillaVitrina::Clasica));
    }

    public function test_guardar_sin_el_bloque_de_vitrina_conserva_la_personalizacion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($tienda, ['anuncio' => 'Abierto los domingos'])->assertSessionHasNoErrors();

        $this->actingAs($this->duenoDe($tienda))
            ->put(route('panel.apariencia.update'), ['color_primario' => '#0F766E'] + self::COLORES)
            ->assertSessionHasNoErrors();

        $this->assertSame('Abierto los domingos', $this->personalizacion($tienda)->anuncio);
    }

    public function test_el_empleado_y_el_administrador_no_personalizan_y_se_ignora_un_tienda_id(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $empleado = $this->crearEmpleado($cafe);
        $administrador = User::factory()->for($cafe)->state(['rol' => RolUsuario::Administrador])->create();

        $this->guardar($cafe, ['anuncio' => 'Del empleado'], $empleado)->assertForbidden();
        $this->guardar($cafe, ['anuncio' => 'Del administrador'], $administrador)->assertForbidden();
        $this->assertNull($this->personalizacion($cafe)->anuncio);

        $this->actingAs($this->duenoDe($cafe))
            ->put(route('panel.apariencia.update'), self::COLORES + ['tienda_id' => $textiles->id, 'vitrina' => ['anuncio' => 'Solo en el café']])
            ->assertSessionHasNoErrors();

        $this->assertSame('Solo en el café', $this->personalizacion($cafe)->anuncio);
        $this->assertNull($this->personalizacion($textiles)->anuncio);
    }

    public function test_la_pantalla_de_apariencia_muestra_las_nuevas_opciones(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))
            ->get(route('panel.editor.edit', ['pestana' => 'estilo']))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][tipografia]"', false)
            // La portada y las secciones se arman con secciones, no con estos textos de antes.
            ->assertDontSee('name="apariencia[vitrina][portada_titulo]"', false)
            ->assertSee('name="apariencia[vitrina][anuncio]"', false)
            ->assertSee('name="apariencia[vitrina][redes][instagram]"', false)
            ->assertSee('data-paleta', false);
    }
}
