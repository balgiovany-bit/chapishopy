<?php

namespace App\Servicios\Vitrina;

use App\Enums\EstadoPedido;
use App\Enums\EstadoResena;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Resena;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaResena;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;

/**
 * Reseñas de la tienda activa. Solo reseña quien recibió el producto (el
 * enlace firmado de su pedido entregado lo identifica), una vez por producto.
 * Entra pendiente; la tienda la aprueba, la rechaza o la responde, pero nunca
 * edita el texto del cliente. Lo publicado se guarda en la caché de la vitrina.
 */
class ServicioResenas
{
    public function __construct(
        private readonly CacheVitrina $cache,
        private readonly ContextoTienda $contexto,
    ) {}

    /** @throws ReglaResena */
    public function crearDesdePedido(Pedido $pedido, int $productoId, int $calificacion, string $comentario): Resena
    {
        if ($pedido->estado !== EstadoPedido::Entregado) {
            throw new ReglaResena('Podrá calificar sus productos cuando su pedido esté entregado.');
        }

        if (! in_array($productoId, $this->productosDelPedido($pedido), true)) {
            throw new ReglaResena('Ese producto no está en su pedido.');
        }

        $resena = new Resena(['calificacion' => $calificacion, 'comentario' => $comentario]);
        $resena->forceFill([
            'producto_id' => $productoId,
            'cliente_id' => $pedido->cliente_id,
            'pedido_id' => $pedido->id,
            'estado' => EstadoResena::Pendiente,
        ]);

        try {
            $resena->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaResena('Ya calificó este producto. Gracias por su opinión.');
        }

        return $resena;
    }

    /** Productos del pedido que el cliente aún no calificó. @return Collection<int, Producto> */
    public function porCalificar(Pedido $pedido): Collection
    {
        if ($pedido->estado !== EstadoPedido::Entregado) {
            return new Collection;
        }

        $calificados = Resena::where('cliente_id', $pedido->cliente_id)->pluck('producto_id')->all();

        return Producto::whereIn('id', array_diff($this->productosDelPedido($pedido), $calificados))->orderBy('nombre')->get(['id', 'tienda_id', 'nombre']);
    }

    public function moderar(Resena $resena, EstadoResena $estado): void
    {
        $resena->forceFill(['estado' => $estado])->save();
        $this->cache->invalidar((int) $this->contexto->id());
    }

    public function responder(Resena $resena, string $respuesta): void
    {
        $resena->forceFill(['respuesta_comercio' => $respuesta])->save();
        $this->cache->invalidar((int) $this->contexto->id());
    }

    /**
     * Lo publicado de un producto, para su ficha.
     *
     * Se guarda en caché como arreglos (no modelos) y con solo el nombre de pila del cliente.
     *
     * @return array{resenas: list<array{calificacion: int, comentario: string, respuesta: ?string, autor: string, fecha: string}>, promedio: ?string, total: int}
     */
    public function publicadas(Producto $producto): array
    {
        return $this->cache->recordar((int) $this->contexto->id(), 'resenas:'.$producto->id, function () use ($producto) {
            $resenas = Resena::where('producto_id', $producto->id)->where('estado', EstadoResena::Aprobada)
                ->with('cliente:id,tienda_id,nombre')->latest('id')
                ->get(['id', 'tienda_id', 'producto_id', 'cliente_id', 'calificacion', 'comentario', 'respuesta_comercio', 'created_at']);
            $total = $resenas->count();

            return [
                'resenas' => $resenas->take(50)->map(fn (Resena $resena) => [
                    'calificacion' => $resena->calificacion,
                    'comentario' => $resena->comentario,
                    'respuesta' => $resena->respuesta_comercio,
                    'autor' => strtok((string) $resena->cliente?->nombre, ' ') ?: 'Cliente',
                    'fecha' => $resena->created_at->toIso8601String(),
                ])->values()->all(),
                'total' => $total,
                // Promedio con un decimal, sin flotantes: suma ÷ cantidad con bcmath.
                'promedio' => $total === 0 ? null : bcdiv((string) $resenas->sum('calificacion'), (string) $total, 1),
            ];
        });
    }

    /** @return list<int> */
    private function productosDelPedido(Pedido $pedido): array
    {
        return PedidoItem::where('pedido_id', $pedido->id)->with('variante:id,tienda_id,producto_id')->get()
            ->map(fn (PedidoItem $item) => $item->variante?->producto_id)->filter()->unique()->values()->all();
    }
}
