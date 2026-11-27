<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoSolicitud;
use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\RegistroAuditoria;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Centro de soporte y quejas. Las solicitudes son registros de plataforma
 * (como la auditoría): el equipo las ve todas en una bandeja; cada tienda solo
 * las suyas; el comprador solo la suya, con un enlace firmado. Las notas
 * internas del equipo no las ve nadie más.
 */
class SoporteTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function miembro(RolPlataforma $rol): AdministradorPlataforma
    {
        return AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol, 'nombre' => 'Equipo '.$rol->etiqueta()]);
    }

    private function abrirDesdePanel(Tienda $tienda, array $cambios = [])
    {
        return $this->actingAs($this->duenoDe($tienda))->post(route('panel.soporte.store'), $cambios + [
            'categoria' => 'soporte_tecnico',
            'asunto' => 'No puedo subir fotos',
            'mensaje' => 'Al subir una foto de producto aparece un error.',
        ]);
    }

    private function quejaDeComprador(string $slug, array $cambios = [])
    {
        return $this->post(route('vitrina.quejas.store', ['tienda' => $slug]), $cambios + [
            'nombre' => 'Ana López',
            'email' => 'ana@correo.test',
            'categoria' => 'queja',
            'asunto' => 'Mi pedido llegó incompleto',
            'mensaje' => 'Faltó una taza en mi pedido.',
        ]);
    }

    public function test_el_comercio_abre_una_solicitud_y_el_equipo_la_ve_en_su_bandeja(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->abrirDesdePanel($cafe)->assertRedirect()->assertSessionHasNoErrors();

        $solicitud = SolicitudSoporte::sole();
        $this->assertSame($cafe->id, $solicitud->tienda_id);
        $this->assertSame(EstadoSolicitud::Abierta, $solicitud->estado);
        $this->assertSame('comercio', $solicitud->origen);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::SolicitudCreada)->exists());

        $this->actingAs($this->miembro(RolPlataforma::Monitoreo), 'plataforma')
            ->get(route('plataforma.soporte.index'))
            ->assertOk()
            ->assertSee('No puedo subir fotos')
            ->assertSee('Café Antigua');
    }

    public function test_cada_tienda_ve_solo_sus_solicitudes(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->abrirDesdePanel($cafe, ['asunto' => 'Asunto del café']);
        $solicitud = SolicitudSoporte::sole();

        $this->actingAs($this->duenoDe($otra))->get(route('panel.soporte.index'))->assertOk()->assertDontSee('Asunto del café');
        $this->actingAs($this->duenoDe($otra))->get(route('panel.soporte.show', $solicitud))->assertForbidden();
        $this->actingAs($this->duenoDe($otra))->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Intruso'])->assertForbidden();

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.soporte.show', $solicitud))->assertOk()->assertSee('Asunto del café');
        $this->assertSame(1, $solicitud->mensajes()->count());
    }

    public function test_el_empleado_consulta_pero_no_abre_ni_responde(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->abrirDesdePanel($tienda);
        $solicitud = SolicitudSoporte::sole();
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->get(route('panel.soporte.index'))->assertOk();
        $this->actingAs($empleado)->post(route('panel.soporte.store'), ['categoria' => 'otro', 'asunto' => 'X', 'mensaje' => 'Y'])->assertForbidden();
        $this->actingAs($empleado)->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Hola'])->assertForbidden();

        $administrador = User::factory()->for($tienda)->state(['rol' => RolUsuario::Administrador])->create();
        $this->actingAs($administrador)->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Sigue fallando'])->assertSessionHasNoErrors();
    }

    public function test_soporte_responde_y_las_notas_internas_no_las_ve_la_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->abrirDesdePanel($tienda);
        $solicitud = SolicitudSoporte::sole();
        $soporte = $this->miembro(RolPlataforma::Soporte);

        $this->actingAs($soporte, 'plataforma')
            ->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'Revisamos y ya quedó corregido.'])
            ->assertSessionHasNoErrors();
        $this->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'NOTA: era un problema de Cloudinary', 'interno' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(EstadoSolicitud::EsperandoRespuesta, $solicitud->fresh()->estado);

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.soporte.show', $solicitud))
            ->assertOk()
            ->assertSee('Revisamos y ya quedó corregido.')
            ->assertDontSee('era un problema de Cloudinary');

        // La respuesta del comercio la reabre.
        $this->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Gracias, pero sigue igual'])->assertSessionHasNoErrors();
        $this->assertSame(EstadoSolicitud::Abierta, $solicitud->fresh()->estado);
    }

    public function test_soporte_asigna_y_cambia_estado_y_monitoreo_solo_mira(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->abrirDesdePanel($tienda);
        $solicitud = SolicitudSoporte::sole();
        $soporte = $this->miembro(RolPlataforma::Soporte);
        $monitoreo = $this->miembro(RolPlataforma::Monitoreo);
        $datos = ['estado' => 'en_proceso', 'prioridad' => 'alta', 'asignada_a' => $soporte->id];

        $this->actingAs($monitoreo, 'plataforma')->get(route('plataforma.soporte.show', $solicitud))->assertOk();
        $this->patch(route('plataforma.soporte.update', $solicitud), $datos)->assertForbidden();
        $this->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'Hola'])->assertForbidden();

        $this->actingAs($soporte, 'plataforma')->patch(route('plataforma.soporte.update', $solicitud), $datos)->assertSessionHasNoErrors();
        $solicitud->refresh();
        $this->assertSame(EstadoSolicitud::EnProceso, $solicitud->estado);
        $this->assertSame('alta', $solicitud->prioridad->value);
        $this->assertSame($soporte->id, $solicitud->asignada_a);

        // Solo se asigna a quien puede atender.
        $this->patch(route('plataforma.soporte.update', $solicitud), ['asignada_a' => $monitoreo->id] + $datos)->assertSessionHasErrors('asignada_a');

        $this->get(route('plataforma.soporte.index', ['asignada' => 'mias']))->assertOk()->assertSee('No puedo subir fotos');
    }

    public function test_una_solicitud_cerrada_ya_no_recibe_mensajes(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->abrirDesdePanel($tienda);
        $solicitud = SolicitudSoporte::sole();

        $this->actingAs($this->miembro(RolPlataforma::Soporte), 'plataforma')
            ->patch(route('plataforma.soporte.update', $solicitud), ['estado' => 'cerrada', 'prioridad' => 'normal', 'asignada_a' => ''])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.soporte.responder', $solicitud), ['mensaje' => 'Una más'])->assertSessionHasErrors('mensaje');
        $this->assertSame(1, $solicitud->mensajes()->count());
    }

    public function test_el_comprador_presenta_una_queja_y_la_sigue_con_su_enlace(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->get(route('vitrina.quejas.create', ['tienda' => 'cafe-antigua']))->assertOk();
        $respuesta = $this->quejaDeComprador('cafe-antigua')->assertRedirect();

        $queja = SolicitudSoporte::sole();
        $this->assertSame('comprador', $queja->origen);
        $this->assertSame($cafe->id, $queja->tienda_id);
        $enlace = $respuesta->headers->get('Location');
        $this->assertStringContainsString('signature=', $enlace);

        $this->get($enlace)->assertOk()->assertSee('Mi pedido llegó incompleto')->assertSee('Faltó una taza en mi pedido.');

        // La tienda la ve y responde; el comprador ve la respuesta y contesta.
        $this->actingAs($this->duenoDe($cafe))->get(route('panel.soporte.show', $queja))->assertOk()->assertSee('Ana López');
        $this->post(route('panel.soporte.responder', $queja), ['mensaje' => 'Le enviamos la taza mañana.'])->assertSessionHasNoErrors();

        $this->get($enlace)->assertOk()->assertSee('Le enviamos la taza mañana.');
        $this->post(URL::signedRoute('vitrina.quejas.responder', ['tienda' => 'cafe-antigua', 'solicitud' => $queja->id]), ['mensaje' => '¡Gracias!'])
            ->assertRedirect();
        $this->assertSame(3, $queja->mensajes()->count());
    }

    public function test_el_enlace_de_la_queja_no_sirve_sin_firma_ni_en_otra_tienda(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->quejaDeComprador('cafe-antigua');
        $queja = SolicitudSoporte::sole();

        $this->get(route('vitrina.quejas.show', ['tienda' => 'cafe-antigua', 'solicitud' => $queja->id]))->assertForbidden();
        $this->get(URL::signedRoute('vitrina.quejas.show', ['tienda' => 'otra', 'solicitud' => $queja->id]))->assertNotFound();

        // Una solicitud del comercio no se abre como queja de comprador.
        $tienda = Tienda::where('slug', 'cafe-antigua')->firstOrFail();
        $this->abrirDesdePanel($tienda);
        $delComercio = SolicitudSoporte::where('origen', 'comercio')->sole();
        $this->get(URL::signedRoute('vitrina.quejas.show', ['tienda' => 'cafe-antigua', 'solicitud' => $delComercio->id]))->assertNotFound();
    }

    public function test_la_queja_valida_el_pedido_de_esa_tienda_y_escapa_el_texto(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->quejaDeComprador('cafe-antigua', ['pedido_numero' => '999999'])->assertSessionHasErrors('pedido_numero');
        $this->quejaDeComprador('cafe-antigua', ['categoria' => 'soporte_tecnico'])->assertSessionHasErrors('categoria');
        $this->quejaDeComprador('cafe-antigua', ['email' => 'no-es-correo'])->assertSessionHasErrors('email');

        $respuesta = $this->quejaDeComprador('cafe-antigua', ['mensaje' => '<script>alert(1)</script>']);
        $html = $this->get($respuesta->headers->get('Location'))->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
