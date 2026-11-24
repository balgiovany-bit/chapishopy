<?php

namespace Tests\Unit\Servicios;

use App\Servicios\Autenticacion\ServicioDosFactores;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ServicioDosFactoresTest extends TestCase
{
    /** Secreto ASCII "12345678901234567890" del RFC 6238, en base32. */
    private const SECRETO_RFC = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    private ServicioDosFactores $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicio = new ServicioDosFactores;
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** Vectores de prueba del apéndice B del RFC 6238 (SHA-1), truncados a 6 dígitos. */
    public static function vectoresRfc(): array
    {
        return [
            [59, '287082'],
            [1111111109, '081804'],
            [1111111111, '050471'],
            [1234567890, '005924'],
            [2000000000, '279037'],
        ];
    }

    #[DataProvider('vectoresRfc')]
    public function test_cumple_los_vectores_del_rfc_6238(int $tiempo, string $esperado): void
    {
        $this->assertSame($esperado, $this->servicio->codigoEnPaso(self::SECRETO_RFC, intdiv($tiempo, 30)));
    }

    public function test_acepta_el_codigo_actual_y_el_desfase_de_un_paso(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(1111111109));
        $paso = intdiv(1111111109, 30);

        $this->assertSame($paso, $this->servicio->verificarCodigo(self::SECRETO_RFC, '081804'));
        $this->assertSame($paso - 1, $this->servicio->verificarCodigo(self::SECRETO_RFC, $this->servicio->codigoEnPaso(self::SECRETO_RFC, $paso - 1)));
        $this->assertNull($this->servicio->verificarCodigo(self::SECRETO_RFC, $this->servicio->codigoEnPaso(self::SECRETO_RFC, $paso - 3)));
    }

    public function test_un_codigo_no_sirve_dos_veces(): void
    {
        Carbon::setTestNow(Carbon::createFromTimestamp(1111111109));
        $paso = $this->servicio->verificarCodigo(self::SECRETO_RFC, '081804');

        $this->assertNull($this->servicio->verificarCodigo(self::SECRETO_RFC, '081804', $paso));
    }

    public function test_rechaza_formatos_invalidos(): void
    {
        $this->assertNull($this->servicio->verificarCodigo(self::SECRETO_RFC, '12345'));
        $this->assertNull($this->servicio->verificarCodigo(self::SECRETO_RFC, 'abcdef'));
    }

    public function test_genera_secretos_y_codigos_de_recuperacion_validos(): void
    {
        $secreto = $this->servicio->generarSecreto();
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $secreto);
        $this->assertNotSame($secreto, $this->servicio->generarSecreto());

        $codigos = $this->servicio->generarCodigosRecuperacion();
        $this->assertCount(8, $codigos);
        $this->assertCount(8, array_unique($codigos));
        foreach ($codigos as $codigo) {
            $this->assertMatchesRegularExpression('/^[A-Z2-7]{5}-[A-Z2-7]{5}$/', $codigo);
        }
    }

    public function test_la_uri_de_aprovisionamiento_incluye_emisor_y_secreto(): void
    {
        $uri = $this->servicio->uriAprovisionamiento('ABCDEFGH', 'ana@tienda.test');

        $this->assertStringStartsWith('otpauth://totp/', $uri);
        $this->assertStringContainsString('secret=ABCDEFGH', $uri);
        $this->assertStringContainsString('ana%40tienda.test', $uri);
    }
}
