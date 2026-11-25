<?php

namespace Tests\Concerns;

use App\Enums\EstadoTienda;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;

/**
 * Catálogos de prueba creados con los mismos servicios del panel, para que la
 * vitrina se pruebe contra datos reales (huellas, variantes, libro de inventario).
 * Requiere CreaEscenarios.
 */
trait CreaCatalogo
{
    /** Tienda pública (estado activa) con su dueño. */
    protected function crearTiendaPublica(array $atributos = []): Tienda
    {
        $tienda = $this->crearTienda($atributos + ['estado' => EstadoTienda::Activa]);
        $this->crearDueno($tienda);

        return $tienda->refresh();
    }

    protected function duenoDe(Tienda $tienda): User
    {
        return User::where('tienda_id', $tienda->id)->orderBy('id')->firstOrFail();
    }

    protected function crearCategoria(Tienda $tienda, string $nombre, array $datos = []): Categoria
    {
        return $this->enTienda($tienda, fn () => app(ServicioCategorias::class)->crear(['nombre' => $nombre] + $datos));
    }

    /** Producto sin opciones, con su variante única, publicado salvo que se indique. */
    protected function crearProductoSimple(
        Tienda $tienda,
        string $nombre,
        string $precio = '100.00',
        int $stock = 5,
        ?Categoria $categoria = null,
        bool $publicar = true,
        array $datos = [],
    ): Producto {
        return $this->enTienda($tienda, function () use ($tienda, $nombre, $precio, $stock, $categoria, $publicar, $datos) {
            $servicio = app(ServicioProductos::class);
            $producto = $servicio->crear($datos + [
                'nombre' => $nombre,
                'categoria_id' => $categoria?->id,
                'tiene_opciones' => false,
                'sku' => null,
                'precio' => $precio,
                'stock' => $stock,
            ], $this->duenoDe($tienda));

            if ($publicar) {
                $servicio->publicar($producto);
            }

            return $producto->refresh();
        });
    }

    /**
     * Producto con dos opciones (Talla S/M × Color Rojo/Azul), cuatro variantes
     * con stock y publicado.
     */
    protected function crearProductoCombinado(Tienda $tienda, string $nombre = 'Camisa típica', string $precio = '185.00', int $stock = 3): Producto
    {
        return $this->enTienda($tienda, function () use ($tienda, $nombre, $precio, $stock) {
            $dueno = $this->duenoDe($tienda);
            $productos = app(ServicioProductos::class);
            $variantes = app(ServicioVariantes::class);

            $producto = $productos->crear([
                'nombre' => $nombre,
                'tiene_opciones' => true,
                'opciones' => [
                    ['nombre' => 'Talla', 'valores' => 'S, M'],
                    ['nombre' => 'Color', 'valores' => 'Rojo, Azul'],
                ],
            ], $dueno);

            $huellas = array_column($variantes->combinacionesFaltantes($producto), 'huella');
            $variantes->generar($producto, $huellas, $precio, $stock, $dueno);
            $productos->publicar($producto);

            return $producto->refresh();
        });
    }
}
