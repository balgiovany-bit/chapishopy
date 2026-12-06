<?php

namespace Tests\Feature\Panel;

use App\Mail\ResumenStockBajo;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioAvisoStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Aviso de poco stock con el mínimo de cada tienda (05/12/2026, el usuario
 * eligió «uno por tienda», sin cambiar el modelo: va en tienda_configuraciones).
 * La campanita avisa al cruzar el mínimo; si la tienda lo pide, un resumen por
 * correo al dueño una vez al día.
 */
class AvisoStockTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $cafe;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        config(['plataforma.stock_bajo' => 3]);
        $this->crearUbicaciones();
        $this->cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        foreach ([$this->cafe, $this->otra] as $tienda) {
            $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        }
    }

    private function guardar(User $usuario, array $datos): TestResponse
    {
        return $this->actingAs($usuario)->put(route('panel.tienda.aviso-stock'), $datos);
    }

    private function comprar(Tienda $tienda, Variante $variante, int $cantidad): void
    {
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, $cantidad), $this->datosCheckout())->assertRedirect();
        $this->flushSession();
    }

    private function avisosDeStock(User $usuario): int
    {
        return $usuario->notifications()->get()->where('data.tipo', 'stock_bajo')->count();
    }

    public function test_el_dueno_fija_su_minimo_y_la_campanita_lo_usa(): void
    {
        $dueno = $this->duenoDe($this->cafe);
        $this->guardar($dueno, ['minimo' => 10, 'correo' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['minimo' => 10, 'correo' => true], $this->enTienda($this->cafe, fn () => app(ServicioAvisoStock::class)->ajustes()));

        // De 12 a 9 cruza el 10 de esta tienda (con el 3 de la plataforma no avisaría).
        $this->comprar($this->cafe, $this->varianteDe($this->crearProductoSimple($this->cafe, 'Taza de barro', '60.00', 12)), 3);
        $this->assertSame(1, $this->avisosDeStock($dueno));

        // La otra tienda sigue con el mínimo de la plataforma.
        $duenoOtra = $this->duenoDe($this->otra);
        $this->comprar($this->otra, $this->varianteDe($this->crearProductoSimple($this->otra, 'Jarro', '60.00', 12)), 3);
        $this->assertSame(0, $this->avisosDeStock($duenoOtra));
    }

    public function test_con_cero_solo_avisa_cuando_se_agota(): void
    {
        $dueno = $this->duenoDe($this->cafe);
        $this->guardar($dueno, ['minimo' => 0]);
        $variante = $this->varianteDe($this->crearProductoSimple($this->cafe, 'Taza de barro', '60.00', 3));

        $this->comprar($this->cafe, $variante, 2);
        $this->assertSame(0, $this->avisosDeStock($dueno));
        $this->comprar($this->cafe, $variante, 1);
        $this->assertSame(1, $this->avisosDeStock($dueno));
    }

    public function test_solo_el_dueno_lo_cambia_y_con_valores_validos(): void
    {
        $dueno = $this->duenoDe($this->cafe);
        $this->guardar($dueno, ['minimo' => -1])->assertSessionHasErrors('minimo');
        $this->guardar($dueno, ['minimo' => 1000])->assertSessionHasErrors('minimo');
        $this->guardar($dueno, ['minimo' => 'muchos'])->assertSessionHasErrors('minimo');

        $this->guardar($this->crearEmpleado($this->cafe), ['minimo' => 5])->assertForbidden();
        $this->assertSame(3, $this->enTienda($this->cafe, fn () => app(ServicioAvisoStock::class)->ajustes()['minimo']));
    }

    public function test_el_resumen_diario_llega_al_dueno_una_vez_al_dia(): void
    {
        Mail::fake();
        $this->guardar($this->duenoDe($this->cafe), ['minimo' => 5, 'correo' => '1']);
        $this->guardar($this->duenoDe($this->otra), ['minimo' => 5]);
        $this->crearProductoSimple($this->cafe, 'Taza de barro', '60.00', 2);
        $this->crearProductoSimple($this->cafe, 'Plato hondo', '60.00', 40);
        $this->crearProductoSimple($this->otra, 'Jarro', '60.00', 1);

        $this->artisan('inventario:resumen-stock-bajo')->assertSuccessful();
        $this->artisan('inventario:resumen-stock-bajo')->assertSuccessful();

        Mail::assertSent(ResumenStockBajo::class, 1);
        Mail::assertSent(ResumenStockBajo::class, function (ResumenStockBajo $correo) {
            $html = $correo->render();

            return $correo->hasTo($this->duenoDe($this->cafe)->email)
                && str_contains($html, 'Taza de barro') && ! str_contains($html, 'Plato hondo') && ! str_contains($html, 'Jarro');
        });
    }

    public function test_sin_poco_stock_no_hay_correo(): void
    {
        Mail::fake();
        $this->guardar($this->duenoDe($this->cafe), ['minimo' => 5, 'correo' => '1']);
        $this->crearProductoSimple($this->cafe, 'Plato hondo', '60.00', 40);

        $this->artisan('inventario:resumen-stock-bajo')->assertSuccessful();

        Mail::assertNothingSent();
    }

    public function test_el_tablero_y_mi_tienda_usan_el_minimo_de_la_tienda(): void
    {
        $dueno = $this->duenoDe($this->cafe);
        $this->guardar($dueno, ['minimo' => 10]);
        $this->crearProductoSimple($this->cafe, 'Taza de barro', '60.00', 8);

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()->assertSee('Taza de barro');
        $this->actingAs($dueno)->get(route('panel.tienda.edit'))->assertOk()
            ->assertSee('Aviso de poco stock')->assertSee(route('panel.tienda.aviso-stock'), false);
    }
}
