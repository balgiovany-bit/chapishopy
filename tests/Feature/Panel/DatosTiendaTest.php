<?php

namespace Tests\Feature\Panel;

use App\Enums\RegimenFiscal;
use App\Models\Departamento;
use App\Models\Municipio;
use Database\Seeders\UbicacionesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class DatosTiendaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_el_catalogo_trae_22_departamentos_y_340_municipios(): void
    {
        $this->seed(UbicacionesSeeder::class);
        $this->seed(UbicacionesSeeder::class);

        $this->assertSame(22, Departamento::count());
        $this->assertSame(340, Municipio::count());
        $this->assertSame(33, Departamento::where('codigo', '13')->sole()->municipios()->count());
    }

    public function test_el_dueno_guarda_datos_fiscales_y_ubicacion(): void
    {
        $dueno = $this->crearDueno();
        $municipio = Municipio::factory()->create();

        $this->actingAs($dueno)->put(route('panel.tienda.update'), [
            'nombre' => 'Café Antigua',
            'nit' => '1234567-k',
            'regimen_fiscal' => 'pequeno_contribuyente',
            'departamento_id' => $municipio->departamento_id,
            'municipio_id' => $municipio->id,
            'direccion' => '4a. avenida 5-10',
        ])->assertRedirect(route('panel.tienda.edit'))->assertSessionHasNoErrors();

        $tienda = $dueno->tienda->refresh();
        $this->assertSame('1234567K', $tienda->nit);
        $this->assertSame(RegimenFiscal::PequenoContribuyente, $tienda->regimen_fiscal);
        $this->assertSame($municipio->id, $tienda->municipio_id);
    }

    public function test_el_municipio_debe_pertenecer_al_departamento(): void
    {
        $dueno = $this->crearDueno();
        $municipio = Municipio::factory()->create();
        $otroDepartamento = Departamento::factory()->create();

        $this->actingAs($dueno)->put(route('panel.tienda.update'), [
            'nombre' => 'Café Antigua',
            'regimen_fiscal' => 'general',
            'departamento_id' => $otroDepartamento->id,
            'municipio_id' => $municipio->id,
        ])->assertSessionHasErrors('municipio_id');
    }

    public function test_un_nit_con_formato_invalido_se_rechaza(): void
    {
        $this->actingAs($this->crearDueno())->put(route('panel.tienda.update'), [
            'nombre' => 'Café Antigua',
            'regimen_fiscal' => 'general',
            'nit' => 'ABC-123',
        ])->assertSessionHasErrors('nit');
    }
}
