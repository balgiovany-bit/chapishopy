<?php

namespace Tests\Feature\Vitrina;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/** La búsqueda es un endpoint caro: lleva limitación de tasa. */
class LimiteBusquedaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_la_busqueda_tiene_limite_de_tasa(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $url = route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => 'cafe']);

        foreach (range(1, 30) as $intento) {
            $this->get($url)->assertOk();
        }

        $this->get($url)->assertTooManyRequests();
        // La portada no comparte el límite de la búsqueda.
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk();
    }
}
