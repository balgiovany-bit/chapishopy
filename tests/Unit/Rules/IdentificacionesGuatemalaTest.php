<?php

namespace Tests\Unit\Rules;

use App\Rules\NitGuatemala;
use App\Rules\TelefonoGuatemala;
use Illuminate\Contracts\Validation\ValidationRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * NIT con el dígito verificador oficial (módulo 11), CUI de 13 dígitos con
 * su verificador y su departamento y municipio, y teléfono según el plan de
 * numeración de Guatemala. Las reglas reciben el valor ya normalizado.
 */
class IdentificacionesGuatemalaTest extends TestCase
{
    private function pasa(ValidationRule $regla, mixed $valor): bool
    {
        $paso = true;
        $regla->validate('campo', $valor, function () use (&$paso) {
            $paso = false;
        });

        return $paso;
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function nits(): array
    {
        return [
            'NIT válido' => ['1234567'.'9', true],
            'NIT válido que termina en K' => ['576937K', true],
            'otro dígito verificador equivocado' => ['10000023', false],
            'NIT de ocho dígitos válido' => ['950000051', true],
            'dígito verificador equivocado' => ['12345678', false],
            'K donde no corresponde' => ['1234567K', false],
            'letras' => ['ABC1234', false],
            'demasiado corto' => ['123', false],
            'CUI válido' => ['2400000050101', true],
            'CUI con verificador equivocado' => ['2400000060101', false],
            'CUI con departamento inexistente' => ['2400000052301', false],
            'CUI con municipio inexistente' => ['2400000051799', false],
            'CF sin permitirlo' => ['CF', false],
        ];
    }

    #[DataProvider('nits')]
    public function test_valida_el_nit(string $valor, bool $esperado): void
    {
        $this->assertSame($esperado, $this->pasa(new NitGuatemala, $valor));
    }

    public function test_las_comprobaciones_publicas_no_fallan_con_cualquier_texto(): void
    {
        foreach (['', '1', '1000000K', 'ABCDEFGHIJKLM', '24000000501011'] as $valor) {
            $this->assertFalse(NitGuatemala::esCuiValido($valor), $valor);
        }
        $this->assertFalse(NitGuatemala::esNitValido(''));
    }

    public function test_cf_se_acepta_solo_cuando_se_permite(): void
    {
        $this->assertTrue($this->pasa(new NitGuatemala(permitirConsumidorFinal: true), 'CF'));
        $this->assertFalse($this->pasa(new NitGuatemala, 'CF'));
    }

    public function test_normaliza_el_nit_como_lo_escribe_la_gente(): void
    {
        $this->assertSame('576937K', NitGuatemala::normalizar(' 576937-k '));
        $this->assertSame('CF', NitGuatemala::normalizar('c/f'));
        $this->assertSame('CF', NitGuatemala::normalizar('C.F.'));
        $this->assertSame('2400000050101', NitGuatemala::normalizar('2400 00005 0101'));
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function telefonos(): array
    {
        return [
            'celular' => ['55551234', true],
            'celular que empieza en 3' => ['30001234', true],
            'fijo de la capital' => ['22223333', true],
            'fijo del interior' => ['77654321', true],
            'empieza en 1' => ['15551234', false],
            'empieza en 8' => ['85551234', false],
            'empieza en 0' => ['05551234', false],
            'siete dígitos' => ['5555123', false],
            'nueve dígitos' => ['555512345', false],
            'letras' => ['5555ABCD', false],
        ];
    }

    #[DataProvider('telefonos')]
    public function test_valida_el_telefono(string $valor, bool $esperado): void
    {
        $this->assertSame($esperado, $this->pasa(new TelefonoGuatemala, $valor));
    }

    public function test_normaliza_el_telefono_con_codigo_de_pais_y_separadores(): void
    {
        $this->assertSame('55551234', TelefonoGuatemala::normalizar('+502 5555-1234'));
        $this->assertSame('55551234', TelefonoGuatemala::normalizar('(502) 5555 1234'));
        $this->assertSame('22223333', TelefonoGuatemala::normalizar('2222-3333'));
        $this->assertSame('55551234', TelefonoGuatemala::normalizar('00502 55551234'));
    }
}
