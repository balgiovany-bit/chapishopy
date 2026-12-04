<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use App\Servicios\Plataforma\ServicioTiendas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Retirar las tiendas antiguas de la VM (decisión del usuario, 03/12/2026:
 * «las tiendas quítalas», al desplegar). Nada se borra físicamente: la tienda
 * queda con deleted_at, desaparece de la vitrina y del panel, y la bitácora
 * guarda el motivo. Solo se retira una tienda ya suspendida, y el comando no
 * toca nada sin --confirmar.
 */
class RetirarTiendasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $antigua;

    private Tienda $otraAntigua;

    private Tienda $activa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->antigua = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $this->otraAntigua = $this->crearTiendaPublica(['slug' => 'textiles-xela', 'nombre' => 'Textiles Xela']);
        $this->activa = $this->crearTiendaPublica(['slug' => 'armeria-el-quetzal', 'nombre' => 'Armería El Quetzal']);
        foreach ([$this->antigua, $this->otraAntigua] as $tienda) {
            $tienda->forceFill(['estado' => EstadoTienda::Suspendida])->save();
        }
    }

    public function test_sin_confirmar_solo_muestra_lo_que_haria(): void
    {
        $this->artisan('tiendas:retirar', ['--suspendidas' => true])
            ->expectsOutputToContain('cafe-antigua')
            ->expectsOutputToContain('textiles-xela')
            ->expectsOutputToContain('No se retiró nada')
            ->assertSuccessful();

        $this->assertSame(3, Tienda::count());
    }

    public function test_con_confirmar_retira_las_suspendidas_y_respeta_las_activas(): void
    {
        $this->artisan('tiendas:retirar', ['--suspendidas' => true, '--confirmar' => true, '--motivo' => 'Tiendas de prueba antiguas'])
            ->expectsOutputToContain('Retiradas: 2')
            ->assertSuccessful();

        $this->assertSame(['armeria-el-quetzal'], Tienda::pluck('slug')->all());
        $this->assertSame(3, Tienda::withTrashed()->count(), 'Nada se borra físicamente');
        $this->assertSame(2, RegistroAuditoria::where('evento', EventoAuditoria::TiendaRetirada)->count());
        $this->assertSame('Tiendas de prueba antiguas', RegistroAuditoria::where('evento', EventoAuditoria::TiendaRetirada)->first()->datos['motivo']);

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertNotFound();
        $this->get(route('vitrina.portada', ['tienda' => 'armeria-el-quetzal']))->assertOk();
    }

    public function test_el_dueno_de_una_tienda_retirada_ya_no_entra_al_panel(): void
    {
        $dueno = $this->duenoDe($this->antigua);
        app(ServicioTiendas::class)->retirar($this->antigua, 'Prueba');

        $this->actingAs($dueno, 'web')->get(route('panel.inicio'))->assertRedirect(route('panel.ingresar'));
        $this->assertGuest('web');
    }

    public function test_una_tienda_activa_no_se_retira_ni_por_su_direccion(): void
    {
        $this->artisan('tiendas:retirar', ['--slug' => ['armeria-el-quetzal'], '--confirmar' => true, '--motivo' => 'Error'])
            ->expectsOutputToContain('no está suspendida')
            ->assertFailed();

        $this->assertNotNull(Tienda::where('slug', 'armeria-el-quetzal')->first());
    }

    public function test_confirmar_exige_motivo_y_elegir_tiendas(): void
    {
        $this->artisan('tiendas:retirar', ['--suspendidas' => true, '--confirmar' => true])->assertFailed();
        $this->artisan('tiendas:retirar')->assertFailed();

        $this->assertSame(3, Tienda::count());
    }

    public function test_retira_solo_las_direcciones_pedidas(): void
    {
        $this->artisan('tiendas:retirar', ['--slug' => ['textiles-xela'], '--confirmar' => true, '--motivo' => 'Ya no se usa'])
            ->assertSuccessful();

        $this->assertEqualsCanonicalizing(['cafe-antigua', 'armeria-el-quetzal'], Tienda::pluck('slug')->all());
    }
}
