<?php

namespace Tests\Feature\Panel;

use App\Enums\FuncionPlan;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El enlace de la tienda: al registrarse sale solo del nombre (nadie lo
 * escribe); cambiarlo por uno propio es una función de los planes de pago.
 */
class EnlaceTiendaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function registrar(string $nombre, string $correo, array $extra = []): TestResponse
    {
        return $this->post(route('registro.store'), $extra + [
            'nombre_tienda' => $nombre, 'nombre_dueno' => 'Pedro Ajú', 'email_dueno' => $correo,
            'password' => 'ClaveSegura-2026', 'password_confirmation' => 'ClaveSegura-2026', 'rubro' => 'ropa', 'terminos' => '1',
        ]);
    }

    public function test_el_registro_genera_el_enlace_con_el_nombre_e_ignora_el_que_venga(): void
    {
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);
        $this->get(route('registro.create'))->assertOk()->assertDontSee('name="slug"', false);

        $this->registrar('Café Xela', 'a@xela.test', ['slug' => 'otro-enlace'])->assertSessionHasNoErrors();
        $this->assertTrue(Tienda::where('slug', 'cafe-xela')->exists());
        $this->assertFalse(Tienda::where('slug', 'otro-enlace')->exists());
    }

    public function test_un_nombre_repetido_o_reservado_recibe_un_enlace_libre(): void
    {
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);
        $this->crearTienda(['slug' => 'cafe-xela']);

        auth('web')->logout();
        $this->registrar('Café Xela', 'b@xela.test')->assertSessionHasNoErrors();
        auth('web')->logout();
        $this->registrar('Panel', 'c@xela.test')->assertSessionHasNoErrors();
        auth('web')->logout();
        $this->registrar('!!', 'd@xela.test')->assertSessionHasNoErrors();

        $this->assertTrue(Tienda::where('slug', 'cafe-xela-2')->exists());
        $this->assertFalse(Tienda::where('slug', 'panel')->exists());
        $this->assertTrue(Tienda::where('slug', 'panel-2')->exists());
        $this->assertTrue(Tienda::where('slug', 'tienda-2')->exists(), 'Sin letras queda un enlace genérico que no está reservado');
    }

    private function tiendaConPlan(array $funciones, string $slug): Tienda
    {
        $tienda = $this->crearTiendaPublica(['slug' => $slug]);
        Suscripcion::where('tienda_id', $tienda->id)->sole()->plan->forceFill(['funciones' => $funciones])->save();

        return $tienda->refresh();
    }

    public function test_el_plan_gratis_no_puede_cambiar_el_enlace(): void
    {
        $tienda = $this->tiendaConPlan([], 'mi-tienda');
        $this->actingAs($this->duenoDe($tienda), 'web');

        $this->get(route('panel.tienda.edit'))->assertOk()->assertSee('Disponible en los planes de pago');
        $this->put(route('panel.tienda.enlace'), ['slug' => 'mi-tienda-nueva'])->assertSessionHas('error');

        $this->assertSame('mi-tienda', $tienda->refresh()->slug);
    }

    public function test_con_plan_de_pago_cambia_el_enlace_solo_de_su_tienda(): void
    {
        $tienda = $this->tiendaConPlan([FuncionPlan::EnlacePropio->value], 'mi-tienda');
        $otra = $this->crearTiendaPublica(['slug' => 'ocupado']);
        $this->actingAs($this->duenoDe($tienda), 'web');

        $this->get(route('panel.tienda.edit'))->assertOk()->assertSee('name="slug"', false);

        $this->put(route('panel.tienda.enlace'), ['slug' => 'ocupado'])->assertSessionHasErrors('slug');
        $this->put(route('panel.tienda.enlace'), ['slug' => 'panel'])->assertSessionHasErrors('slug');
        $this->put(route('panel.tienda.enlace'), ['slug' => 'Con Espacios'])->assertSessionHasErrors('slug');
        // El suyo propio no choca consigo mismo.
        $this->put(route('panel.tienda.enlace'), ['slug' => 'mi-tienda'])->assertSessionHasNoErrors();

        $this->put(route('panel.tienda.enlace'), ['slug' => 'mi-marca'])->assertSessionHasNoErrors()->assertSessionHas('exito');
        $this->assertSame('mi-marca', $tienda->refresh()->slug);
        $this->assertSame('ocupado', $otra->refresh()->slug);

        $this->get(route('vitrina.portada', ['tienda' => 'mi-marca']))->assertOk();
        $this->get(route('vitrina.portada', ['tienda' => 'mi-tienda']))->assertNotFound();
    }

    public function test_un_empleado_no_cambia_el_enlace(): void
    {
        $tienda = $this->tiendaConPlan([FuncionPlan::EnlacePropio->value], 'mi-tienda');

        $this->actingAs($this->crearEmpleado($tienda), 'web')
            ->put(route('panel.tienda.enlace'), ['slug' => 'robado'])->assertForbidden();
        $this->assertSame('mi-tienda', $tienda->refresh()->slug);
    }
}
