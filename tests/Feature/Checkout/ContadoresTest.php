<?php

namespace Tests\Feature\Checkout;

use App\Models\Contador;
use App\Servicios\Plataforma\ServicioTiendas;
use App\Servicios\ServicioContadores;
use Database\Seeders\PlanesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Los contadores de una tienda nacen con la tienda. La prueba de carga mostró
 * que, si la fila del contador se crea con el primer pedido, varias compras
 * simultáneas compiten por crearla con bloqueos de rango, MySQL aborta a unas
 * y deja esperando a otras hasta 50 segundos.
 */
class ContadoresTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_una_tienda_nueva_nace_con_sus_contadores(): void
    {
        $this->seed(PlanesSeeder::class);

        [$tienda] = app(ServicioTiendas::class)->registrar([
            'nombre_tienda' => 'Café Antigua', 'slug' => 'cafe-antigua', 'nombre_dueno' => 'Ana',
            'email_dueno' => 'ana@cafe.test', 'password' => 'una-contrasena-larga-1',
        ]);

        $claves = $this->enTienda($tienda, fn () => Contador::orderBy('clave')->pluck('valor', 'clave')->all());
        $this->assertEqualsCanonicalizing(ServicioContadores::CLAVES_DE_TIENDA, array_keys($claves));
        $this->assertSame([0], array_values(array_unique($claves)));
    }

    public function test_asegurar_es_idempotente_y_no_reinicia_un_contador(): void
    {
        $tienda = $this->crearTienda();

        $this->enTienda($tienda, function () {
            $contadores = app(ServicioContadores::class);
            $contadores->asegurar();
            DB::transaction(fn () => $contadores->siguiente(ServicioContadores::PEDIDOS));
            $contadores->asegurar();

            $this->assertSame(1, Contador::where('clave', ServicioContadores::PEDIDOS)->value('valor'));
            $this->assertSame(count(ServicioContadores::CLAVES_DE_TIENDA), Contador::count());
        });
    }
}
