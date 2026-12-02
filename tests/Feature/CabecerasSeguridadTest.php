<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Cabeceras de seguridad (adelantadas a la fase 4): la vitrina ya muestra
 * contenido escrito por los comercios, así que la CSP es defensa activa.
 * Se verifican en los tres frentes.
 */
class CabecerasSeguridadTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    /** @return array<string, string> */
    private function directivas(string $csp): array
    {
        return collect(explode(';', $csp))
            ->map(fn (string $directiva) => trim($directiva))
            ->filter()
            ->mapWithKeys(fn (string $directiva) => [strtok($directiva, ' ') => trim(substr($directiva, strlen(strtok($directiva, ' '))))])
            ->all();
    }

    private function verificar(TestResponse $respuesta): void
    {
        $respuesta->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = $this->directivas((string) $respuesta->headers->get('Content-Security-Policy'));

        $this->assertSame("'self'", $csp['default-src'] ?? null);
        $this->assertMatchesRegularExpression("/^'self' 'nonce-[A-Za-z0-9+\/=]+'$/", $csp['script-src'] ?? '', 'script-src: solo propio y con nonce.');
        $this->assertStringNotContainsString('unsafe-inline', $csp['script-src'] ?? '');
        $this->assertStringNotContainsString('unsafe-eval', $csp['script-src'] ?? '');
        $this->assertStringNotContainsString('unsafe-inline', $csp['style-src'] ?? '');
        $this->assertSame("'none'", $csp['object-src'] ?? null);
        $this->assertSame("'none'", $csp['frame-ancestors'] ?? null);
        $this->assertSame("'self'", $csp['base-uri'] ?? null);
        $this->assertSame("'self'", $csp['form-action'] ?? null);
        // Imágenes: propias, data: (QR y relleno) y solo el CDN configurado; nunca cualquier origen.
        $this->assertSame("'self' data: ".config('plataforma.origen_imagenes').' https://tile.openstreetmap.org', $csp['img-src'] ?? null);
        $this->assertStringNotContainsString('*', implode(' ', $csp));
    }

    public function test_la_vitrina_el_panel_y_la_plataforma_envian_las_cabeceras(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $producto = $this->crearProductoSimple($tienda, 'Café de altura');

        $this->verificar($this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk());
        $this->verificar($this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $producto->slug]))->assertOk());
        $this->verificar($this->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))->assertOk());
        $this->verificar($this->actingAs($this->duenoDe($tienda))->get(route('panel.inicio'))->assertOk());
        $this->verificar($this->get(route('plataforma.ingresar'))->assertOk());
        $this->verificar($this->get(route('inicio'))->assertOk());
    }

    public function test_las_paginas_de_error_tambien_las_llevan(): void
    {
        $this->verificar($this->get('/tienda/no-existe')->assertNotFound());
    }

    public function test_hsts_solo_sobre_https(): void
    {
        $this->get(route('inicio'))->assertHeaderMissing('Strict-Transport-Security');
        $this->get(str_replace('http://', 'https://', route('inicio')))
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_las_paginas_con_datos_del_comprador_no_se_guardan_en_cache(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->assertStringContainsString('no-store', (string) $this->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', (string) $this->actingAs($this->duenoDe($tienda))->get(route('panel.inicio'))->headers->get('Cache-Control'));
    }
}
