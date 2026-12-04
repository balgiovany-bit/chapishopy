<?php

namespace Tests\Feature\Pagos;

use App\Models\ComprobanteTransferencia;
use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Inspección de seguridad del 03/12/2026, hallazgo 2 (el usuario autorizó el
 * cambio): un comprobante bancario trae nombres, cuentas y montos. No va al
 * volumen público que sirve Nginx, sino a un disco privado, y solo lo entrega
 * la aplicación a quien puede ver el pedido. Una dirección copiada no sirve
 * sin sesión.
 */
class ComprobantesPrivadosTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $cafe;

    private Tienda $textiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->textiles = $this->crearTiendaPublica(['slug' => 'textiles']);
    }

    /** @return array{0: Pedido, 1: ComprobanteTransferencia} */
    private function pedidoConComprobante(Tienda $tienda, bool $preparar = true): array
    {
        if ($preparar) {
            $this->habilitarTransferencia($tienda);
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($tienda)->last();

        $url = URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
        $this->post($url, ['comprobante' => UploadedFile::fake()->image('boleta.jpg', 900, 1200)])->assertSessionHasNoErrors();
        $this->flushSession();

        return [$pedido, $this->enTienda($tienda, fn () => ComprobanteTransferencia::latest('id')->firstOrFail())];
    }

    private function urlImagen(Pedido $pedido, ComprobanteTransferencia $comprobante, int $ancho = 800): string
    {
        return route('panel.comprobantes.imagen', [$pedido, $comprobante, $ancho]);
    }

    public function test_el_comprobante_se_guarda_en_el_disco_privado(): void
    {
        [, $comprobante] = $this->pedidoConComprobante($this->cafe);

        $this->assertStringStartsWith('tiendas/'.$this->cafe->id.'/comprobantes/', $comprobante->public_id);
        Storage::disk('comprobantes')->assertExists($comprobante->public_id.'/800.webp');
        $this->assertStringNotContainsString(storage_path('app/public'), Storage::disk('comprobantes')->path(''));
    }

    public function test_el_equipo_de_la_tienda_ve_el_comprobante_por_la_aplicacion(): void
    {
        [$pedido, $comprobante] = $this->pedidoConComprobante($this->cafe);

        $respuesta = $this->actingAs($this->duenoDe($this->cafe), 'web')->get($this->urlImagen($pedido, $comprobante))->assertOk();
        $this->assertSame('image/webp', $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $respuesta->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $respuesta->headers->get('Cache-Control'));
        $this->assertSame(Storage::disk('comprobantes')->get($comprobante->public_id.'/800.webp'), $respuesta->getContent());

        $this->actingAs($this->duenoDe($this->cafe), 'web')->get($this->urlImagen($pedido, $comprobante, 1600))->assertOk();

        $this->actingAs($this->duenoDe($this->cafe), 'web')->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee($this->urlImagen($pedido, $comprobante, 400), false)
            ->assertSee($this->urlImagen($pedido, $comprobante, 1600), false)
            ->assertDontSee('storage/imagenes/'.$comprobante->public_id, false);
    }

    public function test_sin_sesion_no_se_ve(): void
    {
        [$pedido, $comprobante] = $this->pedidoConComprobante($this->cafe);

        $this->get($this->urlImagen($pedido, $comprobante))->assertRedirect();
        $this->get('/storage/imagenes/'.$comprobante->public_id.'/800.webp')->assertNotFound();
    }

    public function test_otra_tienda_no_ve_el_comprobante(): void
    {
        [$pedido, $comprobante] = $this->pedidoConComprobante($this->cafe);

        $this->actingAs($this->duenoDe($this->textiles), 'web')->get($this->urlImagen($pedido, $comprobante))->assertForbidden();
    }

    public function test_el_comprobante_debe_ser_de_ese_pedido(): void
    {
        [$pedidoA] = $this->pedidoConComprobante($this->cafe);
        [, $comprobanteB] = $this->pedidoConComprobante($this->cafe, preparar: false);

        $this->actingAs($this->duenoDe($this->cafe), 'web')->get($this->urlImagen($pedidoA, $comprobanteB))->assertNotFound();
    }

    public function test_solo_los_anchos_que_existen(): void
    {
        [$pedido, $comprobante] = $this->pedidoConComprobante($this->cafe);

        $this->actingAs($this->duenoDe($this->cafe), 'web')
            ->get(route('panel.pedidos.show', $pedido).'/comprobantes/'.$comprobante->id.'/imagen/123')
            ->assertNotFound();
    }

    public function test_el_comando_mueve_los_comprobantes_viejos_del_volumen_publico(): void
    {
        Storage::fake('imagenes');
        $viejo = 'tiendas/'.$this->cafe->id.'/comprobantes/'.Str::lower((string) Str::ulid());
        $foto = 'tiendas/'.$this->cafe->id.'/productos/'.Str::lower((string) Str::ulid());
        foreach ([400, 800, 1600] as $ancho) {
            Storage::disk('imagenes')->put("{$viejo}/{$ancho}.webp", "comprobante-{$ancho}");
            Storage::disk('imagenes')->put("{$foto}/{$ancho}.webp", "foto-{$ancho}");
        }

        $this->artisan('comprobantes:privatizar')->expectsOutputToContain('1 comprobante')->assertSuccessful();
        Storage::disk('imagenes')->assertExists("{$viejo}/800.webp");
        Storage::disk('comprobantes')->assertMissing("{$viejo}/800.webp");

        $this->artisan('comprobantes:privatizar', ['--confirmar' => true])->assertSuccessful();
        Storage::disk('comprobantes')->assertExists("{$viejo}/400.webp");
        $this->assertSame('comprobante-1600', Storage::disk('comprobantes')->get("{$viejo}/1600.webp"));
        Storage::disk('imagenes')->assertMissing("{$viejo}/800.webp");
        Storage::disk('imagenes')->assertExists("{$foto}/800.webp");
        Storage::disk('comprobantes')->assertMissing("{$foto}/800.webp");
    }
}
