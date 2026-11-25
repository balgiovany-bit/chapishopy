<?php

namespace App\Servicios\Contenido;

use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use League\CommonMark\MarkdownConverter;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * Renderiza el Markdown de las páginas de contenido.
 *
 * El comercio no escribe HTML, así que no hay HTML que sanear: todo lo que
 * escriba como etiqueta se escapa y llega al navegador como texto. Los
 * valores por defecto de CommonMark son inseguros (HTML permitido, enlaces
 * javascript: permitidos, sin límites), por eso cada opción va explícita:
 *
 * - html_input = escape: "<script>" se muestra, no se ejecuta.
 * - allow_unsafe_links = false: fuera javascript:, vbscript:, file: y data:.
 * - Límites de anidamiento y de delimitadores: un texto patológico no agota
 *   la CPU de la petición.
 * - Enlaces externos con rel="nofollow noopener noreferrer".
 * - Imágenes como su texto alternativo: una imagen externa serviría para
 *   rastrear visitantes (y la CSP la bloquearía de todos modos).
 */
class RenderizadorMarkdown
{
    private const CONFIGURACION = [
        'html_input' => 'escape',
        'allow_unsafe_links' => false,
        'max_nesting_level' => 20,
        'max_delimiters_per_line' => 500,
        'renderer' => ['soft_break' => "\n"],
        'external_link' => [
            'internal_hosts' => [],
            'open_in_new_window' => true,
            'nofollow' => 'external',
            'noopener' => 'external',
            'noreferrer' => 'external',
        ],
    ];

    public function html(string $markdown): string
    {
        $markdown = trim(str_replace(["\r\n", "\r"], "\n", $markdown));

        if ($markdown === '') {
            return '';
        }

        return (string) $this->convertidor()->convert($markdown);
    }

    private function convertidor(): MarkdownConverter
    {
        $entorno = new Environment(self::CONFIGURACION);
        $entorno->addExtension(new CommonMarkCoreExtension);
        $entorno->addExtension(new AutolinkExtension);
        $entorno->addExtension(new StrikethroughExtension);
        $entorno->addExtension(new ExternalLinkExtension);

        // Prioridad mayor que la del núcleo: la imagen se pinta como su texto.
        $entorno->addRenderer(Image::class, new class implements NodeRendererInterface
        {
            public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
            {
                return $childRenderer->renderNodes($node->children());
            }
        }, 100);

        return new MarkdownConverter($entorno);
    }
}
