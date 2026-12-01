<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\RubroTienda;
use App\Models\AdministradorPlataforma;
use App\Models\PedidoItem;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Tableros. El del comercio muestra sus ventas y lo que espera su atención,
 * solo de su tienda. El de la plataforma muestra agregados de todas las
 * tiendas (calculados tienda por tienda dentro de su ámbito), nunca filas de
 * un comercio.
 */
class TablerosTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    public function test_el_tablero_del_comercio_muestra_sus_ventas_y_lo_pendiente(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);

        $this->pedidoPagado($cafe, '85.00', 2);           // Q205.00 pagado, por despachar
        $this->pedidoPagado($cafe, '50.00', 1);           // Q85.00 pagado, por despachar
        $this->pedidoPagado($otra, '999.00', 1);          // De otra tienda: no cuenta

        // Un pedido por transferencia con su comprobante esperando revisión.
        $this->habilitarTransferencia($cafe);
        $variante = $this->varianteDe($this->crearProductoSimple($cafe, 'Taza', '40.00', 2));
        $this->pagar($cafe, $this->llenarCarrito($cafe, $variante), $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertRedirect();
        $this->flushSession();
        $pendiente = $this->pedidosDe($cafe)->last();
        $this->post(URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pendiente->numero]), [
            'comprobante' => UploadedFile::fake()->image('boleta.jpg'),
        ])->assertRedirect();

        // Stock bajo: la taza quedó con 1 unidad.
        $this->assertSame(1, $this->enTienda($cafe, fn () => Variante::find($variante->id)->stock));

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.inicio'))->assertOk()
            ->assertSee('Ventas de los últimos 30 días')
            ->assertSee('Q290.00')
            ->assertDontSee('Q999.00')
            ->assertSee('Pedidos por despachar')
            ->assertSee('Comprobantes por revisar')
            ->assertSee('Taza');
    }

    public function test_los_pasos_para_abrir_se_habilitan_en_orden(): void
    {
        $nueva = $this->crearTiendaPublica(['slug' => 'nueva', 'estado' => EstadoTienda::Borrador]);
        $lista = $this->crearTiendaFacturable('lista', atributos: ['rubro' => RubroTienda::Alimentos, 'telefono' => '55551234']);
        $this->crearProductoSimple($lista, 'Café de altura', categoria: $this->crearCategoria($lista, 'Cafés'));

        // Tienda recién creada: el primer paso pendiente es el tipo de tienda; lo que sigue espera.
        $this->actingAs($this->duenoDe($nueva))->get(route('panel.inicio'))->assertOk()
            ->assertSee('data-paso="rubro" data-estado="pendiente"', false)
            ->assertSee('data-paso="datos" data-estado="bloqueado"', false)
            ->assertSee('data-paso="productos" data-estado="bloqueado"', false)
            ->assertSee('data-paso="abrir" data-estado="bloqueado"', false)
            ->assertDontSee('Abrir mi tienda al público');

        // Lo hecho en otra tienda no adelanta los pasos de esta.
        $this->actingAs($this->duenoDe($lista), 'web')->get(route('panel.inicio'))->assertOk()
            ->assertSee('data-paso="rubro" data-estado="hecho"', false)
            ->assertSee('data-paso="productos" data-estado="hecho"', false)
            ->assertSee('data-paso="envios" data-estado="pendiente"', false);
    }

    public function test_la_plataforma_ve_solo_agregados_de_todas_las_tiendas(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $this->pedidoPagado($cafe, '85.00', 2, ['nombre' => 'Cliente Privado']);   // 205.00
        $this->pedidoPagado($otra, '50.00', 1);                                     // 85.00

        $admin = $this->crearAdministrador();
        $this->actingAs($admin, 'plataforma')->get(route('plataforma.inicio'))->assertOk()
            ->assertSee('Pedidos pagados en 30 días')
            ->assertSee('Q290.00')
            ->assertSee('Facturas emitidas')
            // Agregados, nunca datos de un comprador.
            ->assertDontSee('Cliente Privado');

        $this->assertInstanceOf(AdministradorPlataforma::class, $admin);
        $this->assertSame(1, $this->enTienda($cafe, fn () => PedidoItem::count()));
    }
}
