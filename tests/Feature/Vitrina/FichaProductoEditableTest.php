<?php

namespace Tests\Feature\Vitrina;

use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Ficha de producto editable (pedido del usuario, 04/12/2026), desde la
 * pestaña «Ficha» del editor: garantías propias bajo el botón de compra,
 * pestañas (Descripción, Especificaciones, Detalles y Envíos y devoluciones)
 * y la fila de productos relacionados, que se puede ocultar o retitular. Lo
 * que no se toca deja la ficha como siempre. Se prueba con dos tiendas.
 */
class FichaProductoEditableTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    private Producto $taza;

    private Producto $tazaBeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa', 'nombre' => 'Tienda Alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta', 'nombre' => 'Tienda Beta']);

        $barro = $this->crearCategoria($this->alfa, 'Barro');
        $this->taza = $this->crearProductoSimple($this->alfa, 'Taza de barro', '60.00', 5, $barro, datos: ['descripcion' => 'Hecha a mano en Totonicapán.']);
        $this->crearProductoSimple($this->alfa, 'Jarro de barro', '90.00', 5, $barro);

        $cocina = $this->crearCategoria($this->beta, 'Cocina');
        $this->tazaBeta = $this->crearProductoSimple($this->beta, 'Taza beta', '60.00', 5, $cocina, datos: ['descripcion' => 'Taza de la otra tienda.']);
        $this->crearProductoSimple($this->beta, 'Plato beta', '40.00', 5, $cocina);
    }

    private function guardarVitrina(Tienda $tienda, array $vitrina): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'vitrina' => $vitrina],
        ]);
    }

    private function ficha(Tienda $tienda, Producto $producto): TestResponse
    {
        return $this->get(route('vitrina.producto', ['tienda' => $tienda->slug, 'producto' => $producto->slug]))->assertOk();
    }

    public function test_sin_tocar_nada_la_ficha_queda_como_siempre(): void
    {
        $this->ficha($this->alfa, $this->taza)
            ->assertSee('Envíos a toda Guatemala')
            ->assertSee('También le puede interesar')
            ->assertSee('Jarro de barro')
            ->assertDontSee('data-ficha-pestanas', false);
    }

    public function test_las_garantias_propias_reemplazan_las_de_siempre_solo_en_su_tienda(): void
    {
        $this->guardarVitrina($this->alfa, ['insignias' => [
            ['icono' => 'reloj', 'texto' => 'Entrega en 24 horas en la capital'],
            ['icono' => 'check-circulo', 'texto' => 'Garantía de 30 días'],
            ['icono' => 'camion', 'texto' => ''],
        ]])->assertOk();

        $this->ficha($this->alfa, $this->taza)
            ->assertSeeInOrder(['Entrega en 24 horas en la capital', 'Garantía de 30 días'])
            ->assertDontSee('Envíos a toda Guatemala');
        $this->ficha($this->beta, $this->tazaBeta)
            ->assertSee('Envíos a toda Guatemala')
            ->assertDontSee('Entrega en 24 horas');
    }

    public function test_las_pestanas_juntan_descripcion_y_envios_con_el_texto_escapado(): void
    {
        $this->guardarVitrina($this->alfa, [
            'ficha_pestanas' => '1',
            'ficha_envios' => "Cambios dentro de 7 días.\n<script>alert(1)</script>",
        ])->assertOk();

        $this->ficha($this->alfa, $this->taza)
            ->assertSee('data-ficha-pestanas', false)
            ->assertSeeInOrder(['Descripción', 'Hecha a mano en Totonicapán.', 'Envíos y devoluciones', 'Cambios dentro de 7 días.'])
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
        $this->ficha($this->beta, $this->tazaBeta)
            ->assertDontSee('data-ficha-pestanas', false)
            ->assertDontSee('Envíos y devoluciones');
    }

    public function test_el_texto_de_envios_se_muestra_tambien_sin_pestanas(): void
    {
        $this->guardarVitrina($this->alfa, ['ficha_envios' => 'Enviamos el mismo día.'])->assertOk();

        $this->ficha($this->alfa, $this->taza)
            ->assertDontSee('data-ficha-pestanas', false)
            ->assertSeeInOrder(['Envíos y devoluciones', 'Enviamos el mismo día.']);
    }

    public function test_los_relacionados_se_ocultan_o_cambian_de_titulo(): void
    {
        $this->guardarVitrina($this->alfa, ['relacionados_titulo' => 'Combínelo con'])->assertOk();
        $this->ficha($this->alfa, $this->taza)->assertSee('Combínelo con')->assertDontSee('También le puede interesar');

        $this->guardarVitrina($this->alfa, ['ficha_relacionados' => '0'])->assertOk();
        $this->ficha($this->alfa, $this->taza)->assertDontSee('Combínelo con')->assertDontSee('Jarro de barro');
        $this->ficha($this->beta, $this->tazaBeta)->assertSee('También le puede interesar')->assertSee('Plato beta');
    }

    public function test_el_servidor_valida_cantidad_iconos_y_largos(): void
    {
        $fila = ['icono' => 'reloj', 'texto' => 'Entrega rápida'];

        $this->guardarVitrina($this->alfa, ['insignias' => [$fila, $fila, $fila, $fila]])->assertUnprocessable();
        $this->guardarVitrina($this->alfa, ['insignias' => [['icono' => 'javascript', 'texto' => 'Hola']]])->assertUnprocessable();
        $this->guardarVitrina($this->alfa, ['ficha_envios' => str_repeat('a', 801)])->assertUnprocessable();
        $this->guardarVitrina($this->alfa, ['relacionados_titulo' => str_repeat('a', 61)])->assertUnprocessable();
    }

    public function test_el_editor_muestra_la_pestana_ficha_con_lo_guardado(): void
    {
        $this->guardarVitrina($this->alfa, [
            'insignias' => [['icono' => 'reloj', 'texto' => 'Entrega en 24 horas']],
            'relacionados_titulo' => 'Combínelo con',
        ])->assertOk();

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit', ['pestana' => 'ficha']))
            ->assertOk()
            ->assertSee('id="panel-ficha"', false)
            ->assertSee('value="Entrega en 24 horas"', false)
            ->assertSee('value="Combínelo con"', false);
    }
}
