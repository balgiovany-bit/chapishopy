<?php

namespace Tests\Feature\Panel;

use App\Enums\CategoriaSolicitud;
use App\Enums\EstadoSuscripcion;
use App\Models\Categoria;
use App\Models\SolicitudSoporte;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Hueco 9 del flujo: renovar o cambiar el plan no tenía botón. Los avisos de
 * vencimiento llevan «Renovar mi plan», que abre «Pedir ayuda» con el tema y
 * el asunto ya puestos (el cobro sigue siendo manual). Y una tienda en solo
 * lectura por suscripción puede escribirle a soporte, que es justo lo que el
 * aviso le pide; lo demás sigue bloqueado.
 */
class RenovarPlanTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['plataforma.dias_gracia' => 7]);
    }

    private function conVencimiento(Tienda $tienda, \DateTimeInterface $fin, EstadoSuscripcion $estado = EstadoSuscripcion::Activa): Suscripcion
    {
        $suscripcion = $tienda->suscripcionVigente()->firstOrFail();
        $suscripcion->forceFill(['estado' => $estado, 'termina_at' => $fin, 'prueba_hasta' => null, 'aviso_enviado' => null])->save();

        return $suscripcion;
    }

    public function test_el_aviso_de_vencimiento_lleva_al_dueno_a_pedir_la_renovacion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->conVencimiento($tienda, now()->addDays(3)->setTime(12, 0));
        $enlace = route('panel.soporte.create', ['tema' => 'renovar']);

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.inicio'))->assertOk()
            ->assertSee('Su plan vence pronto')
            ->assertSee('Renovar mi plan')
            ->assertSee($enlace);

        // El empleado ve el aviso pero no puede abrir solicitudes: sin botón.
        $this->actingAs($this->crearEmpleado($tienda))->get(route('panel.inicio'))->assertOk()
            ->assertSee('Su plan vence pronto')
            ->assertDontSee('Renovar mi plan');
    }

    public function test_pedir_ayuda_llega_con_el_tema_y_el_asunto_puestos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $html = $this->actingAs($this->duenoDe($tienda))->get(route('panel.soporte.create', ['tema' => 'renovar']))
            ->assertOk()
            ->assertSee('value="Quiero renovar mi plan"', false)
            ->getContent();
        $this->assertMatchesRegularExpression('/<option value="'.CategoriaSolicitud::CambioCuenta->value.'"\s+selected/', $html);

        $this->get(route('panel.soporte.create', ['tema' => 'cambiar-plan']))->assertOk()->assertSee('value="Quiero cambiar de plan"', false);

        // Un tema desconocido no llena nada.
        $html = $this->get(route('panel.soporte.create', ['tema' => '<script>']))->assertOk()->getContent();
        $this->assertStringNotContainsString('selected', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_en_solo_lectura_por_suscripcion_se_puede_escribir_a_soporte_y_nada_mas(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->conVencimiento($tienda, now()->subDays(20), EstadoSuscripcion::Suspendida);
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()
            ->assertSee('Panel en solo lectura')
            ->assertSee(route('panel.soporte.create', ['tema' => 'renovar']));

        $this->post(route('panel.soporte.store'), [
            'categoria' => 'cambio_cuenta', 'asunto' => 'Quiero renovar mi plan', 'mensaje' => 'Ya hice el depósito del mes.',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $solicitud = SolicitudSoporte::sole();
        $this->assertSame($tienda->id, $solicitud->tienda_id);

        $this->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Les adjunto el número de boleta.'])->assertSessionHasNoErrors();
        $this->assertSame(2, $solicitud->mensajes()->count());

        // Lo demás sigue bloqueado en solo lectura.
        $this->post(route('panel.categorias.store'), ['nombre' => 'Nueva'])->assertRedirect()->assertSessionHas('error');
        $this->assertSame(0, $this->enTienda($tienda, fn () => Categoria::count()));
    }
}
