<?php

namespace Tests\Feature;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Recorrido guiado: la primera vez que alguien abre una pantalla importante,
 * unas burbujas cortas le señalan qué hacer ahí. Los pasos se declaran en la
 * vista con data-guia y data-guia-texto; recorrido.js los muestra una sola vez
 * por navegador y el botón «?» los repite. Como soporte no aparecen: el
 * administrador no es quien está aprendiendo a usar la tienda.
 */
class RecorridoGuiadoTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '35.00');
    }

    /** @return list<string> Los textos de los pasos, en el orden en que aparecen. */
    private function pasos(TestResponse $respuesta): array
    {
        preg_match_all('/data-guia="\d+"[^>]*?data-guia-texto="([^"]+)"/s', $respuesta->getContent(), $coincidencias);

        return $coincidencias[1];
    }

    private function assertRecorrido(TestResponse $respuesta, int $minimo, string ...$menciones): void
    {
        $respuesta->assertOk()->assertSee('data-recorrido-repetir', false);
        $pasos = $this->pasos($respuesta);
        $this->assertGreaterThanOrEqual($minimo, count($pasos), 'Pasos encontrados: '.implode(' | ', $pasos));

        $todo = html_entity_decode(implode(' ', $pasos));
        foreach ($menciones as $mencion) {
            $this->assertStringContainsString($mencion, $todo);
        }
    }

    private function pedido(string $metodoPago = 'contra_entrega'): Pedido
    {
        $variante = $this->varianteDe($this->crearProductoSimple($this->tienda, 'Café de Antigua', '85.00', 10));
        $token = $this->llenarCarrito($this->tienda, $variante);
        $this->pagar($this->tienda, $token, $this->datosCheckout(['metodo_pago' => $metodoPago]))->assertRedirect();
        $this->flushSession();

        return $this->pedidosDe($this->tienda)->last();
    }

    public function test_el_tablero_guia_al_dueno_en_sus_primeros_pasos(): void
    {
        $this->actingAs($this->duenoDe($this->tienda));

        $this->assertRecorrido($this->get(route('panel.inicio')), 3, 'Ponga su tienda en marcha', 'vitrina');
    }

    public function test_los_pedidos_guian_a_buscar_filtrar_y_abrir(): void
    {
        $this->pedido();
        $this->actingAs($this->crearEmpleado($this->tienda));

        $this->assertRecorrido($this->get(route('panel.pedidos.index')), 2, 'estado');
    }

    public function test_el_detalle_del_pedido_explica_el_estado_y_el_comprobante(): void
    {
        $this->habilitarTransferencia($this->tienda);
        $pedido = $this->pedido('transferencia');
        $this->actingAs($this->duenoDe($this->tienda));

        $this->assertRecorrido($this->get(route('panel.pedidos.show', $pedido)), 3, 'comprobante', 'estado');
    }

    public function test_el_catalogo_guia_a_crear_y_publicar_productos(): void
    {
        $this->crearCategoria($this->tienda, 'Café');
        $producto = $this->crearProductoSimple($this->tienda, 'Café de Antigua', '85.00', 10);
        $this->actingAs($this->duenoDe($this->tienda));

        $this->assertRecorrido($this->get(route('panel.productos.index')), 2, 'Nuevo producto');
        $this->assertRecorrido($this->get(route('panel.productos.create')), 3, 'categoría', 'versiones');
        $this->assertRecorrido($this->get(route('panel.productos.edit', $producto)), 3, 'existencia', 'Publicar', 'fotos');
    }

    public function test_el_comprador_recibe_guia_del_producto_al_pedido(): void
    {
        $producto = $this->crearProductoCombinado($this->tienda);
        $slug = ['tienda' => 'cafe-antigua'];

        $this->assertRecorrido($this->get(route('vitrina.producto', $slug + ['producto' => $producto->slug])), 3, 'carrito');

        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($producto));
        $this->assertRecorrido(
            $this->withCookie('carrito_'.$this->tienda->id, $token)->get(route('vitrina.carrito.show', $slug)),
            2, 'Finalizar compra',
        );
        $this->defaultCookies = [];
        $this->assertRecorrido($this->verCheckout($this->tienda, $token), 4, 'NIT', 'Confirmar pedido');

        $this->habilitarTransferencia($this->tienda);
        $this->pagar($this->tienda, $token, $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($this->tienda)->last();
        $enlace = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), $slug + ['numero' => $pedido->numero]);

        $this->assertRecorrido($this->get($enlace), 2, 'comprobante');
    }

    public function test_el_comprador_recibe_guia_al_crear_su_cuenta_y_en_mi_cuenta(): void
    {
        $slug = ['tienda' => 'cafe-antigua'];

        $this->assertRecorrido($this->get(route('vitrina.cuenta.ingresar', $slug)), 2, 'mismo correo');
        $this->assertRecorrido($this->get(route('vitrina.cuenta.registro', $slug)), 2, '10 caracteres', 'confirmar');

        $this->actingAs($this->compradorCon($this->tienda, 'ana@correo.test'), 'cliente');
        $cuenta = $this->get(route('vitrina.cuenta.show', $slug));
        $this->assertRecorrido($cuenta, 3, 'pestaña', 'comprobante');
        $cuenta->assertSee('data-recorrido-reiniciar', false)->assertSee('Volver a ver las guías');
    }

    public function test_como_soporte_el_recorrido_queda_apagado(): void
    {
        $this->actingAs($this->duenoDe($this->tienda));
        $this->get(route('panel.inicio'))->assertOk()->assertDontSee('data-recorrido-apagado', false);
        auth('web')->logout();

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $this->tienda), ['motivo' => 'Ticket 12: revisar el tablero'])
            ->assertRedirect(route('panel.inicio'));

        $this->get(route('panel.inicio'))->assertOk()->assertSee('data-recorrido-apagado', false);
    }

    public function test_desde_soporte_se_pueden_volver_a_ver_todas_las_guias(): void
    {
        $this->actingAs($this->crearEmpleado($this->tienda));

        $this->get(route('panel.soporte.index'))->assertOk()
            ->assertSee('data-recorrido-reiniciar', false)
            ->assertSee('Volver a ver las guías');

        $modulo = file_get_contents(resource_path('js/comun/recorrido.js'));
        $this->assertStringContainsString('[data-recorrido-reiniciar]', $modulo);
        $this->assertStringContainsString('removeItem(CLAVE)', $modulo);
    }

    public function test_el_recorrido_se_inicia_en_el_panel_y_en_la_vitrina(): void
    {
        $modulo = file_get_contents(resource_path('js/comun/recorrido.js'));
        $this->assertStringContainsString('export function iniciarRecorrido', $modulo);
        $this->assertStringNotContainsString('innerHTML', $modulo);
        $this->assertStringContainsString('localStorage', $modulo);

        foreach (['js/comun/interfaz.js', 'js/vitrina/vitrina.js'] as $archivo) {
            $this->assertStringContainsString('iniciarRecorrido()', file_get_contents(resource_path($archivo)), $archivo);
        }
    }
}
