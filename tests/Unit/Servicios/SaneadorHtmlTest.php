<?php

namespace Tests\Unit\Servicios;

use App\Servicios\Contenido\SaneadorHtml;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * El saneador reconstruye un árbol nuevo copiando solo lo que está en la lista
 * blanca. Estos vectores son los clásicos de las hojas de trucos de XSS.
 */
class SaneadorHtmlTest extends TestCase
{
    private function sanear(string $html): string
    {
        return (new SaneadorHtml)->sanear($html);
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function vectores(): array
    {
        return [
            'script' => ['<p>a</p><script>alert(1)</script>', '<p>a</p>'],
            'script en mayúsculas' => ['<SCRIPT SRC=//x.example/x.js></SCRIPT>', ''],
            'evento en etiqueta permitida' => ['<p onmouseover="alert(1)">a</p>', '<p>a</p>'],
            'imagen con onerror' => ['<img src=x onerror=alert(1)>', ''],
            'svg con onload' => ['<svg onload=alert(1)><circle/></svg>', ''],
            'iframe' => ['<iframe src="https://x.example"></iframe>texto', 'texto'],
            'object y embed' => ['<object data="x"></object><embed src="x">', ''],
            'style' => ['<style>body{display:none}</style><p>a</p>', '<p>a</p>'],
            'atributo style' => ['<p style="position:fixed">a</p>', '<p>a</p>'],
            'enlace javascript' => ['<a href="javascript:alert(1)">x</a>', 'x'],
            'enlace javascript con mayúsculas y espacios' => ['<a href=" JaVaScRiPt:alert(1)">x</a>', 'x'],
            'enlace javascript con entidades' => ['<a href="jav&#x09;ascript:alert(1)">x</a>', 'x'],
            'enlace data' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">x</a>', 'x'],
            'enlace vbscript' => ['<a href="vbscript:msgbox(1)">x</a>', 'x'],
            'enlace relativo de protocolo' => ['<a href="//malo.example">x</a>', 'x'],
            'formulario' => ['<form action="https://x.example"><input name="clave"></form>', ''],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://x.example">', ''],
            'base' => ['<base href="https://x.example/">', ''],
            'comentario condicional' => ['<!--[if IE]><script>alert(1)</script><![endif]--><p>a</p>', '<p>a</p>'],
            'etiqueta desconocida conserva el texto' => ['<marquee>hola</marquee>', 'hola'],
            'texto escapado' => ['<p>5 < 6 & "comillas"</p>', '<p>5 &lt; 6 &amp; "comillas"</p>'],
            'atributo no permitido en enlace' => ['<a href="https://x.example" target="_top" onclick="x">x</a>', '<a href="https://x.example" rel="nofollow noopener noreferrer">x</a>'],
            'mailto permitido' => ['<a href="mailto:ventas@cafe.example">correo</a>', '<a href="mailto:ventas@cafe.example" rel="nofollow noopener noreferrer">correo</a>'],
            'tel permitido' => ['<a href="tel:+50222223333">llamar</a>', '<a href="tel:+50222223333" rel="nofollow noopener noreferrer">llamar</a>'],
            'anidado permitido' => ['<ul><li><strong>Uno</strong></li><li><em>Dos</em></li></ul>', '<ul><li><strong>Uno</strong></li><li><em>Dos</em></li></ul>'],
            'h1 baja a h2' => ['<h1>Título</h1>', '<h2>Título</h2>'],
            'b e i se normalizan' => ['<b>a</b><i>b</i>', '<strong>a</strong><em>b</em>'],
        ];
    }

    #[DataProvider('vectores')]
    public function test_sanea_el_vector(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, $this->sanear($entrada));
    }

    public function test_el_resultado_es_estable_al_sanear_dos_veces(): void
    {
        $html = '<h2>Envíos</h2><p>A <a href="https://x.example">toda</a> Guatemala.<br>Lunes a viernes.</p><blockquote>Calidad</blockquote>';
        $una = $this->sanear($html);

        $this->assertSame($una, $this->sanear($una));
    }

    public function test_conserva_tildes_y_enie(): void
    {
        $this->assertSame('<p>Año de cosecha: señorío, café</p>', $this->sanear('<p>Año de cosecha: señorío, café</p>'));
    }

    public function test_texto_plano_se_convierte_en_parrafos(): void
    {
        $this->assertSame('<p>Uno<br>dos</p><p>tres</p>', $this->sanear("Uno\ndos\n\n\ntres"));
    }

    public function test_entrada_vacia_da_cadena_vacia(): void
    {
        $this->assertSame('', $this->sanear('   '));
    }
}
