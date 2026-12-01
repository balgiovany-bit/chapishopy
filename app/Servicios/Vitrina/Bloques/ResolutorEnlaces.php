<?php

namespace App\Servicios\Vitrina\Bloques;

use App\Models\Categoria;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\Tienda;
use App\Servicios\Vitrina\EnlaceWhatsApp;

/**
 * Convierte los enlaces de las secciones (catalogo, categoria:12, https://…)
 * en direcciones. Los ids se buscan de una vez y con el ámbito de la tienda:
 * un id de otra tienda, borrado o sin publicar no da enlace.
 */
final class ResolutorEnlaces
{
    /** @var array<string, string> enlace => URL */
    private array $urls = [];

    /** El de WhatsApp se calcula al crear: este objeto no guarda la tienda. */
    private readonly ?string $whatsapp;

    /** @param  list<string>  $enlaces */
    public function __construct(array $enlaces, Tienda $tienda)
    {
        $this->whatsapp = EnlaceWhatsApp::para($tienda, 'Hola, tengo una consulta sobre '.$tienda->nombre.'.');

        $ids = ['categoria' => [], 'producto' => [], 'pagina' => []];
        foreach ($enlaces as $enlace) {
            if (preg_match('/^(categoria|producto|pagina):(\d+)\z/', $enlace, $partes) === 1) {
                $ids[$partes[1]][] = (int) $partes[2];
            }
        }

        if ($ids['categoria'] !== []) {
            foreach (Categoria::visiblesEnVitrina()->whereIn('id', array_unique($ids['categoria']))->get(['id', 'tienda_id', 'slug']) as $categoria) {
                $this->urls['categoria:'.$categoria->id] = route('vitrina.categoria', ['categoria' => $categoria->slug]);
            }
        }
        if ($ids['producto'] !== []) {
            foreach (Producto::visiblesEnVitrina()->whereIn('id', array_unique($ids['producto']))->get(['id', 'tienda_id', 'slug']) as $producto) {
                $this->urls['producto:'.$producto->id] = route('vitrina.producto', ['producto' => $producto->slug]);
            }
        }
        if ($ids['pagina'] !== []) {
            foreach (Pagina::publicadas()->whereIn('id', array_unique($ids['pagina']))->get(['id', 'tienda_id', 'slug']) as $pagina) {
                $this->urls['pagina:'.$pagina->id] = route('vitrina.pagina', ['pagina' => $pagina->slug]);
            }
        }
    }

    public function url(string $enlace): ?string
    {
        return match (true) {
            $enlace === '' => null,
            $enlace === 'catalogo' => route('vitrina.catalogo'),
            $enlace === 'ofertas' => route('vitrina.catalogo', ['ofertas' => 1]),
            $enlace === 'inicio' => route('vitrina.portada'),
            $enlace === 'whatsapp' => $this->whatsapp,
            str_starts_with($enlace, 'https://') => $enlace,
            default => $this->urls[$enlace] ?? null,
        };
    }

    /** Los externos abren en otra pestaña y sin pasar el origen. */
    public function esExterno(string $enlace): bool
    {
        return str_starts_with($enlace, 'https://') || $enlace === 'whatsapp';
    }
}
