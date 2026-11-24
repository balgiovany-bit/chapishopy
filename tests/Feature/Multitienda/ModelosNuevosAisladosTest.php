<?php

namespace Tests\Feature\Multitienda;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Municipio;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Los modelos operativos de identidad y tenencia de la fase 1 quedan aislados
 * por el mismo ámbito que cualquier otro: lo de una tienda no se ve desde otra.
 */
class ModelosNuevosAisladosTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function contexto(): ContextoTienda
    {
        return app(ContextoTienda::class);
    }

    public function test_los_clientes_de_una_tienda_no_se_ven_desde_otra(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();

        $clienteA = $this->contexto()->ejecutarEn($tiendaA, fn () => Cliente::create([
            'nombre' => 'Ana', 'email' => 'ana@correo.test', 'password' => 'Clave-Segura-1',
        ]));

        $this->contexto()->ejecutarEn($tiendaB, function () use ($clienteA) {
            $this->assertNull(Cliente::find($clienteA->id));
            $this->assertSame(0, Cliente::count());
        });
        $this->assertSame($tiendaA->id, $clienteA->tienda_id);
    }

    public function test_el_mismo_correo_puede_ser_cliente_de_dos_tiendas(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();
        $datos = ['nombre' => 'Ana', 'email' => 'ana@correo.test', 'password' => 'Clave-Segura-1'];

        $this->contexto()->ejecutarEn($tiendaA, fn () => Cliente::create($datos));
        $enB = $this->contexto()->ejecutarEn($tiendaB, fn () => Cliente::create($datos));

        $this->assertTrue($enB->exists);
    }

    public function test_las_direcciones_de_cliente_quedan_aisladas(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();
        $municipio = Municipio::factory()->create();

        $direccion = $this->contexto()->ejecutarEn($tiendaA, function () use ($municipio) {
            $cliente = Cliente::create(['nombre' => 'Ana', 'email' => 'ana@correo.test', 'password' => 'Clave-Segura-1']);
            $direccion = new DireccionCliente([
                'nombre_contacto' => 'Ana',
                'telefono' => '55554444',
                'departamento_id' => $municipio->departamento_id,
                'municipio_id' => $municipio->id,
                'direccion' => '4a avenida 5-10 zona 1',
                'referencia' => 'Portón verde frente a la iglesia',
            ]);
            $direccion->cliente()->associate($cliente);
            $direccion->save();

            return $direccion;
        });

        $this->contexto()->ejecutarEn($tiendaB, fn () => $this->assertNull(DireccionCliente::find($direccion->id)));
        $this->assertSame($tiendaA->id, $direccion->tienda_id);
    }

    public function test_configuraciones_y_apariencia_son_de_cada_tienda(): void
    {
        $tiendaA = $this->crearTienda();
        $tiendaB = $this->crearTienda();

        $this->contexto()->ejecutarEn($tiendaA, fn () => TiendaConfiguracion::create(['clave' => 'monto_minimo', 'valor' => '50.00']));
        $this->contexto()->ejecutarEn($tiendaB, fn () => TiendaConfiguracion::create(['clave' => 'monto_minimo', 'valor' => '75.00']));

        $this->contexto()->ejecutarEn($tiendaA, function () {
            $this->assertSame(['50.00'], TiendaConfiguracion::pluck('valor')->all());
            $this->assertNotNull(TiendaApariencia::first(), 'Toda tienda nace con su apariencia.');
            $this->assertSame(1, TiendaApariencia::count());
        });
    }
}
