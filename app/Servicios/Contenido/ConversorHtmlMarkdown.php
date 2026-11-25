<?php

namespace App\Servicios\Contenido;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;

/**
 * Convierte a Markdown el HTML de las páginas guardadas con el saneador
 * anterior. Ese HTML solo podía traer p, br, hr, h2-h4, strong, em, u, ul,
 * ol, li, blockquote y a; cualquier otra etiqueta se desenvuelve y queda su
 * texto. Lo usa la migración que pasó las páginas a Markdown.
 *
 * Un error aquí solo estropea el formato, nunca inyecta: el resultado se
 * muestra con RenderizadorMarkdown, que escapa todo HTML.
 */
class ConversorHtmlMarkdown
{
    private const BLOQUES = ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'hr', 'div'];

    public function convertir(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $documento = HTMLDocument::createFromString('<!DOCTYPE html><body>'.$html, LIBXML_NOERROR);

        return trim(implode("\n\n", $this->bloques($documento->body)));
    }

    /** @return list<string> */
    private function bloques(Node $padre): array
    {
        $bloques = [];
        $enLinea = '';

        foreach ($padre->childNodes as $nodo) {
            if ($nodo instanceof Element && in_array(strtolower($nodo->localName), self::BLOQUES, true)) {
                $bloques[] = $this->parrafo($enLinea);
                $enLinea = '';
                $bloques[] = $this->bloque($nodo);

                continue;
            }

            $enLinea .= $this->enLinea($nodo);
        }

        $bloques[] = $this->parrafo($enLinea);

        return array_values(array_filter($bloques, fn (string $bloque) => $bloque !== ''));
    }

    private function bloque(Element $elemento): string
    {
        $nombre = strtolower($elemento->localName);

        return match ($nombre) {
            'hr' => '---',
            'h1', 'h2' => $this->titulo(2, $elemento),
            'h3' => $this->titulo(3, $elemento),
            'h4', 'h5', 'h6' => $this->titulo(4, $elemento),
            'ul', 'ol' => $this->lista($elemento, $nombre === 'ol'),
            'blockquote' => $this->cita($elemento),
            default => implode("\n\n", $this->bloques($elemento)),
        };
    }

    private function titulo(int $nivel, Element $elemento): string
    {
        $texto = trim($this->hijosEnLinea($elemento));

        return $texto === '' ? '' : str_repeat('#', $nivel).' '.$texto;
    }

    private function lista(Element $elemento, bool $numerada): string
    {
        $renglones = [];
        $numero = 1;

        foreach ($elemento->childNodes as $hijo) {
            if ($hijo instanceof Element && strtolower($hijo->localName) === 'li') {
                $renglones[] = ($numerada ? ($numero++).'. ' : '- ').trim($this->hijosEnLinea($hijo));
            }
        }

        return implode("\n", $renglones);
    }

    private function cita(Element $elemento): string
    {
        $contenido = implode("\n\n", $this->bloques($elemento));

        return implode("\n", array_map(fn (string $linea) => rtrim('> '.$linea), explode("\n", $contenido)));
    }

    private function enLinea(Node $nodo): string
    {
        if ($nodo instanceof Text) {
            return $this->escapar($nodo->data);
        }

        if (! $nodo instanceof Element) {
            return '';
        }

        $contenido = fn () => $this->hijosEnLinea($nodo);

        return match (strtolower($nodo->localName)) {
            'br' => "\\\n",
            'strong', 'b' => $this->envolver('**', $contenido()),
            'em', 'i' => $this->envolver('*', $contenido()),
            'a' => $this->enlace($nodo),
            default => $contenido(),
        };
    }

    private function hijosEnLinea(Node $padre): string
    {
        $salida = '';

        foreach ($padre->childNodes as $hijo) {
            $salida .= $this->enLinea($hijo);
        }

        return $salida;
    }

    private function envolver(string $marca, string $texto): string
    {
        return trim($texto) === '' ? $texto : $marca.$texto.$marca;
    }

    private function enlace(Element $elemento): string
    {
        $texto = $this->hijosEnLinea($elemento);
        $destino = trim((string) $elemento->getAttribute('href'));

        if ($destino === '' || preg_match('/\s/', $destino) === 1) {
            return $texto;
        }

        return '['.$texto.']('.str_replace(['(', ')'], ['%28', '%29'], $destino).')';
    }

    /** Un párrafo que empieza como bloque de Markdown ("# ", "> ", "- ") se escapa. */
    private function parrafo(string $texto): string
    {
        $texto = trim($texto);

        return preg_replace('/^([#>+\-])/', '\\\\$1', $texto) ?? $texto;
    }

    /** Los caracteres con significado en Markdown se escapan; el resto queda igual. */
    private function escapar(string $texto): string
    {
        return preg_replace('/([\\\\`*_\[\]])/', '\\\\$1', $texto) ?? $texto;
    }
}
