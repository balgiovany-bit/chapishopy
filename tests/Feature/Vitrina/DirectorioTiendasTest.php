<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EstadoTienda;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Descripción y rubro de la tienda, y el directorio público de Chapishopy. Solo
 * aparecen tiendas publicadas con la suscripción al día; todo texto del
 * comercio se imprime escapado.
 */
class DirectorioTiendasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function datosTienda(Tienda $tienda, array $cambios = []): array
    {
        return $cambios + [
            'nombre' => $tienda->nombre,
            'regimen_fiscal' => $tienda->regimen_fiscal->value,
            'descripcion' => 'Café de altura tostado cada semana en Antigua.',
            'rubro' => 'alimentos',
        ];
    }

    public function test_el_dueno_describe_su_tienda_y_aparece_en_el_directorio_por_rubro(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela', 'nombre' => 'Textiles de Xela']);

        $this->actingAs($this->duenoDe($cafe))->put(route('panel.tienda.update'), $this->datosTienda($cafe))->assertSessionHasNoErrors();
        $this->actingAs($this->duenoDe($textiles))->put(route('panel.tienda.update'), $this->datosTienda($textiles, [
            'descripcion' => 'Güipiles y caminos de mesa tejidos a mano.', 'rubro' => 'artesania',
        ]))->assertSessionHasNoErrors();

        $this->get(route('directorio'))->assertOk()
            ->assertSeeInOrder(['Alimentos y bebidas', 'Café Antigua', 'Café de altura tostado cada semana en Antigua.'])
            ->assertSee('Textiles de Xela')
            ->assertSee(route('vitrina.portada', ['tienda' => 'cafe-antigua']), false);

        $this->get(route('directorio', ['rubro' => 'artesania']))->assertOk()
            ->assertSee('Textiles de Xela')
            ->assertDontSee('Café Antigua');
    }

    public function test_solo_aparecen_tiendas_publicadas_y_al_dia(): void
    {
        $this->crearTiendaPublica(['slug' => 'publica', 'nombre' => 'Tienda Pública']);
        $this->crearTienda(['slug' => 'borrador', 'nombre' => 'Tienda En Borrador', 'estado' => EstadoTienda::Borrador]);
        $this->crearTiendaPublica(['slug' => 'suspendida', 'nombre' => 'Tienda Suspendida', 'estado' => EstadoTienda::Suspendida]);
        $vencida = $this->crearTiendaPublica(['slug' => 'vencida', 'nombre' => 'Tienda Sin Pago']);
        Suscripcion::where('tienda_id', $vencida->id)->update(['termina_at' => now()->subMonths(2)]);

        $this->get(route('directorio'))->assertOk()
            ->assertSee('Tienda Pública')
            ->assertDontSee('Tienda En Borrador')
            ->assertDontSee('Tienda Suspendida')
            ->assertDontSee('Tienda Sin Pago');
    }

    public function test_un_rubro_invalido_se_rechaza_y_la_descripcion_se_escapa(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda($tienda, ['rubro' => 'casino']))->assertSessionHasErrors('rubro');
        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda($tienda, ['descripcion' => str_repeat('a', 301)]))->assertSessionHasErrors('descripcion');

        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda($tienda, ['descripcion' => '<script>alert(1)</script>']))->assertSessionHasNoErrors();
        $html = $this->get(route('directorio'))->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        $this->get(route('directorio', ['rubro' => '../../etc']))->assertSessionHasErrors('rubro');
    }

    public function test_la_vitrina_usa_la_descripcion_de_la_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->actingAs($this->duenoDe($tienda))->put(route('panel.tienda.update'), $this->datosTienda($tienda))->assertSessionHasNoErrors();

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk()
            ->assertSee('<meta name="description" content="Café de altura tostado cada semana en Antigua.">', false);
    }

    public function test_la_pagina_principal_enlaza_el_directorio(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);

        $this->get(route('inicio'))->assertOk()->assertSee(route('directorio'), false)->assertSee('Café Antigua');
    }
}
