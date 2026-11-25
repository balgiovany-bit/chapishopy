<?php

namespace Tests\Feature\Autenticacion;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El doble factor se activa escaneando un código QR. El QR contiene la clave
 * secreta, así que se genera en el servidor: nunca se pide a un servicio
 * externo (que la vería) ni se arma en el JavaScript de la página.
 */
class CodigoQrDosFactoresTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    /** Extrae el SVG del QR embebido como imagen data:. */
    private function svgDelQr(TestResponse $respuesta): string
    {
        preg_match('#data-qr-dos-factores[^>]*src="data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)"|src="data:image/svg\+xml;base64,([A-Za-z0-9+/=]+)"[^>]*data-qr-dos-factores#', $respuesta->getContent(), $coincidencia);
        $base64 = ($coincidencia[1] ?? '') ?: ($coincidencia[2] ?? '');
        $this->assertNotSame('', $base64, 'La página debe mostrar el QR como imagen SVG embebida.');

        return (string) base64_decode($base64, true);
    }

    public function test_el_dueno_ve_el_qr_para_activar_el_doble_factor(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);

        $respuesta = $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))->assertOk();
        $svg = $this->svgDelQr($respuesta);
        $secreto = $dueno->refresh()->dos_factores_secreto;

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        // La clave va codificada en los módulos del QR, no como texto dentro del SVG.
        $this->assertStringNotContainsString($secreto, $svg);
        $this->assertStringNotContainsString($dueno->email, $svg);
        // La clave manual sigue disponible para quien no puede escanear.
        $respuesta->assertSee('Escanee el código')->assertSee('Ingresar clave de configuración');
    }

    public function test_el_qr_no_se_pide_a_ningun_servicio_externo(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);
        $contenido = $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))->getContent();

        foreach (['chart.googleapis.com', 'api.qrserver.com', 'quickchart.io', 'qrcode', 'otpauth%3A'] as $externo) {
            $this->assertStringNotContainsStringIgnoringCase($externo, $contenido);
        }
    }

    public function test_la_pagina_con_la_clave_no_se_guarda_en_cache(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);

        $cache = $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))->headers->get('Cache-Control');

        $this->assertStringContainsString('no-store', $cache);
    }

    public function test_el_administrador_de_plataforma_tambien_ve_el_qr(): void
    {
        $administrador = $this->crearAdministrador(conDosFactores: false);

        $respuesta = $this->actingAs($administrador, 'plataforma')->get(route('plataforma.dos-factores.edit'))->assertOk();

        $this->assertStringStartsWith('<svg', $this->svgDelQr($respuesta));
    }

    public function test_con_el_doble_factor_ya_activo_no_se_muestra_ningun_qr(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))
            ->assertOk()
            ->assertDontSee('data-qr-dos-factores', false);
    }
}
