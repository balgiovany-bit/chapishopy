<?php

namespace App\Servicios\Contenido;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Saneador de HTML por lista blanca, sin dependencias.
 *
 * No "limpia" el árbol recibido: lo interpreta con el parser HTML5 de PHP (el
 * mismo algoritmo que usan los navegadores, así no hay diferencias de
 * interpretación que exploten) y escribe una salida nueva copiando solo
 * etiquetas y atributos permitidos. Lo que no está en la lista no pasa:
 *
 * - Etiquetas peligrosas (script, style, iframe, svg, form...) se descartan
 *   con todo su contenido.
 * - Etiquetas desconocidas se descartan pero conservan su texto.
 * - El único atributo que sobrevive es href en <a>, y solo con http, https,
 *   mailto o tel. Los enlaces llevan rel="nofollow noopener noreferrer".
 * - Comentarios fuera.
 *
 * Se aplica al guardar, no al mostrar: lo que queda en la base ya es seguro.
 */
class SaneadorHtml
{
    /** Etiqueta de entrada => etiqueta de salida. */
    private const PERMITIDAS = [
        'p' => 'p', 'br' => 'br', 'hr' => 'hr',
        'h1' => 'h2', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h4', 'h6' => 'h4',
        'strong' => 'strong', 'b' => 'strong', 'em' => 'em', 'i' => 'em', 'u' => 'u',
        'ul' => 'ul', 'ol' => 'ol', 'li' => 'li', 'blockquote' => 'blockquote', 'a' => 'a',
    ];

    /** Se descartan enteras, con su contenido. */
    private const DESCARTADAS = [
        'script', 'style', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'svg', 'math',
        'form', 'input', 'button', 'select', 'option', 'textarea', 'template', 'noscript', 'noembed',
        'head', 'title', 'meta', 'link', 'base', 'img', 'picture', 'video', 'audio', 'source', 'track',
        'canvas', 'map', 'area', 'xmp', 'plaintext', 'noframes', 'dialog',
    ];

    private const VACIAS = ['br', 'hr'];

    private const ESQUEMAS_PERMITIDOS = ['http', 'https', 'mailto', 'tel'];

    /** Más allá de esta profundidad solo se conserva el texto. */
    private const PROFUNDIDAD_MAXIMA = 40;

    public function sanear(string $entrada): string
    {
        $entrada = trim($entrada);

        if ($entrada === '') {
            return '';
        }

        if (! $this->pareceHtml($entrada)) {
            return $this->parrafosDeTextoPlano($entrada);
        }

        $documento = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$entrada, LIBXML_NOERROR);

        return trim($this->hijos($documento->body, 0));
    }

    /** Texto con "<etiqueta", "</" o "<!": se trata como HTML. "5 < 6" no. */
    private function pareceHtml(string $texto): bool
    {
        return preg_match('/<[a-z!\/]/i', $texto) === 1;
    }

    /** Párrafos por líneas en blanco y saltos de línea simples como <br>. */
    private function parrafosDeTextoPlano(string $texto): string
    {
        $bloques = preg_split('/\R\s*\R/u', str_replace("\r\n", "\n", $texto)) ?: [];

        return collect($bloques)
            ->map(fn (string $bloque) => trim($bloque))
            ->filter(fn (string $bloque) => $bloque !== '')
            ->map(fn (string $bloque) => '<p>'.implode('<br>', array_map(
                fn (string $linea) => $this->escaparTexto(trim($linea)),
                preg_split('/\R/u', $bloque) ?: [],
            )).'</p>')
            ->implode('');
    }

    private function hijos(Node $padre, int $profundidad): string
    {
        $salida = '';

        foreach ($padre->childNodes as $nodo) {
            $salida .= $this->nodo($nodo, $profundidad);
        }

        return $salida;
    }

    private function nodo(Node $nodo, int $profundidad): string
    {
        if ($nodo instanceof Text) {
            return $this->escaparTexto($nodo->data);
        }

        // Comentarios, instrucciones y cualquier otro tipo de nodo: fuera.
        if (! $nodo instanceof Element) {
            return '';
        }

        $nombre = strtolower($nodo->localName);

        if (in_array($nombre, self::DESCARTADAS, true)) {
            return '';
        }

        if ($profundidad >= self::PROFUNDIDAD_MAXIMA) {
            return $this->escaparTexto($nodo->textContent ?? '');
        }

        $salida = self::PERMITIDAS[$nombre] ?? null;

        if ($salida === null) {
            return $this->hijos($nodo, $profundidad + 1);
        }

        if ($salida === 'a') {
            return $this->enlace($nodo, $profundidad);
        }

        if (in_array($salida, self::VACIAS, true)) {
            return "<{$salida}>";
        }

        return "<{$salida}>".$this->hijos($nodo, $profundidad + 1)."</{$salida}>";
    }

    /** Un enlace con destino no permitido se convierte en su texto. */
    private function enlace(Element $nodo, int $profundidad): string
    {
        $contenido = $this->hijos($nodo, $profundidad + 1);
        $destino = $this->destinoPermitido($nodo->getAttribute('href'));

        if ($destino === null) {
            return $contenido;
        }

        return '<a href="'.htmlspecialchars($destino, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8')
            .'" rel="nofollow noopener noreferrer">'.$contenido.'</a>';
    }

    /**
     * Solo URL absolutas con esquema de la lista blanca. Se decide sobre el
     * valor ya decodificado por el parser, así que "jav&#x09;ascript:" llega
     * como "jav\tascript:" y no coincide con ningún esquema permitido.
     */
    private function destinoPermitido(?string $href): ?string
    {
        $href = trim((string) $href);

        if ($href === '' || preg_match('/[\x00-\x1F\x7F\s]/', $href) === 1) {
            return null;
        }

        if (preg_match('/^([a-z][a-z0-9+.\-]*):/i', $href, $coincidencia) !== 1) {
            return null;
        }

        $esquema = strtolower($coincidencia[1]);

        if (! in_array($esquema, self::ESQUEMAS_PERMITIDOS, true)) {
            return null;
        }

        if (in_array($esquema, ['http', 'https'], true) && filter_var($href, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $href;
    }

    private function escaparTexto(string $texto): string
    {
        return htmlspecialchars($texto, ENT_NOQUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
    }
}
