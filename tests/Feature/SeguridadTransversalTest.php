<?php

namespace Tests\Feature;

use App\Enums\EventoAuditoria;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class SeguridadTransversalTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_las_respuestas_llevan_las_cabeceras_de_seguridad(): void
    {
        $respuesta = $this->get(route('panel.ingresar'))->assertOk();

        $csp = $respuesta->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertStringContainsString(config('plataforma.origen_imagenes'), $csp);
        $this->assertStringNotContainsString('img-src *', $csp);
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $csp);
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff');
        $respuesta->assertHeader('X-Frame-Options', 'DENY');
        $respuesta->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    /**
     * Inspección del 03/12/2026: el disco local registraba las rutas GET y PUT
     * de storage/{path} (firmadas, pero sin uso). Menos superficie: no existen.
     */
    public function test_no_hay_rutas_para_servir_ni_recibir_archivos_del_disco_local(): void
    {
        foreach (app('router')->getRoutes() as $ruta) {
            $this->assertNotSame('storage/{path}', $ruta->uri(), 'storage/{path} no debe existir ('.implode('|', $ruta->methods()).')');
        }
        $this->put('/storage/cualquier/archivo.txt', ['x' => 1])->assertNotFound();
    }

    public function test_la_pagina_de_inicio_y_el_registro_cargan(): void
    {
        $this->get(route('inicio'))->assertOk()->assertSee('Crear mi tienda');
        $this->get(route('registro.create'))->assertOk();
    }

    public function test_la_auditoria_nunca_guarda_secretos(): void
    {
        $registro = app(ServicioAuditoria::class)->registrar(EventoAuditoria::InicioSesionFallido, datos: [
            'email' => 'a@a.test',
            'password' => 'secreta',
            'token' => 'abc',
            'anidado' => ['firma_webhook' => 'xyz', 'visible' => 'si'],
            'numero_tarjeta' => '4111111111111111',
        ]);

        $this->assertSame(['email' => 'a@a.test', 'anidado' => ['visible' => 'si']], $registro->refresh()->datos);
    }

    public function test_los_registros_de_auditoria_no_se_modifican(): void
    {
        $registro = app(ServicioAuditoria::class)->registrar(EventoAuditoria::CierreSesion);

        $this->expectException(\LogicException::class);
        $registro->forceFill(['ip' => '1.1.1.1'])->save();
    }

    public function test_el_panel_lista_y_formularios_cargan_para_el_dueno(): void
    {
        $dueno = $this->crearDueno();
        $empleado = $this->crearEmpleado($dueno->tienda);

        foreach ([
            route('panel.inicio'),
            route('panel.usuarios.index'),
            route('panel.usuarios.create'),
            route('panel.usuarios.edit', $empleado),
            route('panel.tienda.edit'),
            route('panel.perfil.edit'),
            route('panel.dos-factores.edit'),
        ] as $url) {
            $this->actingAs($dueno)->get($url)->assertOk();
        }
    }

    public function test_un_empleado_no_edita_la_configuracion_de_la_tienda(): void
    {
        $dueno = $this->crearDueno();
        $empleado = $this->crearEmpleado($dueno->tienda);

        $this->actingAs($empleado)->get(route('panel.tienda.edit'))->assertForbidden();
        $this->actingAs($empleado)->put(route('panel.tienda.update'), ['nombre' => 'Hackeada'])->assertForbidden();
    }
}
