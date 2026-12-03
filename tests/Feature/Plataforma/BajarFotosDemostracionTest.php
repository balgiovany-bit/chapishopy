<?php

namespace Tests\Feature\Plataforma;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * demo:fotos (03/12/2026: corrió completo sin bajar ni una foto y solo decía
 * «ConnectionException»). Cuando la causa es de entorno —sin certificados o
 * con la llave rechazada— se detiene en la primera petición, dice qué
 * revisar y no toca la carpeta de fotos del repositorio.
 */
class BajarFotosDemostracionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.pexels.llave' => 'llave-de-prueba']);
    }

    public function test_una_llave_rechazada_detiene_todo_en_la_primera_peticion(): void
    {
        Http::fake(['api.pexels.com/*' => Http::response(['error' => 'Unauthorized'], 401)]);

        $this->artisan('demo:fotos', ['--forzar' => true])
            ->expectsOutputToContain('Pexels rechazó la llave')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_sin_conexion_segura_explica_los_certificados(): void
    {
        Http::fake(['*' => Http::failedConnection()]);

        $this->artisan('demo:fotos', ['--forzar' => true])
            ->expectsOutputToContain('curl.cainfo')
            ->assertFailed();

        Http::assertSentCount(1);
    }

    public function test_la_llave_no_aparece_en_la_salida(): void
    {
        Http::fake(['api.pexels.com/*' => Http::response([], 401)]);

        $this->artisan('demo:fotos', ['--forzar' => true])
            ->doesntExpectOutputToContain('llave-de-prueba')
            ->assertFailed();
    }
}
