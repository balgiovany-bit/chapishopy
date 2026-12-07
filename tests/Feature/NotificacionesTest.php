<?php

namespace Tests\Feature;

use App\Enums\RolPlataforma;
use App\Enums\RolUsuario;
use App\Models\AdministradorPlataforma;
use App\Models\Notificacion;
use App\Models\Plan;
use App\Models\SolicitudSoporte;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Campanita del panel y de la plataforma (tabla notificaciones). Cada aviso
 * es de su destinatario: la tienda solo avisa a su gente, y nadie abre el
 * aviso de otro. Se prueba siempre con dos tiendas.
 */
class NotificacionesTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function comprar(Tienda $tienda, int $stock = 10, int $cantidad = 1, string $metodo = 'contra_entrega')
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Taza de barro '.Str::random(4), '60.00', $stock));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, $cantidad), $this->datosCheckout(['metodo_pago' => $metodo]))->assertRedirect();
        $this->flushSession();

        return $variante;
    }

    private function pendientes(User|AdministradorPlataforma $quien): int
    {
        return $quien->unreadNotifications()->count();
    }

    public function test_un_pedido_nuevo_avisa_al_equipo_de_esa_tienda_y_a_nadie_mas(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($cafe);
        $inactivo = $this->crearEmpleado($cafe, ['activo' => false]);

        $this->comprar($cafe);

        $this->assertSame(1, $this->pendientes($this->duenoDe($cafe)));
        $this->assertSame(1, $this->pendientes($empleado));
        $this->assertSame(0, $this->pendientes($inactivo));
        $this->assertSame(0, $this->pendientes($this->duenoDe($otra)));

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.inicio'))
            ->assertOk()->assertSee('data-campanita', false)->assertSee('1 notificación sin leer');
        $this->actingAs($this->duenoDe($cafe))->get(route('panel.notificaciones.index'))
            ->assertOk()->assertSee('Pedido nuevo')->assertSee('Ana López');
        $this->actingAs($this->duenoDe($otra))->get(route('panel.notificaciones.index'))
            ->assertOk()->assertDontSee('Pedido nuevo');
    }

    public function test_abrir_una_notificacion_la_marca_leida_y_lleva_a_lo_que_avisa(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->comprar($cafe);
        $dueno = $this->duenoDe($cafe);
        $aviso = $dueno->notifications()->sole();
        $pedido = $this->pedidosDe($cafe)->sole();

        $this->actingAs($dueno)->post(route('panel.notificaciones.abrir', $aviso->id))
            ->assertRedirect(route('panel.pedidos.show', $pedido));

        $this->assertNotNull($aviso->refresh()->read_at);
        $this->assertSame(0, $this->pendientes($dueno));
    }

    public function test_la_campanita_consulta_sus_avisos_recientes_sin_ver_los_de_otra_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->comprar($cafe);
        $aviso = $this->duenoDe($cafe)->notifications()->sole();

        $this->actingAs($this->duenoDe($cafe))->getJson(route('panel.notificaciones.recientes'))
            ->assertOk()
            ->assertJsonPath('sin_leer', 1)
            ->assertJsonPath('avisos.0.id', $aviso->id)
            ->assertJsonPath('avisos.0.titulo', 'Pedido nuevo')
            ->assertJsonPath('avisos.0.leido', false)
            ->assertJsonPath('avisos.0.abrir', route('panel.notificaciones.abrir', $aviso->id))
            // Solo lo que pinta la campanita: ni la ruta interna ni sus parámetros.
            ->assertJsonMissingPath('avisos.0.data')
            ->assertJsonMissingPath('avisos.0.ruta');

        $this->actingAs($this->duenoDe($otra))->getJson(route('panel.notificaciones.recientes'))
            ->assertOk()->assertJsonPath('sin_leer', 0)->assertJsonCount(0, 'avisos');

        // La plataforma tiene la suya y no ve los avisos del panel.
        $this->actingAs($this->crearAdministrador(), 'plataforma')->getJson(route('plataforma.notificaciones.recientes'))
            ->assertOk()->assertJsonPath('sin_leer', 0);
    }

    public function test_sin_sesion_la_campanita_no_responde(): void
    {
        $this->getJson(route('panel.notificaciones.recientes'))->assertUnauthorized();
        $this->getJson(route('plataforma.notificaciones.recientes'))->assertUnauthorized();
    }

    public function test_la_campanita_trae_su_desplegable_y_su_direccion_de_consulta(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.inicio'))->assertOk()
            ->assertSee('data-campanita-recientes="'.route('panel.notificaciones.recientes').'"', false)
            ->assertSee('data-campanita-lista', false);
    }

    public function test_nadie_abre_ni_ve_el_aviso_de_otro(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->comprar($cafe);
        $aviso = $this->duenoDe($cafe)->notifications()->sole();

        $this->actingAs($this->duenoDe($otra))->post(route('panel.notificaciones.abrir', $aviso->id))->assertNotFound();
        $this->actingAs($this->crearAdministrador(), 'plataforma')->post(route('plataforma.notificaciones.abrir', $aviso->id))->assertNotFound();

        $this->assertNull($aviso->refresh()->read_at);
    }

    public function test_marcar_todas_como_leidas_solo_toca_las_propias(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $empleado = $this->crearEmpleado($cafe);
        $this->comprar($cafe);
        $this->comprar($cafe);

        $this->actingAs($this->duenoDe($cafe))->post(route('panel.notificaciones.leer-todas'))->assertRedirect();

        $this->assertSame(0, $this->pendientes($this->duenoDe($cafe)));
        $this->assertSame(2, $this->pendientes($empleado));
    }

    /**
     * 07/12/2026: entrando como soporte, el número de la campanita no bajaba y
     * «Marcar todas como leídas» decía que lo había hecho. La regla se queda
     * (soporte no le apaga los avisos al dueño), pero la pantalla lo dice.
     */
    public function test_como_soporte_los_avisos_quedan_sin_leer_y_la_pantalla_lo_explica(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->comprar($cafe);
        $this->comprar($otra);
        $dueno = $this->duenoDe($cafe);
        $aviso = $dueno->notifications()->sole();
        $nota = 'Como soporte, los avisos quedan sin leer para el dueño.';

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $cafe), ['motivo' => 'Ticket 9: revisar los avisos del panel'])
            ->assertRedirect(route('panel.inicio'));

        $this->get(route('panel.inicio'))->assertOk()
            ->assertSee($nota)
            ->assertDontSee('data-campanita-leer-todas', false);
        $this->get(route('panel.notificaciones.index'))->assertOk()
            ->assertSee($nota)
            ->assertDontSee('Marcar todas como leídas');

        $this->post(route('panel.notificaciones.abrir', $aviso->id))->assertRedirect();
        $this->post(route('panel.notificaciones.leer-todas'))
            ->assertSessionMissing('exito')
            ->assertSessionHas('aviso', $nota);

        $this->assertNull($aviso->refresh()->read_at);
        $this->assertSame(1, $this->pendientes($dueno));
        $this->assertSame(1, $this->pendientes($this->duenoDe($otra)));
    }

    public function test_el_stock_bajo_avisa_una_vez_al_cruzar_el_umbral_y_solo_a_quien_gestiona_el_catalogo(): void
    {
        config(['plataforma.stock_bajo' => 3]);
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $empleado = $this->crearEmpleado($cafe);
        $dueno = $this->duenoDe($cafe);

        $this->crearTarifa($cafe, $this->guatemala, null, '25.00');
        $variante = $this->varianteDe($this->crearProductoSimple($cafe, 'Taza de barro', '60.00', 4));
        foreach ([1, 1] as $cantidad) {
            $this->pagar($cafe, $this->llenarCarrito($cafe, $variante, $cantidad), $this->datosCheckout())->assertRedirect();
            $this->flushSession();
        }

        $stockBajo = fn (User $usuario) => $usuario->notifications()->get()->where('data.tipo', 'stock_bajo');
        $this->assertCount(1, $stockBajo($dueno), 'De 4 a 3 cruza el umbral; de 3 a 2 ya no vuelve a avisar.');
        $this->assertStringContainsString('Taza de barro', $stockBajo($dueno)->first()->data['texto']);
        $this->assertCount(0, $stockBajo($empleado));
    }

    public function test_el_comprobante_de_transferencia_avisa_que_hay_uno_por_validar(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->habilitarTransferencia($cafe);
        $this->comprar($cafe, metodo: 'transferencia');
        $pedido = $this->pedidosDe($cafe)->sole();

        $url = URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => $cafe->slug, 'numero' => $pedido->numero]);
        $this->post($url, ['comprobante' => UploadedFile::fake()->image('boleta.jpg', 800, 1200)])->assertRedirect();

        $tipos = $this->duenoDe($cafe)->notifications()->get()->pluck('data.tipo')->all();
        $this->assertContains('comprobante_por_validar', $tipos);
    }

    public function test_una_factura_rechazada_avisa_al_dueno(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua', atributos: ['nit' => null]);
        $empleado = $this->crearEmpleado($tienda);
        $this->pedidoPagado($tienda);

        $tipos = fn (User $usuario) => $usuario->notifications()->get()->pluck('data.tipo')->all();
        $this->assertContains('factura_rechazada', $tipos($this->duenoDe($tienda)));
        $this->assertNotContains('factura_rechazada', $tipos($empleado));
    }

    public function test_la_respuesta_de_soporte_avisa_a_quien_abrio_la_solicitud(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $administrador = User::factory()->for($cafe)->state(['rol' => RolUsuario::Administrador])->create();
        $this->actingAs($administrador)->post(route('panel.soporte.store'), [
            'categoria' => 'soporte_tecnico', 'asunto' => 'No puedo subir fotos', 'mensaje' => 'Al subir una foto aparece un error.',
        ])->assertSessionHasNoErrors();
        $solicitud = SolicitudSoporte::sole();

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'Ya quedó corregido.'])->assertSessionHasNoErrors();
        $this->post(route('plataforma.soporte.responder', $solicitud), ['mensaje' => 'NOTA interna', 'interno' => '1']);

        $this->assertSame(1, $administrador->notifications()->get()->where('data.tipo', 'respuesta_soporte')->count());
        $this->assertSame(0, $this->duenoDe($cafe)->notifications()->get()->where('data.tipo', 'respuesta_soporte')->count());
    }

    public function test_la_plataforma_recibe_las_tiendas_nuevas_y_las_solicitudes_segun_su_rol(): void
    {
        $super = $this->crearAdministrador();
        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);
        $monitoreo = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Monitoreo]);
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);

        $this->post(route('registro.store'), [
            'nombre_tienda' => 'Textiles Xela', 'slug' => 'textiles-xela', 'nombre_dueno' => 'Pedro Ajú',
            'email_dueno' => 'pedro@xela.test', 'password' => 'ClaveSegura-2026', 'password_confirmation' => 'ClaveSegura-2026',
            'rubro' => 'ropa', 'terminos' => '1',
        ])->assertRedirect();
        $this->flushSession();
        auth('web')->logout();
        $this->actingAs($this->duenoDe($this->crearTiendaPublica(['slug' => 'cafe-antigua'])))->post(route('panel.soporte.store'), [
            'categoria' => 'soporte_tecnico', 'asunto' => 'Ayuda con el envío', 'mensaje' => 'No sé configurar las tarifas.',
        ])->assertRedirect(route('panel.soporte.show', SolicitudSoporte::sole()));

        $tipos = fn (AdministradorPlataforma $quien) => $quien->notifications()->get()->pluck('data.tipo')->sort()->values()->all();
        $this->assertSame(['solicitud_soporte', 'tienda_nueva'], $tipos($super));
        $this->assertSame(['solicitud_soporte'], $tipos($soporte));
        $this->assertSame([], $tipos($monitoreo));

        $aviso = $super->notifications()->get()->firstWhere('data.tipo', 'tienda_nueva');
        $this->actingAs($super, 'plataforma')->get(route('plataforma.inicio'))->assertSee('data-campanita', false);
        $this->actingAs($super, 'plataforma')->get(route('plataforma.notificaciones.index'))->assertOk()->assertSee('Textiles Xela');
        $this->actingAs($super, 'plataforma')->post(route('plataforma.notificaciones.abrir', $aviso->id))
            ->assertRedirect(route('plataforma.tiendas.show', Tienda::where('slug', 'textiles-xela')->sole()));
    }

    public function test_el_aviso_guardado_solo_lleva_rutas_internas(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $dueno = $this->duenoDe($cafe);
        $falso = Notificacion::forceCreate([
            'id' => (string) Str::uuid(),
            'type' => 'App\\Notifications\\AvisoInterno',
            'notifiable_type' => $dueno->getMorphClass(),
            'notifiable_id' => $dueno->id,
            'data' => ['tipo' => 'pedido_nuevo', 'titulo' => 'x', 'texto' => 'x', 'ruta' => 'plataforma.equipo.index', 'parametros' => []],
        ]);

        $this->actingAs($dueno)->post(route('panel.notificaciones.abrir', $falso->id))
            ->assertRedirect(route('panel.notificaciones.index'));
    }
}
