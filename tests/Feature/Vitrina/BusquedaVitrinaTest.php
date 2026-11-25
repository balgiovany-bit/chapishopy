<?php

namespace Tests\Feature\Vitrina;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Búsqueda con el índice de texto completo de MySQL.
 *
 * InnoDB actualiza ese índice al confirmar la transacción, así que estas
 * pruebas no pueden correr dentro de la transacción de RefreshDatabase:
 * confirman de verdad y vacían las tablas al terminar.
 */
class BusquedaVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, DatabaseTruncation;

    protected function tearDown(): void
    {
        // Las demás pruebas corren en transacción sobre la misma base: no deben heredar estas filas.
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    public function test_busca_por_texto_completo_solo_en_la_tienda_de_la_url(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'cafe-xela']);
        $this->crearProductoSimple($cafe, 'Café de altura tostado oscuro', datos: ['descripcion_corta' => 'Cosecha de Acatenango']);
        $this->crearProductoSimple($cafe, 'Taza de barro');
        $this->crearProductoSimple($otra, 'Café de Huehuetenango');

        $respuesta = $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => 'cafe']))->assertOk();
        $respuesta->assertSee('Café de altura tostado oscuro')
            ->assertDontSee('Taza de barro')
            ->assertDontSee('Café de Huehuetenango');

        // Busca también en la descripción y por prefijo.
        $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => 'acaten']))
            ->assertSee('Café de altura tostado oscuro');
    }

    public function test_no_encuentra_productos_sin_publicar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Molinillo manual', publicar: false);

        $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => 'molinillo']))
            ->assertOk()
            ->assertDontSee('Molinillo manual')
            ->assertSee('Sin resultados');
    }

    public function test_los_operadores_y_terminos_cortos_no_rompen_la_consulta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café de altura');

        foreach (['"', '+-*', 'a', '()<>~', '@distance 3', str_repeat('x', 300)] as $consulta) {
            $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => $consulta]))->assertOk();
        }
    }
}
