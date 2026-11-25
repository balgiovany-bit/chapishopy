<?php

namespace Tests\Unit\Servicios;

use App\Servicios\Contenido\ConversorHtmlMarkdown;
use App\Servicios\Contenido\RenderizadorMarkdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Convierte a Markdown el HTML que guardaba el saneador anterior (solo su
 * lista blanca). Un error aquí solo puede estropear el formato: el resultado
 * pasa por el renderizador con el HTML escapado.
 */
class ConversorHtmlMarkdownTest extends TestCase
{
    private function convertir(string $html): string
    {
        return (new ConversorHtmlMarkdown)->convertir($html);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function casos(): array
    {
        return [
            'párrafos' => ['<p>Uno</p><p>Dos</p>', "Uno\n\nDos"],
            'salto de línea' => ['<p>Uno<br>Dos</p>', "Uno\\\nDos"],
            'títulos' => ['<h2>A</h2><h3>B</h3><h4>C</h4>', "## A\n\n### B\n\n#### C"],
            'negrita y cursiva' => ['<p><strong>fuerte</strong> y <em>suave</em></p>', '**fuerte** y *suave*'],
            'subrayado queda como texto' => ['<p><u>marca</u></p>', 'marca'],
            'lista' => ['<ul><li>Uno</li><li>Dos</li></ul>', "- Uno\n- Dos"],
            'lista numerada' => ['<ol><li>Uno</li><li>Dos</li></ol>', "1. Uno\n2. Dos"],
            'cita' => ['<blockquote>Calidad</blockquote>', '> Calidad'],
            'enlace' => ['<a href="https://x.example/a" rel="nofollow noopener noreferrer">sitio</a>', '[sitio](https://x.example/a)'],
            'línea' => ['<p>a</p><hr><p>b</p>', "a\n\n---\n\nb"],
            'caracteres de markdown se escapan' => ['<p>2*3 = 6 y _nota_ [x]</p>', '2\\*3 = 6 y \\_nota\\_ \\[x\\]'],
            'entidades' => ['<p>5 &lt; 6 &amp; listo</p>', '5 < 6 & listo'],
            'texto plano' => ['Sin etiquetas', 'Sin etiquetas'],
        ];
    }

    #[DataProvider('casos')]
    public function test_convierte(string $html, string $esperado): void
    {
        $this->assertSame($esperado, $this->convertir($html));
    }

    public function test_el_contenido_convertido_se_renderiza_con_la_misma_estructura(): void
    {
        $html = '<h2>Envíos</h2><p>A <strong>toda</strong> Guatemala.</p><ul><li>Capital</li><li>Interior</li></ul>';
        $renderizado = (new RenderizadorMarkdown)->html($this->convertir($html));

        $this->assertStringContainsString('<h2>Envíos</h2>', $renderizado);
        $this->assertStringContainsString('<strong>toda</strong>', $renderizado);
        $this->assertStringContainsString('<li>Capital</li>', $renderizado);
    }

    public function test_un_texto_que_parece_html_no_se_vuelve_etiqueta(): void
    {
        $markdown = $this->convertir('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>');

        $this->assertStringNotContainsString('<script', (new RenderizadorMarkdown)->html($markdown));
    }
}
