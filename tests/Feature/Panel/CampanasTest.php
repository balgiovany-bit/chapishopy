<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoCampana;
use App\Enums\EstadoEnvioCampana;
use App\Enums\EventoAuditoria;
use App\Enums\FuncionPlan;
use App\Enums\RolUsuario;
use App\Jobs\ProcesarCampana;
use App\Mail\CampanaPromocional;
use App\Models\Campana;
use App\Models\CampanaEnvio;
use App\Models\Cliente;
use App\Models\RegistroAuditoria;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Correos\ServicioCampanas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Campañas por correo (aprobado por el usuario el 02/12/2026, con las tablas
 * campanas y campana_envios). Las escriben el dueño y el administrador; se
 * envían solo a los compradores de la tienda que aceptaron promociones y
 * confirmaron su correo; cada correo lleva su enlace de baja; un comprador
 * nunca recibe dos veces la misma campaña.
 */
class CampanasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->tienda = $this->crearTiendaPublica(['slug' => 'moda-la-ceiba']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
    }

    private function comprador(Tienda $tienda, string $email, bool $acepta = true, bool $confirmado = true): Cliente
    {
        return $this->enTienda($tienda, fn () => Cliente::factory()->create([
            'email' => $email,
            'nombre' => 'Comprador '.$email,
            'acepta_marketing' => $acepta,
            'email_verified_at' => $confirmado ? now() : null,
        ]));
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'asunto' => 'Llegó la nueva temporada',
            'titulo' => 'Huipiles y blusas nuevas',
            'mensaje' => "Hola.\n\nYa están en la tienda las blusas de temporada.",
            'boton_texto' => 'Ver la tienda',
            'boton_destino' => 'portada',
        ];
    }

    private function crearCampana(?User $actor = null, array $cambios = []): Campana
    {
        $this->actingAs($actor ?? $this->duenoDe($this->tienda))
            ->post(route('panel.campanas.store'), $this->datos($cambios))
            ->assertRedirect();

        return $this->enTienda($this->tienda, fn () => Campana::latest('id')->firstOrFail());
    }

    public function test_el_dueno_envia_una_campana_solo_a_quienes_aceptaron_y_confirmaron(): void
    {
        $ana = $this->comprador($this->tienda, 'ana@correo.com');
        $this->comprador($this->tienda, 'sin-permiso@correo.com', acepta: false);
        $this->comprador($this->tienda, 'sin-confirmar@correo.com', confirmado: false);
        $this->comprador($this->otra, 'de-otra-tienda@correo.com');

        $campana = $this->crearCampana();
        $this->get(route('panel.campanas.show', $campana))->assertOk()->assertSee('1 comprador');

        $this->post(route('panel.campanas.enviar', $campana))->assertRedirect(route('panel.campanas.show', $campana));

        Mail::assertSent(CampanaPromocional::class, 1);
        Mail::assertSent(CampanaPromocional::class, fn (CampanaPromocional $correo) => $correo->hasTo('ana@correo.com')
            && $correo->enlaceBaja !== null
            && $correo->tienda->is($this->tienda));

        $this->enTienda($this->tienda, function () use ($campana, $ana) {
            $this->assertSame(EstadoCampana::Enviada, $campana->fresh()->estado);
            $this->assertSame(EstadoEnvioCampana::Enviado, CampanaEnvio::where('cliente_id', $ana->id)->sole()->estado);
        });
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::CampanaEnviada)->where('tienda_id', $this->tienda->id)->exists());
    }

    public function test_enviar_dos_veces_no_repite_el_correo(): void
    {
        $this->comprador($this->tienda, 'ana@correo.com');
        $campana = $this->crearCampana();

        $this->post(route('panel.campanas.enviar', $campana))->assertRedirect();
        $this->post(route('panel.campanas.enviar', $campana))->assertRedirect()->assertSessionHasErrors('campana');
        (new ProcesarCampana($this->tienda->id, $campana->id))->handle(app(ServicioCampanas::class));

        Mail::assertSent(CampanaPromocional::class, 1);
    }

    public function test_quien_se_dio_de_baja_antes_del_envio_no_lo_recibe(): void
    {
        $ana = $this->comprador($this->tienda, 'ana@correo.com');
        $campana = $this->crearCampana();

        Queue::fake();
        $this->post(route('panel.campanas.enviar', $campana))->assertRedirect();
        $this->enTienda($this->tienda, fn () => $ana->forceFill(['acepta_marketing' => false])->save());

        (new ProcesarCampana($this->tienda->id, $campana->id))->handle(app(ServicioCampanas::class));

        Mail::assertNothingSent();
        $this->enTienda($this->tienda, fn () => $this->assertSame(EstadoEnvioCampana::Omitido, CampanaEnvio::sole()->estado));
    }

    public function test_el_tope_diario_deja_el_resto_para_despues(): void
    {
        config(['plataforma.campanas.tope_diario' => 1]);
        RateLimiter::clear('campanas:correos-del-dia');
        $this->comprador($this->tienda, 'ana@correo.com');
        $this->comprador($this->tienda, 'luis@correo.com');
        $campana = $this->crearCampana();

        Queue::fake();
        $this->post(route('panel.campanas.enviar', $campana))->assertRedirect();
        (new ProcesarCampana($this->tienda->id, $campana->id))->handle(app(ServicioCampanas::class));

        Mail::assertSent(CampanaPromocional::class, 1);
        Queue::assertPushed(ProcesarCampana::class, fn (ProcesarCampana $trabajo) => $trabajo->delay !== null);
        $this->enTienda($this->tienda, function () use ($campana) {
            $this->assertSame(EstadoCampana::Enviando, $campana->fresh()->estado);
            $this->assertSame(1, CampanaEnvio::where('estado', EstadoEnvioCampana::Pendiente)->count());
        });
    }

    public function test_el_administrador_escribe_y_envia_pero_el_empleado_solo_consulta(): void
    {
        $administrador = User::factory()->for($this->tienda)->state(['rol' => RolUsuario::Administrador])->conDosFactores()->create();
        $empleado = $this->crearEmpleado($this->tienda);

        $campana = $this->crearCampana($administrador);
        $this->post(route('panel.campanas.prueba', $campana))->assertRedirect();
        Mail::assertSent(CampanaPromocional::class, fn (CampanaPromocional $correo) => $correo->hasTo($administrador->email) && $correo->enlaceBaja === null);

        $this->actingAs($empleado)->get(route('panel.campanas.index'))->assertOk()->assertSee('Llegó la nueva temporada');
        $this->get(route('panel.campanas.create'))->assertForbidden();
        $this->post(route('panel.campanas.store'), $this->datos())->assertForbidden();
        $this->post(route('panel.campanas.enviar', $campana))->assertForbidden();
    }

    public function test_la_campana_de_otra_tienda_no_se_ve_ni_se_envia(): void
    {
        $campana = $this->crearCampana();

        $this->actingAs($this->duenoDe($this->otra))->get(route('panel.campanas.show', $campana))->assertForbidden();
        $this->put(route('panel.campanas.update', $campana), $this->datos())->assertForbidden();
        $this->post(route('panel.campanas.enviar', $campana))->assertForbidden();
        $this->actingAs($this->duenoDe($this->otra))->get(route('panel.campanas.index'))->assertOk()->assertDontSee('Llegó la nueva temporada');
    }

    public function test_el_boton_no_puede_llevar_a_una_categoria_de_otra_tienda(): void
    {
        $ajena = $this->crearCategoria($this->otra, 'Ajena');

        $this->actingAs($this->duenoDe($this->tienda))
            ->post(route('panel.campanas.store'), $this->datos(['boton_destino' => 'categoria', 'categoria_id' => $ajena->id]))
            ->assertSessionHasErrors('categoria_id');
    }

    public function test_el_plan_gratis_no_tiene_campanas(): void
    {
        Suscripcion::where('tienda_id', $this->tienda->id)->sole()->plan->forceFill(['funciones' => [FuncionPlan::EnlacePropio->value]])->save();

        $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.campanas.index'))->assertOk()->assertSee('Disponible en los planes de pago');
        $this->post(route('panel.campanas.store'), $this->datos())->assertSessionHasErrors('campana');
    }

    public function test_una_campana_enviada_ya_no_se_edita(): void
    {
        $this->comprador($this->tienda, 'ana@correo.com');
        $campana = $this->crearCampana();
        $this->post(route('panel.campanas.enviar', $campana));

        $this->put(route('panel.campanas.update', $campana), $this->datos(['asunto' => 'Otro']))->assertSessionHasErrors('campana');
        $this->enTienda($this->tienda, fn () => $this->assertSame('Llegó la nueva temporada', $campana->fresh()->asunto));
    }

    public function test_el_texto_del_comercio_va_escapado_en_el_correo(): void
    {
        $this->comprador($this->tienda, 'ana@correo.com');
        $campana = $this->crearCampana(cambios: ['mensaje' => '<script>alert(1)</script> Ofertas']);
        $this->post(route('panel.campanas.enviar', $campana));

        Mail::assertSent(CampanaPromocional::class, function (CampanaPromocional $correo) {
            $html = $correo->render();

            return str_contains($html, '&lt;script&gt;') && ! str_contains($html, '<script>');
        });
    }

    public function test_el_enlace_de_baja_firmado_quita_el_permiso_solo_a_ese_comprador(): void
    {
        $ana = $this->comprador($this->tienda, 'ana@correo.com');
        $luis = $this->comprador($this->otra, 'luis@correo.com');
        $enlace = fn (Tienda $tienda, Cliente $cliente) => URL::signedRoute('vitrina.promociones.baja', ['tienda' => $tienda->slug, 'cliente' => $cliente->id]);

        $this->get($enlace($this->tienda, $ana))->assertOk()->assertSee('Dejar de recibir promociones');
        $this->post($enlace($this->tienda, $ana))->assertOk()->assertSee('Ya no le enviaremos promociones');
        $this->enTienda($this->tienda, fn () => $this->assertFalse($ana->fresh()->acepta_marketing));

        // Sin firma, o con el comprador de otra tienda en la URL de esta, no.
        $this->post(route('vitrina.promociones.baja', ['tienda' => 'otra', 'cliente' => $luis->id]))->assertForbidden();
        $this->post($enlace($this->tienda, $luis))->assertNotFound();
        $this->enTienda($this->otra, fn () => $this->assertTrue($luis->fresh()->acepta_marketing));
    }
}
