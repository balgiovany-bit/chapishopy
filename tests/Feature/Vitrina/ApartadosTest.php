<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EstadoApartado;
use App\Models\Apartado;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Pedidos\ServicioApartados;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Apartados (pedido del usuario, 02/12/2026): productos que no se compran en
 * línea, como armas y municiones. El comprador con cuenta aparta unidades en
 * una sucursal; el stock queda reservado unos días; paga y recoge en la
 * tienda, que lo marca entregado. Si se cancela o vence, el stock vuelve.
 */
class ApartadosTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    private Producto $pistola;

    private PuntoRetiro $sucursal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'armeria']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->pistola = $this->crearProductoSimple($this->tienda, 'Pistola 9 mm', '6850.00', 5, datos: ['solo_apartado' => true]);
        $this->sucursal = $this->crearPuntoRetiro($this->tienda, 'Sala de ventas zona 1');
    }

    private function ruta(string $nombre, array $parametros = []): string
    {
        return route($nombre, ['tienda' => 'armeria'] + $parametros);
    }

    private function apartar(string $email = 'ana@correo.test', int $cantidad = 2, array $cambios = [])
    {
        $cliente = $this->compradorCon($this->tienda, $email);

        return $this->actingAs($cliente, 'cliente')->post($this->ruta('vitrina.apartados.store'), $cambios + [
            'llave_idempotencia' => (string) Str::uuid(),
            'variante_id' => $this->varianteDe($this->pistola)->id,
            'cantidad' => $cantidad,
            'punto_retiro_id' => $this->sucursal->id,
        ]);
    }

    private function stock(): int
    {
        return $this->enTienda($this->tienda, fn () => Variante::where('producto_id', $this->pistola->id)->value('stock'));
    }

    private function apartados()
    {
        return $this->enTienda($this->tienda, fn () => Apartado::orderBy('id')->get());
    }

    public function test_la_ficha_ofrece_apartar_y_las_sucursales_y_no_el_carrito(): void
    {
        $this->get($this->ruta('vitrina.producto', ['producto' => $this->pistola->slug]))->assertOk()
            ->assertSee('Solo se aparta')
            ->assertSee('Sala de ventas zona 1')
            ->assertSee('Ingrese para apartar')
            ->assertDontSee('Agregar al carrito');

        // El servidor tampoco lo deja entrar al carrito.
        $this->post($this->ruta('vitrina.carrito.agregar'), ['variante_id' => $this->varianteDe($this->pistola)->id, 'cantidad' => 1])
            ->assertSessionHasErrors('variante_id');
    }

    public function test_un_producto_que_pasa_a_solo_apartado_no_se_compra_aunque_ya_este_en_el_carrito(): void
    {
        $funda = $this->crearProductoSimple($this->tienda, 'Funda', '350.00', 10);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '25.00');
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($funda));
        $this->enTienda($this->tienda, fn () => $funda->forceFill(['solo_apartado' => true])->save());

        $this->pagar($this->tienda, $token, $this->datosCheckout())->assertSessionHasErrors();
        $this->assertCount(0, $this->pedidosDe($this->tienda));
    }

    public function test_el_comprador_aparta_y_el_stock_queda_reservado(): void
    {
        $this->enTienda($this->tienda, fn () => app(ServicioApartados::class)->guardarDias(5));

        $this->apartar()->assertRedirect($this->ruta('vitrina.cuenta.show').'#apartados')->assertSessionHas('exito');

        $apartado = $this->apartados()->sole();
        $this->assertSame(EstadoApartado::Activo, $apartado->estado);
        $this->assertSame(1, $apartado->numero);
        $this->assertSame(2, $apartado->cantidad);
        $this->assertSame('6850.00', $apartado->precio_unitario);
        $this->assertSame('Pistola 9 mm', $apartado->nombre_producto);
        $this->assertTrue($apartado->vence_at->between(now()->addDays(5)->subMinute(), now()->addDays(5)->addMinute()));
        $this->assertSame(3, $this->stock());

        $this->get($this->ruta('vitrina.cuenta.show'))->assertOk()
            ->assertSee('Mis apartados')
            ->assertSee('Apartado #1')
            ->assertSee($apartado->codigo())
            ->assertSee('Sala de ventas zona 1');
    }

    public function test_el_doble_envio_no_aparta_dos_veces(): void
    {
        $llave = (string) Str::uuid();
        $this->apartar(cambios: ['llave_idempotencia' => $llave]);
        $this->apartar(cambios: ['llave_idempotencia' => $llave]);

        $this->assertCount(1, $this->apartados());
        $this->assertSame(3, $this->stock());
    }

    public function test_no_se_aparta_sin_cuenta_ni_mas_de_lo_que_hay_ni_en_otra_tienda(): void
    {
        $this->post($this->ruta('vitrina.apartados.store'), [
            'llave_idempotencia' => (string) Str::uuid(), 'variante_id' => $this->varianteDe($this->pistola)->id,
            'cantidad' => 1, 'punto_retiro_id' => $this->sucursal->id,
        ])->assertRedirect($this->ruta('vitrina.cuenta.ingresar'));

        $this->apartar(cantidad: 6)->assertSessionHasErrors('cantidad');

        $ajena = $this->crearPuntoRetiro($this->otra, 'Sucursal ajena');
        $this->apartar(cambios: ['punto_retiro_id' => $ajena->id])->assertSessionHasErrors('punto_retiro_id');

        // Un producto que se compra en línea no se aparta.
        $funda = $this->crearProductoSimple($this->tienda, 'Funda', '350.00', 10);
        $this->apartar(cambios: ['variante_id' => $this->varianteDe($funda)->id])->assertSessionHasErrors('variante_id');

        $this->assertCount(0, $this->apartados());
        $this->assertSame(5, $this->stock());
    }

    public function test_cada_comprador_tiene_un_tope_de_apartados_activos(): void
    {
        $this->enTienda($this->tienda, fn () => Variante::where('producto_id', $this->pistola->id)->update(['stock' => 50]));

        foreach (range(1, ServicioApartados::MAXIMO_ACTIVOS) as $vez) {
            $this->apartar(cantidad: 1)->assertSessionHasNoErrors();
        }
        $this->apartar(cantidad: 1)->assertSessionHasErrors('variante_id');
    }

    public function test_el_comprador_cancela_y_el_stock_vuelve(): void
    {
        $this->apartar();
        $apartado = $this->apartados()->sole();

        $this->post($this->ruta('vitrina.apartados.cancelar', ['numero' => $apartado->numero]))->assertRedirect()->assertSessionHas('exito');
        $this->post($this->ruta('vitrina.apartados.cancelar', ['numero' => $apartado->numero]))->assertRedirect();

        $this->assertSame(EstadoApartado::Cancelado, $apartado->refresh()->estado);
        $this->assertSame(5, $this->stock(), 'Cancelar dos veces devuelve el stock una sola vez.');

        // El apartado de otro comprador no se toca.
        $this->apartar('beto@correo.test');
        $deBeto = $this->apartados()->last();
        $this->actingAs($this->compradorCon($this->tienda, 'ana@correo.test'), 'cliente')
            ->post($this->ruta('vitrina.apartados.cancelar', ['numero' => $deBeto->numero]))->assertNotFound();
        $this->assertSame(EstadoApartado::Activo, $deBeto->refresh()->estado);
    }

    public function test_la_tienda_lo_entrega_desde_el_panel_y_el_empleado_solo_consulta(): void
    {
        $this->apartar();
        $apartado = $this->apartados()->sole();
        $dueno = $this->duenoDe($this->tienda);

        $this->actingAs($dueno, 'web')->get(route('panel.apartados.index'))->assertOk()
            ->assertSee('Apartado #1')->assertSee('Pistola 9 mm')->assertSee($apartado->codigo());

        $empleado = $this->crearEmpleado($this->tienda);
        $this->actingAs($empleado, 'web')->get(route('panel.apartados.index'))->assertOk();
        $this->actingAs($empleado, 'web')->post(route('panel.apartados.entregar', $apartado))->assertForbidden();

        $this->actingAs($dueno, 'web')->post(route('panel.apartados.entregar', $apartado))->assertRedirect()->assertSessionHas('exito');
        $this->assertSame(EstadoApartado::Entregado, $apartado->refresh()->estado);
        $this->assertSame(3, $this->stock(), 'Entregado: las unidades ya salieron.');

        // Ya entregado no se cancela.
        $this->actingAs($dueno, 'web')->post(route('panel.apartados.cancelar', $apartado))->assertSessionHas('error');
        $this->assertSame(3, $this->stock());
    }

    public function test_un_apartado_de_otra_tienda_da_403_en_el_panel(): void
    {
        $this->apartar();
        $apartado = $this->apartados()->sole();
        $ajeno = $this->duenoDe($this->otra);

        $this->actingAs($ajeno, 'web')->post(route('panel.apartados.entregar', $apartado))->assertForbidden();
        $this->actingAs($ajeno, 'web')->get(route('panel.apartados.index'))->assertOk()->assertDontSee('Pistola 9 mm');
        $this->assertSame(EstadoApartado::Activo, $apartado->refresh()->estado);
    }

    public function test_al_vencer_el_stock_vuelve_una_sola_vez(): void
    {
        $this->apartar();
        $apartado = $this->apartados()->sole();
        $this->enTienda($this->tienda, fn () => $apartado->forceFill(['vence_at' => now()->subMinute()])->save());

        Artisan::call('apartados:vencer');
        Artisan::call('apartados:vencer');

        $this->assertSame(EstadoApartado::Vencido, $apartado->refresh()->estado);
        $this->assertSame(5, $this->stock());
        $this->assertSame(0, Artisan::call('inventario:verificar'));
    }

    public function test_la_tienda_elige_cuantos_dias_dura_un_apartado(): void
    {
        $dueno = $this->duenoDe($this->tienda);

        $this->actingAs($dueno, 'web')->put(route('panel.apartados.dias'), ['dias' => 7])->assertSessionHasNoErrors();
        $this->actingAs($dueno, 'web')->put(route('panel.apartados.dias'), ['dias' => 30])->assertSessionHasErrors('dias');

        $this->assertSame(7, $this->enTienda($this->tienda, fn () => app(ServicioApartados::class)->diasVigencia()));
        $this->assertSame(3, $this->enTienda($this->otra, fn () => app(ServicioApartados::class)->diasVigencia()));
    }

    public function test_el_dueno_marca_un_producto_como_solo_apartado(): void
    {
        $funda = $this->crearProductoSimple($this->tienda, 'Revólver .38', '5200.00', 3);
        $dueno = $this->duenoDe($this->tienda);

        $this->actingAs($dueno, 'web')->get(route('panel.productos.edit', $funda))->assertOk()->assertSee('Solo se aparta');
        $this->actingAs($dueno, 'web')->put(route('panel.productos.update', $funda), [
            'nombre' => 'Revólver .38', 'solo_apartado' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($funda->refresh()->solo_apartado);
    }
}
