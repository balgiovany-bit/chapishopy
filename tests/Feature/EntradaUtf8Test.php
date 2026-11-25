<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Bytes que no son UTF-8 válido (por ejemplo "López" en Latin-1) llegaban
 * hasta MySQL y producían un error 500. Se rechazan antes, con 400, en
 * cualquier campo, incluidos los anidados y los de la URL.
 */
class EntradaUtf8Test extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_un_formulario_con_bytes_invalidos_se_rechaza_con_400(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->post(route('vitrina.checkout.store', ['tienda' => 'cafe-antigua']), ['nombre' => "Ana L\xF3pez"])->assertStatus(400);
        $this->post(route('vitrina.checkout.store', ['tienda' => 'cafe-antigua']), ['opciones' => ['valor' => "\xC3\x28"]])->assertStatus(400);
        $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua']).'?q=caf%E9')->assertStatus(400);
    }

    public function test_el_texto_con_tildes_bien_codificado_pasa(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->get(route('vitrina.buscar', ['tienda' => 'cafe-antigua', 'q' => 'café señorío']))->assertOk();
    }
}
