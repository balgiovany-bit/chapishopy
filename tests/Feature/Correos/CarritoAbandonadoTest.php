<?php

namespace Tests\Feature\Correos;

use App\Mail\RecordatorioCarrito;
use App\Models\Carrito;
use App\Models\Cliente;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Carrito abandonado: un solo recordatorio por carrito activo sin actividad
 * por más de un día, y solo a un cliente con el correo verificado que aceptó
 * recibirlos. Lo registra recordatorio_enviado_at.
 */
class CarritoAbandonadoTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private function carritoDe(Tienda $tienda, string $email, bool $verificado = true, bool $acepta = true): Carrito
    {
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café '.$email, '85.00', 5));
        $this->llenarCarrito($tienda, $variante);

        return $this->enTienda($tienda, function () use ($email, $verificado, $acepta) {
            $cliente = Cliente::create(['nombre' => 'Cliente', 'email' => $email, 'password' => 'secreto-largo-123', 'acepta_marketing' => $acepta]);
            $cliente->forceFill(['email_verified_at' => $verificado ? now() : null])->save();
            $carrito = Carrito::latest('id')->firstOrFail();
            $carrito->forceFill(['cliente_id' => $cliente->id])->save();

            return $carrito;
        });
    }

    public function test_se_envia_un_solo_recordatorio_y_solo_a_quien_lo_acepto(): void
    {
        Mail::fake();
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $valido = $this->carritoDe($cafe, 'acepta@correo.test');
        $this->carritoDe($cafe, 'sin-verificar@correo.test', verificado: false);
        $this->carritoDe($cafe, 'no-acepta@correo.test', acepta: false);
        $this->carritoDe($otra, 'otra@correo.test');

        // Antes de un día no se recuerda nada.
        $this->travel(20)->hours();
        $this->artisan('carritos:recordar-abandonados')->assertSuccessful();
        Mail::assertNothingSent();

        $this->travel(5)->hours();
        $this->artisan('carritos:recordar-abandonados')->assertSuccessful();
        $this->artisan('carritos:recordar-abandonados')->assertSuccessful();

        Mail::assertSent(RecordatorioCarrito::class, 2);
        Mail::assertSent(RecordatorioCarrito::class, fn (RecordatorioCarrito $correo) => $correo->hasTo('acepta@correo.test')
            && str_contains($correo->enlace, '/tienda/cafe-antigua/carrito'));
        Mail::assertSent(RecordatorioCarrito::class, fn (RecordatorioCarrito $correo) => $correo->hasTo('otra@correo.test')
            && str_contains($correo->enlace, '/tienda/otra/carrito'));
        $this->assertNotNull($this->enTienda($cafe, fn () => Carrito::find($valido->id)->recordatorio_enviado_at));
    }
}
