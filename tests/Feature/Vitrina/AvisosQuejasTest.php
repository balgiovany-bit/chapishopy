<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EstadoSolicitud;
use App\Enums\RolPlataforma;
use App\Enums\RolUsuario;
use App\Mail\QuejaRecibida;
use App\Mail\QuejaRespondida;
use App\Models\AdministradorPlataforma;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Huecos 2, 3 y 10 del flujo: la queja de un comprador avisa a su tienda, el
 * comprador recibe por correo el enlace a su queja cuando le responden, y la
 * respuesta de la tienda la deja esperando al comprador en vez de reabrirla.
 */
class AvisosQuejasTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $cafe;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
    }

    private function queja(string $slug = 'cafe-antigua', array $cambios = []): SolicitudSoporte
    {
        $this->post(route('vitrina.quejas.store', ['tienda' => $slug]), $cambios + [
            'nombre' => 'Ana López',
            'email' => 'ana@correo.test',
            'categoria' => 'queja',
            'asunto' => 'Mi pedido llegó incompleto',
            'mensaje' => 'Faltó una taza en mi pedido.',
        ])->assertSessionHasNoErrors();

        return SolicitudSoporte::latest('id')->firstOrFail();
    }

    private function avisosDeQueja(User $usuario): int
    {
        return $usuario->notifications()->get()->where('data.tipo', 'queja_comprador')->count();
    }

    public function test_la_respuesta_de_la_tienda_deja_la_queja_esperando_al_comprador(): void
    {
        $queja = $this->queja();

        $this->actingAs($this->duenoDe($this->cafe))
            ->post(route('panel.soporte.responder', $queja), ['mensaje' => 'Le enviamos la taza mañana.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(EstadoSolicitud::EsperandoRespuesta, $queja->fresh()->estado);

        // El comprador contesta: vuelve a quedar abierta para la tienda.
        $this->app['auth']->forgetGuards();
        $this->post($this->enlaceResponder($queja), ['mensaje' => 'Sigo esperando la taza.'])->assertRedirect();
        $this->assertSame(EstadoSolicitud::Abierta, $queja->fresh()->estado);
    }

    public function test_la_solicitud_del_comercio_sigue_abierta_cuando_el_comercio_escribe(): void
    {
        $this->actingAs($this->duenoDe($this->cafe))->post(route('panel.soporte.store'), [
            'categoria' => 'soporte_tecnico', 'asunto' => 'No puedo subir fotos', 'mensaje' => 'Aparece un error al subir.',
        ])->assertSessionHasNoErrors();
        $solicitud = SolicitudSoporte::sole();

        $this->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Sigue fallando hoy.'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoSolicitud::Abierta, $solicitud->fresh()->estado);
    }

    public function test_la_queja_avisa_al_dueno_y_al_administrador_de_su_tienda_y_a_nadie_mas(): void
    {
        $dueno = $this->duenoDe($this->cafe);
        $administrador = User::factory()->for($this->cafe)->state(['rol' => RolUsuario::Administrador])->create();
        $empleado = $this->crearEmpleado($this->cafe);
        $duenoOtra = $this->duenoDe($this->otra);

        $queja = $this->queja();

        $this->assertSame(1, $this->avisosDeQueja($dueno));
        $this->assertSame(1, $this->avisosDeQueja($administrador));
        $this->assertSame(0, $this->avisosDeQueja($empleado), 'El empleado no responde quejas.');
        $this->assertSame(0, $this->avisosDeQueja($duenoOtra), 'Una queja no avisa a otra tienda.');

        $aviso = $dueno->notifications()->get()->firstWhere('data.tipo', 'queja_comprador');
        $this->assertStringContainsString('Mi pedido llegó incompleto', $aviso->data['texto']);
        $this->assertSame('panel.soporte.show', $aviso->data['ruta']);
        $this->assertSame($queja->id, $aviso->data['parametros']['solicitud']);

        // Cada mensaje del comprador vuelve a avisar.
        $this->post($this->enlaceResponder($queja), ['mensaje' => '¿Me pueden contestar?'])->assertRedirect();
        $this->assertSame(2, $this->avisosDeQueja($dueno));
        $this->assertSame(0, $this->avisosDeQueja($duenoOtra));
    }

    public function test_el_comprador_recibe_por_correo_la_respuesta_con_su_enlace(): void
    {
        $queja = $this->queja();
        Mail::assertNotSent(QuejaRecibida::class, 'Sin cuenta, el enlace se muestra en pantalla; no se escribe a un correo sin verificar.');

        $this->actingAs($this->duenoDe($this->cafe))
            ->post(route('panel.soporte.responder', $queja), ['mensaje' => 'Le enviamos la taza mañana.'])
            ->assertSessionHasNoErrors();

        Mail::assertSent(QuejaRespondida::class, function (QuejaRespondida $correo) use ($queja) {
            $html = $correo->render();

            return $correo->hasTo('ana@correo.test')
                && $correo->solicitud->is($queja)
                && str_contains($correo->enlace, '/tienda/cafe-antigua/quejas/'.$queja->id)
                && str_contains($correo->enlace, 'signature=')
                && str_contains($html, 'Le enviamos la taza mañana.')
                && str_contains($html, 'Mi pedido llegó incompleto');
        });

        $enlace = Mail::sent(QuejaRespondida::class)->first()->enlace;
        $this->app['auth']->forgetGuards();
        $this->get($enlace)->assertOk()->assertSee('Le enviamos la taza mañana.');
    }

    public function test_la_respuesta_de_la_plataforma_tambien_llega_y_la_nota_interna_no(): void
    {
        $queja = $this->queja();
        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);

        $this->actingAs($soporte, 'plataforma')
            ->post(route('plataforma.soporte.responder', $queja), ['mensaje' => 'Nota: llamar a la tienda', 'interno' => '1'])
            ->assertSessionHasNoErrors();
        Mail::assertNotSent(QuejaRespondida::class);

        $this->post(route('plataforma.soporte.responder', $queja), ['mensaje' => 'Ya hablamos con la tienda.'])->assertSessionHasNoErrors();
        Mail::assertSent(QuejaRespondida::class, 1);
    }

    public function test_la_respuesta_a_una_solicitud_del_comercio_no_escribe_a_ningun_comprador(): void
    {
        $this->actingAs($this->duenoDe($this->cafe))->post(route('panel.soporte.store'), [
            'categoria' => 'soporte_tecnico', 'asunto' => 'No puedo subir fotos', 'mensaje' => 'Aparece un error al subir.',
        ]);
        $solicitud = SolicitudSoporte::sole();
        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);

        $this->actingAs($soporte, 'plataforma')->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'Ya quedó.']);

        Mail::assertNotSent(QuejaRespondida::class);
    }

    public function test_el_comprador_con_cuenta_recibe_el_enlace_al_presentar_su_queja(): void
    {
        $cliente = $this->compradorCon($this->cafe, 'ana@correo.test');

        $this->actingAs($cliente, 'cliente');
        $queja = $this->queja();

        Mail::assertSent(QuejaRecibida::class, fn (QuejaRecibida $correo) => $correo->hasTo('ana@correo.test')
            && $correo->solicitud->is($queja)
            && str_contains($correo->enlace, '/tienda/cafe-antigua/quejas/'.$queja->id)
            && str_contains($correo->enlace, 'signature='));
    }

    public function test_con_cuenta_pero_otro_correo_en_el_formulario_no_se_escribe_a_ese_correo(): void
    {
        $cliente = $this->compradorCon($this->cafe, 'ana@correo.test');

        $this->actingAs($cliente, 'cliente');
        $this->queja(cambios: ['email' => 'desconocido@correo.test']);

        Mail::assertNotSent(QuejaRecibida::class);
    }

    private function enlaceResponder(SolicitudSoporte $queja): string
    {
        return URL::signedRoute('vitrina.quejas.responder', ['tienda' => 'cafe-antigua', 'solicitud' => $queja->id]);
    }
}
