<?php

namespace App\Servicios\Vitrina\Bloques;

use App\Models\Tienda;
use App\Servicios\Vitrina\CatalogoVitrina;
use App\Servicios\Vitrina\EnlaceWhatsApp;
use Carbon\CarbonImmutable;

/**
 * Prepara lo que cada sección necesita para pintarse (productos, categorías,
 * enlaces), para que las vistas solo transformen datos ya cargados. Una
 * sección que no tiene qué mostrar (una categoría sin productos, un llamado a
 * WhatsApp sin número) se omite en lugar de quedar vacía.
 */
final class PreparadorPagina
{
    public function __construct(private readonly CatalogoVitrina $catalogo) {}

    /**
     * @return array{secciones: list<array{bloque: Bloque, datos: array<string, mixed>}>, enlaces: ResolutorEnlaces}
     */
    public function preparar(PaginaInicio $pagina, Tienda $tienda): array
    {
        $enlaces = new ResolutorEnlaces($this->enlacesDe($pagina), $tienda);
        $secciones = [];

        foreach ($pagina->visibles() as $bloque) {
            $datos = $this->datos($bloque, $tienda, $enlaces);
            if ($datos !== null) {
                $secciones[] = ['bloque' => $bloque, 'datos' => $datos];
            }
        }

        return ['secciones' => $secciones, 'enlaces' => $enlaces];
    }

    /** @return array<string, mixed>|null null: la sección no se muestra */
    private function datos(Bloque $bloque, Tienda $tienda, ResolutorEnlaces $enlaces): ?array
    {
        switch ($bloque->tipo) {
            case 'productos':
                $origen = (string) $bloque->a('origen');
                $productos = $this->catalogo->paraSeccion($origen, $bloque->a('categoria'), $bloque->a('productos') ?? [], (int) $bloque->a('cantidad'));
                if ($productos->isEmpty()) {
                    return null;
                }
                $verTodo = match ($origen) {
                    'ofertas' => $enlaces->url('ofertas'),
                    'categoria' => $enlaces->url('categoria:'.$bloque->a('categoria')),
                    'elegidos' => null,
                    default => $enlaces->url('catalogo'),
                };

                return ['productos' => $productos, 'ver_todo' => $verTodo];

            case 'categorias':
                $categorias = $this->catalogo->categorias()->take((int) $bloque->a('cantidad'));

                return $categorias->isEmpty() ? null : [
                    'categorias' => $categorias,
                    'fotos' => $bloque->a('estilo') === 'botones' ? [] : $this->catalogo->fotosDeCategorias(),
                ];

            case 'contacto':
                $whatsapp = EnlaceWhatsApp::para($tienda, $bloque->texto('mensaje') ?: 'Hola, tengo una consulta.');

                return $whatsapp === null ? null : ['whatsapp' => $whatsapp];

            case 'promocion':
                $fin = $bloque->a('fecha_fin') === null
                    ? null
                    : CarbonImmutable::createFromFormat('Y-m-d\TH:i', $bloque->a('fecha_fin'), 'America/Guatemala');

                return ['fin' => $fin !== null && $fin->isFuture() ? $fin->utc()->toIso8601String() : null];

            case 'texto':
                return $bloque->texto('titulo') === '' && $bloque->texto('texto') === '' ? null : [];

            default:
                return [];
        }
    }

    /** @return list<string> */
    private function enlacesDe(PaginaInicio $pagina): array
    {
        $enlaces = [];

        foreach ($pagina->visibles() as $bloque) {
            foreach (EsquemaBloques::tipo($bloque->tipo)['campos'] as $nombre => $campo) {
                if ($campo['tipo'] === 'enlace') {
                    $enlaces[] = $bloque->texto($nombre);
                }
                if ($campo['tipo'] === 'lista') {
                    foreach ($bloque->lista($nombre) as $elemento) {
                        foreach ($campo['campos'] as $sub => $definicion) {
                            if ($definicion['tipo'] === 'enlace' && is_string($elemento[$sub] ?? null)) {
                                $enlaces[] = $elemento[$sub];
                            }
                        }
                    }
                }
            }
            if ($bloque->tipo === 'productos' && $bloque->a('origen') === 'categoria' && $bloque->a('categoria') !== null) {
                $enlaces[] = 'categoria:'.$bloque->a('categoria');
            }
        }

        return array_values(array_unique(array_filter($enlaces)));
    }
}
