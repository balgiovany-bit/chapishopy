<?php

namespace App\Servicios\Vitrina;

use App\Models\Cliente;
use App\Models\Favorito;
use App\Models\Producto;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

/**
 * «Mis favoritos» del comprador con cuenta, en la tienda activa. Solo se
 * guardan productos a la venta de esta tienda (el ámbito de tienda lo
 * asegura) y la lista muestra solo los que siguen a la venta.
 */
class ServicioFavoritos
{
    public const MAXIMO = 200;

    public const POR_PAGINA = 24;

    public function __construct(private readonly CatalogoVitrina $catalogo) {}

    /** Repetir no duplica: la llave única lo garantiza aunque lleguen dos a la vez. */
    public function agregar(Cliente $cliente, int $productoId): void
    {
        $producto = Producto::visiblesEnVitrina()->whereKey($productoId)->firstOrFail(['id', 'tienda_id']);

        $suyos = Favorito::where('cliente_id', $cliente->id);
        if ((clone $suyos)->where('producto_id', $producto->id)->exists()) {
            return;
        }
        if ($suyos->count() >= self::MAXIMO) {
            throw ValidationException::withMessages(['producto_id' => 'Su lista ya tiene '.self::MAXIMO.' favoritos. Quite alguno para guardar otro.']);
        }

        $favorito = new Favorito(['producto_id' => $producto->id]);
        $favorito->cliente_id = $cliente->id;

        try {
            $favorito->save();
        } catch (UniqueConstraintViolationException) {
            // El otro clic ya lo guardó.
        }
    }

    public function quitar(Favorito $favorito): void
    {
        $favorito->delete();
    }

    public function de(Cliente $cliente, Producto $producto): ?Favorito
    {
        return Favorito::where('cliente_id', $cliente->id)->where('producto_id', $producto->id)->first(['id', 'tienda_id', 'cliente_id', 'producto_id']);
    }

    /** @return LengthAwarePaginator<int, array{favorito: Favorito, producto: Producto}> del más reciente al más antiguo */
    public function listado(Cliente $cliente, int $pagina): LengthAwarePaginator
    {
        $favoritos = Favorito::where('cliente_id', $cliente->id)
            ->whereHas('producto', fn ($productos) => $productos->visiblesEnVitrina())
            ->latest('id')
            ->paginate(self::POR_PAGINA, ['id', 'tienda_id', 'cliente_id', 'producto_id', 'created_at'], 'pagina', max(1, $pagina));

        $tarjetas = $this->catalogo->tarjetasDe($favoritos->getCollection()->pluck('producto_id')->map(fn ($id) => (int) $id)->all())->keyBy('id');

        return $favoritos->through(fn (Favorito $favorito) => ['favorito' => $favorito, 'producto' => $tarjetas->get($favorito->producto_id)]);
    }
}
