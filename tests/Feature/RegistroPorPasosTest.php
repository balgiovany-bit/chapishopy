<?php

namespace Tests\Feature;

use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Registro de tienda por pasos con línea de progreso (pedido del usuario,
 * 02/12/2026: «que no se vea como un formulario feo, sino progresivo»). Es el
 * mismo formulario, dividido en cuatro pasos que muestra el navegador; sin
 * JavaScript se ve completo. El servidor valida todo junto, como antes.
 */
class RegistroPorPasosTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_registro_se_divide_en_cuatro_pasos_con_progreso(): void
    {
        $html = $this->get(route('registro.create'))->assertOk()
            ->assertSee('data-registro-pasos', false)
            ->assertSee('data-progreso', false)
            ->assertSeeInOrder(['Su comercio', 'Qué vende', 'Su cuenta', 'Seguridad'])
            ->getContent();

        $this->assertSame(4, substr_count($html, 'data-paso='));
    }

    public function test_si_el_servidor_rechaza_un_campo_se_abre_el_paso_que_lo_tiene(): void
    {
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);

        // El paso con el error se marca para que el navegador lo abra primero; los demás, no.
        $html = $this->from(route('registro.create'))->followingRedirects()->post(route('registro.store'), [
            'nombre_tienda' => 'Café Xela', 'rubro' => 'ropa', 'nombre_dueno' => 'Pedro Ajú', 'email_dueno' => 'no-es-correo',
            'password' => 'ClaveSegura-2026', 'password_confirmation' => 'ClaveSegura-2026', 'terminos' => '1',
        ])->assertOk()->getContent();

        $this->assertStringContainsString('data-paso="3" data-paso-con-error', $html);
        $this->assertSame(1, substr_count($html, 'data-paso-con-error'));
    }
}
