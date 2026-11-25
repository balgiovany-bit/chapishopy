<?php

namespace Tests\Unit\Servicios;

use App\Servicios\Contenido\RenderizadorMarkdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Las páginas se escriben en Markdown y se renderizan con el HTML de entrada
 * escapado: lo que el comercio escriba como etiqueta llega al navegador como
 * texto. La seguridad depende de esta configuración, así que se prueba aquí.
 */
class RenderizadorMarkdownTest extends TestCase
{
    private function html(string $markdown): string
    {
        return (new RenderizadorMarkdown)->html($markdown);
    }

    /** @return array<string, array{0: string}> */
    public static function etiquetasEscritas(): array
    {
        return [
            'script' => ['<script>alert(1)</script>'],
            'imagen con onerror' => ['<img src=x onerror=alert(1)>'],
            'iframe' => ['<iframe src="https://malo.example"></iframe>'],
            'svg' => ['<svg onload=alert(1)></svg>'],
            'style' => ['<style>body{display:none}</style>'],
            'bloque html' => ["<div onclick=\"x()\">\nhola\n</div>"],
            'comentario condicional' => ['<!--[if IE]><script>alert(1)</script><![endif]-->'],
        ];
    }

    #[DataProvider('etiquetasEscritas')]
    public function test_el_html_escrito_se_muestra_como_texto(string $entrada): void
    {
        $salida = $this->html($entrada);

        $this->assertStringContainsString('&lt;', $salida);
        $this->assertDoesNotMatchRegularExpression('/<(script|img|iframe|svg|style|div)\b/i', $salida);
        $this->assertStringNotContainsString('<!--', $salida);
    }

    /** @return array<string, array{0: string}> */
    public static function enlacesInseguros(): array
    {
        return [
            'javascript' => ['[clic](javascript:alert(1))'],
            'javascript en mayúsculas' => ['[clic](JaVaScRiPt:alert(1))'],
            'vbscript' => ['[clic](vbscript:msgbox(1))'],
            'data' => ['[clic](data:text/html;base64,PHNjcmlwdD4=)'],
            'file' => ['[clic](file:///etc/passwd)'],
            'autoenlace javascript' => ['<javascript:alert(1)>'],
            'referencia javascript' => ["[clic][r]\n\n[r]: javascript:alert(1)"],
        ];
    }

    #[DataProvider('enlacesInseguros')]
    public function test_los_enlaces_inseguros_no_llegan_a_un_href(string $entrada): void
    {
        $this->assertDoesNotMatchRegularExpression('/href="\s*(javascript|vbscript|data|file):/i', $this->html($entrada));
    }

    public function test_los_enlaces_permitidos_llevan_rel_seguro(): void
    {
        $salida = $this->html('[Nuestra finca](https://cafe.example/finca) o [escríbanos](mailto:ventas@cafe.example)');

        $this->assertStringContainsString('href="https://cafe.example/finca"', $salida);
        $this->assertMatchesRegularExpression('/<a [^>]*rel="[^"]*nofollow[^"]*"/', $salida);
        $this->assertMatchesRegularExpression('/<a [^>]*rel="[^"]*noopener[^"]*"/', $salida);
        $this->assertStringContainsString('href="mailto:ventas@cafe.example"', $salida);
    }

    public function test_las_imagenes_se_muestran_como_su_texto_alternativo(): void
    {
        $salida = $this->html('![Foto de la finca](https://rastreador.example/pixel.png)');

        $this->assertStringNotContainsString('<img', $salida);
        $this->assertStringNotContainsString('rastreador.example', $salida);
        $this->assertStringContainsString('Foto de la finca', $salida);
    }

    public function test_da_formato_basico(): void
    {
        $salida = $this->html("## Envíos\n\nA **toda** Guatemala, *rápido*.\n\n- Capital\n- Interior\n\n> Calidad garantizada");

        $this->assertStringContainsString('<h2>Envíos</h2>', $salida);
        $this->assertStringContainsString('<strong>toda</strong>', $salida);
        $this->assertStringContainsString('<em>rápido</em>', $salida);
        $this->assertStringContainsString('<li>Capital</li>', $salida);
        $this->assertStringContainsString('<blockquote>', $salida);
    }

    public function test_el_anidamiento_profundo_no_agota_recursos(): void
    {
        $inicio = microtime(true);
        $salida = $this->html(str_repeat('> ', 5000).'hola'."\n\n".str_repeat('*', 20000));

        $this->assertLessThan(5, microtime(true) - $inicio);
        $this->assertStringContainsString('hola', $salida);
    }

    public function test_texto_vacio_da_cadena_vacia(): void
    {
        $this->assertSame('', trim($this->html('   ')));
    }
}
