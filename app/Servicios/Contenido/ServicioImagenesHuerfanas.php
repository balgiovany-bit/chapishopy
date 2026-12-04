<?php

namespace App\Servicios\Contenido;

use App\Models\Pagina;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenListable;
use Carbon\CarbonImmutable;

/**
 * Imágenes que se subieron al editor y nunca se guardaron: un logo que se
 * probó y no se eligió, el resultado de «Quitar el fondo», la imagen de una
 * sección que se descartó. Solo se buscan en las carpetas del editor; una
 * imagen es huérfana si ningún dato de su tienda la menciona (apariencia,
 * configuraciones, páginas, también las borradas, que se pueden restaurar).
 * Lo reciente se deja: puede ser de un editor abierto en este momento.
 */
class ServicioImagenesHuerfanas
{
    public const CARPETAS = ['apariencia', 'bloques'];

    public function __construct(private readonly ContextoTienda $contexto) {}

    /** @return list<string> public_id de las huérfanas más antiguas que $limite */
    public function buscar(AlmacenListable $almacen, Tienda $tienda, CarbonImmutable $limite): array
    {
        return $this->contexto->ejecutarEn($tienda, function () use ($almacen, $tienda, $limite) {
            $mencionado = $this->textoDeLaTienda();
            $huerfanas = [];

            foreach (self::CARPETAS as $carpeta) {
                foreach ($almacen->listar("tiendas/{$tienda->id}/{$carpeta}") as $imagen) {
                    if ($imagen['creada']->lessThanOrEqualTo($limite) && ! str_contains($mencionado, $imagen['public_id'])) {
                        $huerfanas[] = $imagen['public_id'];
                    }
                }
            }

            return $huerfanas;
        });
    }

    /** Todo lo que la tienda guarda y puede mencionar una imagen, en un solo texto. */
    private function textoDeLaTienda(): string
    {
        $partes = [];
        foreach (TiendaApariencia::query()->get() as $apariencia) {
            $partes[] = json_encode($apariencia->getAttributes());
        }
        foreach (TiendaConfiguracion::query()->get(['id', 'tienda_id', 'valor']) as $configuracion) {
            $partes[] = (string) $configuracion->valor;
        }
        foreach (Pagina::withTrashed()->get(['id', 'tienda_id', 'contenido']) as $pagina) {
            $partes[] = (string) $pagina->contenido;
        }

        // json_encode escapa las diagonales de las cadenas: se quitan para comparar.
        return str_replace('\/', '/', implode("\n", $partes));
    }
}
