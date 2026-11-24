<?php

namespace Tests\Feature\Multitienda;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Multitienda\ContextoTienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El middleware de tenencia de los frentes públicos le pregunta a una
 * estrategia cuál es la tienda; cambiar de estrategia es cambiar configuración.
 */
class ResolucionTiendaPublicaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Ruta mínima de prueba; la vitrina real llega en la fase 3.
        Route::middleware(['web', 'tienda.publica'])->group(function () {
            Route::get('/tienda/{tienda}/contexto-de-prueba', fn () => app(ContextoTienda::class)->tienda()->slug);
            Route::get('/contexto-de-prueba-subdominio', fn () => app(ContextoTienda::class)->tienda()->slug);
        });
    }

    public function test_por_segmento_de_ruta_resuelve_la_tienda_del_slug(): void
    {
        $this->crearTienda(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Activa]);
        $this->crearTienda(['slug' => 'textiles-xela', 'estado' => EstadoTienda::Activa]);

        $this->get('/tienda/cafe-antigua/contexto-de-prueba')->assertOk()->assertSeeText('cafe-antigua');
        $this->get('/tienda/textiles-xela/contexto-de-prueba')->assertOk()->assertSeeText('textiles-xela');
    }

    public function test_un_slug_inexistente_o_borrado_da_404(): void
    {
        $this->crearTienda(['slug' => 'borrada', 'estado' => EstadoTienda::Activa])->delete();

        $this->get('/tienda/no-existe/contexto-de-prueba')->assertNotFound();
        $this->get('/tienda/borrada/contexto-de-prueba')->assertNotFound();
    }

    public function test_una_tienda_en_borrador_no_es_publica(): void
    {
        $this->crearTienda(['slug' => 'en-preparacion', 'estado' => EstadoTienda::Borrador]);

        $this->get('/tienda/en-preparacion/contexto-de-prueba')->assertNotFound();
    }

    public function test_una_tienda_suspendida_muestra_pagina_de_aviso(): void
    {
        $this->crearTienda(['slug' => 'suspendida', 'estado' => EstadoTienda::Suspendida]);

        $this->get('/tienda/suspendida/contexto-de-prueba')
            ->assertServiceUnavailable()
            ->assertSee('no está disponible');
    }

    public function test_con_suscripcion_suspendida_la_vitrina_se_apaga(): void
    {
        $tienda = $this->crearTienda(['slug' => 'sin-pago', 'estado' => EstadoTienda::Activa]);
        $tienda->suscripcionVigente->forceFill(['estado' => EstadoSuscripcion::Suspendida])->save();

        $this->get('/tienda/sin-pago/contexto-de-prueba')->assertServiceUnavailable();
    }

    public function test_con_suscripcion_vencida_la_vitrina_sigue_en_periodo_de_gracia(): void
    {
        $tienda = $this->crearTienda(['slug' => 'en-gracia', 'estado' => EstadoTienda::Activa]);
        $tienda->suscripcionVigente->forceFill(['estado' => EstadoSuscripcion::Vencida, 'termina_at' => now()->subDay()])->save();

        $this->get('/tienda/en-gracia/contexto-de-prueba')->assertOk();
    }

    public function test_cambiar_a_subdominio_es_cambiar_configuracion(): void
    {
        config([
            'plataforma.resolucion_tienda' => 'subdominio',
            'plataforma.dominio_base' => 'tiendauniversal.test',
        ]);
        $this->crearTienda(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Activa]);

        $this->get('http://cafe-antigua.tiendauniversal.test/contexto-de-prueba-subdominio')
            ->assertOk()
            ->assertSeeText('cafe-antigua');
        $this->get('http://otra.tiendauniversal.test/contexto-de-prueba-subdominio')->assertNotFound();
    }
}
