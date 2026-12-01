<?php

namespace Tests\Feature\Catalogo;

use App\Models\Plan;
use App\Models\Producto;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioVariantes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 2: una tienda publica un producto con dos
 * opciones y seis variantes con foto, y el límite del plan rechaza la séptima.
 */
class CierreFaseDosTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_producto_con_dos_opciones_y_seis_variantes_se_publica_y_la_septima_se_rechaza(): void
    {
        $tienda = Tienda::factory()->create();
        Suscripcion::factory()->for($tienda)->for(Plan::factory()->state([
            'limite_variantes_producto' => 6,
            'limite_imagenes_producto' => 3,
        ]))->create();
        $dueno = User::factory()->for($tienda)->dueno()->conDosFactores()->create();

        // 1. El producto se crea con dos opciones: Talla (3 valores) × Color (2 valores), dentro de su categoría.
        $categoria = $this->enTienda($tienda, fn () => app(ServicioCategorias::class)->crear(['nombre' => 'Camisas']));
        $this->actingAs($dueno)->post(route('panel.productos.store'), [
            'nombre' => 'Camisa típica bordada',
            'categoria_id' => $categoria->id,
            'tiene_opciones' => '1',
            'opciones' => [
                ['nombre' => 'Talla', 'valores' => 'S, M, G'],
                ['nombre' => 'Color', 'valores' => 'Rojo, Azul'],
            ],
        ])->assertRedirect();

        $producto = $this->enTienda($tienda, fn () => Producto::sole());
        $this->assertFalse($producto->activo, 'Un producto nuevo nace sin publicar.');

        // 2. El generador propone las 6 combinaciones y se crean todas.
        $combinaciones = $this->enTienda($tienda, fn () => app(ServicioVariantes::class)->combinacionesFaltantes($producto));
        $this->assertCount(6, $combinaciones);

        $this->actingAs($dueno)->post(route('panel.productos.variantes.generar', $producto), [
            'combinaciones' => array_column($combinaciones, 'huella'),
            'precio' => '185.00',
            'stock' => 4,
        ])->assertRedirect(route('panel.productos.edit', $producto))->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($producto) {
            $variantes = $producto->variantes()->get();
            $this->assertCount(6, $variantes);
            $this->assertCount(6, $variantes->pluck('huella')->unique());
            $this->assertSame(['185.00'], $variantes->pluck('precio')->unique()->values()->all());
        });

        // 3. Foto del producto.
        $this->actingAs($dueno)->post(route('panel.productos.imagenes.store', $producto), [
            'imagenes' => [UploadedFile::fake()->image('camisa.jpg', 800, 800)],
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->enTienda($tienda, fn () => $producto->imagenes()->count()));

        // 4. Se publica.
        $this->actingAs($dueno)->post(route('panel.productos.publicar', $producto))->assertSessionHasNoErrors();
        $this->assertTrue($this->enTienda($tienda, fn () => $producto->refresh()->activo));

        // 5. Una talla nueva abre combinaciones, pero el plan rechaza la séptima variante.
        $opcionTalla = $this->enTienda($tienda, fn () => $producto->opciones()->where('nombre', 'Talla')->sole());
        $this->actingAs($dueno)->post(route('panel.productos.opciones.valores', [$producto, $opcionTalla]), ['valores' => 'XL'])
            ->assertSessionHasNoErrors();

        $nuevas = $this->enTienda($tienda, fn () => app(ServicioVariantes::class)->combinacionesFaltantes($producto));
        $this->assertCount(2, $nuevas);

        $this->actingAs($dueno)->post(route('panel.productos.variantes.generar', $producto), [
            'combinaciones' => [$nuevas[0]['huella']],
            'precio' => '185.00',
            'stock' => 1,
        ])->assertSessionHas('error');

        $this->assertSame(6, $this->enTienda($tienda, fn () => $producto->variantes()->count()));
    }
}
