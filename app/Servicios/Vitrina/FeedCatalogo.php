<?php

namespace App\Servicios\Vitrina;

use App\Models\Producto;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use DOMDocument;
use DOMElement;

/**
 * Feed de catálogo de la tienda activa en el formato RSS 2.0 de Google
 * Merchant: un elemento por variante activa de cada producto visible, con
 * precio, disponibilidad (nunca el stock exacto), enlace e imagen. Se arma con
 * DOMDocument, así que un nombre con "&" o "<" no rompe el XML, y se guarda
 * en la caché de la vitrina, que se invalida al cambiar el catálogo.
 */
class FeedCatalogo
{
    private const GOOGLE = 'http://base.google.com/ns/1.0';

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly CacheVitrina $cache,
        private readonly AlmacenImagenes $almacen,
    ) {}

    public function xml(): string
    {
        $tienda = $this->contexto->tienda();

        return $this->cache->recordar((int) $tienda->id, 'feed', function () use ($tienda) {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->formatOutput = true;
            $rss = $dom->createElement('rss');
            $rss->setAttribute('version', '2.0');
            $rss->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:g', self::GOOGLE);
            $dom->appendChild($rss);

            $canal = $dom->createElement('channel');
            $rss->appendChild($canal);
            $this->texto($dom, $canal, 'title', $tienda->nombre);
            $this->texto($dom, $canal, 'link', route('vitrina.portada', ['tienda' => $tienda->slug]));
            $this->texto($dom, $canal, 'description', 'Catálogo de '.$tienda->nombre);

            Producto::visiblesEnVitrina()
                ->with(['variantesActivas.valores', 'imagenes:id,tienda_id,producto_id,public_id,orden'])
                ->orderBy('id')
                ->each(function (Producto $producto) use ($dom, $canal, $tienda) {
                    foreach ($producto->variantesActivas as $variante) {
                        $canal->appendChild($this->elemento($dom, $tienda->nombre, $tienda->slug, $producto, $variante));
                    }
                });

            return (string) $dom->saveXML();
        });
    }

    private function elemento(DOMDocument $dom, string $marca, string $slugTienda, Producto $producto, Variante $variante): DOMElement
    {
        $item = $dom->createElement('item');
        $descripcion = $producto->tieneOpciones() ? $variante->descripcion() : '';
        $imagen = $variante->imagen_public_id ?? $producto->imagenes->first()?->public_id;

        foreach (array_filter([
            'id' => $variante->sku ?: 'V'.$variante->id,
            'item_group_id' => $producto->tieneOpciones() ? 'P'.$producto->id : null,
            'title' => trim($producto->nombre.($descripcion !== '' ? ' · '.$descripcion : '')),
            'description' => mb_substr((string) ($producto->descripcion_corta ?: $producto->descripcion ?: $producto->nombre), 0, 5000),
            'link' => route('vitrina.producto', ['tienda' => $slugTienda, 'producto' => $producto->slug]),
            'image_link' => $imagen ? $this->almacen->url($imagen, 800) : null,
            'price' => $variante->precio.' GTQ',
            'availability' => $variante->stock > 0 ? 'in_stock' : 'out_of_stock',
            'condition' => 'new',
            'brand' => $marca,
        ], fn ($valor) => $valor !== null && $valor !== '') as $campo => $valor) {
            $nodo = $dom->createElementNS(self::GOOGLE, 'g:'.$campo);
            $nodo->appendChild($dom->createTextNode((string) $valor));
            $item->appendChild($nodo);
        }

        return $item;
    }

    private function texto(DOMDocument $dom, DOMElement $padre, string $nombre, string $valor): void
    {
        $nodo = $dom->createElement($nombre);
        $nodo->appendChild($dom->createTextNode($valor));
        $padre->appendChild($nodo);
    }
}
