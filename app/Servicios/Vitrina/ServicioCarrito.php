<?php

namespace App\Servicios\Vitrina;

use App\Enums\EstadoCarrito;
use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCarrito;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Carrito persistente de la vitrina.
 *
 * El visitante se identifica con un token aleatorio en una cookie propia de
 * cada tienda; en la base se guarda su SHA-256. El carrito guarda variantes y
 * cantidades, nunca precios (regla 12): el resumen se recalcula leyendo la
 * base en cada vista, y lo que mande el navegador no entra en ningún monto.
 *
 * Revisar el stock aquí es solo orientación para el comprador: no se descuenta
 * nada. El descuento atómico ocurre al crear el pedido (fase 4).
 */
class ServicioCarrito
{
    public const DIAS_COOKIE = 30;

    private const LARGO_TOKEN = 40;

    public function __construct(private readonly ContextoTienda $contexto) {}

    /** Una cookie por tienda: el carrito de una no pisa el de otra. */
    public function nombreCookie(): string
    {
        return 'carrito_'.$this->contexto->id();
    }

    /**
     * El carrito de quien inició sesión queda a su nombre (es lo que permite el
     * recordatorio de carrito abandonado). Nunca se le quita a otro cliente.
     */
    public function asociarCliente(?string $token, Cliente $cliente): void
    {
        $carrito = $this->buscar($token);

        if ($carrito !== null && $carrito->cliente_id === null) {
            $carrito->forceFill(['cliente_id' => $cliente->id])->save();
        }
    }

    public function buscar(?string $token): ?Carrito
    {
        if (! is_string($token) || strlen($token) !== self::LARGO_TOKEN || ! ctype_alnum($token)) {
            return null;
        }

        return Carrito::where('token', hash('sha256', $token))
            ->where('estado', EstadoCarrito::Activo)
            ->first();
    }

    /**
     * Suma la cantidad al renglón de esa variante, o lo crea. Devuelve el
     * token del carrito (nuevo si el visitante no tenía uno válido).
     *
     * @throws ReglaCarrito
     */
    public function agregar(?string $token, int $varianteId, int $cantidad): string
    {
        $variante = $this->varianteVendible($varianteId);

        return DB::transaction(function () use ($token, $variante, $cantidad) {
            [$carrito, $token] = $this->carritoBloqueado($token);

            $item = CarritoItem::where('carrito_id', $carrito->id)->where('variante_id', $variante->id)->first();
            $nuevaCantidad = ($item?->cantidad ?? 0) + $cantidad;
            $this->validarCantidad($variante, $nuevaCantidad, campo: 'cantidad');

            if ($item === null) {
                $item = new CarritoItem;
                $item->carrito()->associate($carrito);
                $item->variante()->associate($variante);
            }

            $item->cantidad = $nuevaCantidad;
            $item->save();
            $this->registrarActividad($carrito);

            return $token;
        });
    }

    /**
     * «Volver a comprar»: lo de un pedido anterior al carrito, con el precio y
     * las existencias de hoy. Cada renglón queda con al menos lo que se pidió
     * (sin pasar de lo que queda ni del tope por producto), así que pulsarlo
     * dos veces no duplica nada. Lo que ya no se vende en línea se omite.
     *
     * @return array{token: string, agregados: int, recortados: list<array{nombre: string, quedan: int}>, omitidos: list<string>}
     */
    public function volverAComprar(?string $token, Pedido $pedido): array
    {
        $renglones = $pedido->items()->orderBy('variante_id')
            ->get(['id', 'tienda_id', 'pedido_id', 'variante_id', 'nombre_producto', 'descripcion_variante', 'cantidad']);

        return DB::transaction(function () use ($token, $renglones) {
            [$carrito, $token] = $this->carritoBloqueado($token);
            $resultado = ['token' => $token, 'agregados' => 0, 'recortados' => [], 'omitidos' => []];

            foreach ($renglones as $renglon) {
                $nombre = $renglon->nombre_producto.(in_array($renglon->descripcion_variante, [null, '', 'Única'], true) ? '' : ' ('.$renglon->descripcion_variante.')');

                try {
                    $variante = $this->varianteVendible($renglon->variante_id);
                } catch (ReglaCarrito) {
                    $resultado['omitidos'][] = $nombre;

                    continue;
                }

                $tope = min($variante->stock, CarritoItem::CANTIDAD_MAXIMA);
                if ($tope <= 0) {
                    $resultado['omitidos'][] = $nombre;

                    continue;
                }
                if ($renglon->cantidad > $tope) {
                    $resultado['recortados'][] = ['nombre' => $nombre, 'quedan' => $tope];
                }

                $item = CarritoItem::where('carrito_id', $carrito->id)->where('variante_id', $variante->id)->first();
                if ($item === null) {
                    $item = new CarritoItem;
                    $item->carrito()->associate($carrito);
                    $item->variante()->associate($variante);
                }
                $item->cantidad = min(max($item->cantidad ?? 0, $renglon->cantidad), $tope);
                $item->save();
                $resultado['agregados']++;
            }

            $this->registrarActividad($carrito);

            return $resultado;
        });
    }

    /**
     * @throws ReglaCarrito
     * @throws ModelNotFoundException si el renglón no es del carrito del visitante
     */
    public function cambiarCantidad(?string $token, int $itemId, int $cantidad): void
    {
        DB::transaction(function () use ($token, $itemId, $cantidad) {
            $carrito = $this->carritoExistenteBloqueado($token);
            $item = $carrito->items()->whereKey($itemId)->firstOrFail();

            $variante = $this->varianteVendible($item->variante_id, campo: 'cantidad');
            $this->validarCantidad($variante, $cantidad, campo: 'cantidad');

            $item->cantidad = $cantidad;
            $item->save();
            $this->registrarActividad($carrito);
        });
    }

    /**
     * Quitar un renglón lo elimina: es una cantidad en un carrito, no un
     * registro de negocio (el carrito sí se conserva con su estado).
     *
     * @throws ModelNotFoundException si el renglón no es del carrito del visitante
     */
    public function quitar(?string $token, int $itemId): void
    {
        DB::transaction(function () use ($token, $itemId) {
            $carrito = $this->carritoExistenteBloqueado($token);
            $carrito->items()->whereKey($itemId)->firstOrFail()->delete();
            $this->registrarActividad($carrito);
        });
    }

    public function unidades(?string $token): int
    {
        $carrito = $this->buscar($token);

        return $carrito === null ? 0 : (int) $carrito->items()->sum('cantidad');
    }

    /** Montos vigentes, calculados con bcmath sobre DECIMAL(12,2). */
    public function resumen(?Carrito $carrito): ResumenCarrito
    {
        if ($carrito === null) {
            return ResumenCarrito::vacio();
        }

        $items = $carrito->items()->with([
            'variante.valores',
            'variante.producto' => fn ($producto) => $producto->withTrashed()->with([
                'imagenes' => fn ($imagenes) => $imagenes->limit(1),
                'categoria:id,tienda_id,parent_id,solo_vitrina',
                'categoria.padre:id,tienda_id,solo_vitrina',
            ]),
        ])->get();

        $visibles = Producto::visiblesEnVitrina()
            ->whereIn('id', $items->pluck('variante.producto_id')->filter()->unique())
            ->pluck('id')
            ->flip();

        $subtotal = '0.00';
        $unidades = 0;
        $lineas = [];

        foreach ($items as $item) {
            $variante = $item->variante;
            $producto = $variante?->producto;
            $aviso = match (true) {
                $variante === null || $producto === null || $variante->trashed() || ! $variante->activa || ! $visibles->has($producto->id) => 'Ya no está disponible. Quítelo para continuar.',
                $producto->seVendeSoloEnTienda() => 'Ahora solo está en vitrina: se compra en la tienda. Quítelo para continuar.',
                $variante->stock <= 0 => 'Se agotó. Quítelo o vuelva más tarde.',
                $variante->stock < $item->cantidad => 'Solo quedan '.$variante->stock.'. Ajuste la cantidad.',
                default => null,
            };

            $precio = $variante?->precio ?? '0.00';
            $importe = bcmul($precio, (string) $item->cantidad, 2);

            if ($aviso === null) {
                $subtotal = bcadd($subtotal, $importe, 2);
                $unidades += $item->cantidad;
            }

            $lineas[] = new LineaCarrito(
                item: $item,
                nombre: $producto?->nombre ?? 'Producto retirado',
                slug: $producto !== null && $visibles->has($producto->id) ? $producto->slug : null,
                descripcionVariante: $variante?->descripcion() ?? '',
                conOpciones: ($variante?->huella ?? '') !== '',
                imagen: $producto?->imagenes->first()?->public_id,
                precioUnitario: $precio,
                subtotal: $importe,
                disponible: $aviso === null,
                aviso: $aviso,
                maximo: max(1, min(CarritoItem::CANTIDAD_MAXIMA, (int) ($variante?->stock ?? 1))),
            );
        }

        return new ResumenCarrito($lineas, $subtotal, $unidades);
    }

    /**
     * La variante debe ser de esta tienda (el ámbito lo garantiza), estar
     * activa y pertenecer a un producto visible en la vitrina.
     *
     * @throws ReglaCarrito
     */
    private function varianteVendible(int $varianteId, string $campo = 'variante_id'): Variante
    {
        $variante = Variante::whereKey($varianteId)
            ->where('activa', true)
            ->whereHas('producto', fn ($producto) => $producto->visiblesEnVitrina())
            ->with(['producto:id,tienda_id,categoria_id,solo_vitrina', 'producto.categoria:id,tienda_id,parent_id,solo_vitrina', 'producto.categoria.padre:id,tienda_id,solo_vitrina'])
            ->first(['id', 'tienda_id', 'producto_id', 'stock', 'activa']);

        if ($variante === null) {
            throw new ReglaCarrito('Esa opción ya no está disponible.', $campo);
        }

        // Lo que solo está en vitrina (armas, municiones…) se compra en la tienda, nunca en línea.
        if ($variante->producto->seVendeSoloEnTienda()) {
            throw new ReglaCarrito('Este producto no se vende en línea: consulte en la tienda dónde conseguirlo.', $campo);
        }

        return $variante;
    }

    /** @throws ReglaCarrito */
    private function validarCantidad(Variante $variante, int $cantidad, string $campo): void
    {
        if ($variante->stock <= 0) {
            throw new ReglaCarrito('Esta opción está agotada.', $campo);
        }

        if ($cantidad > CarritoItem::CANTIDAD_MAXIMA) {
            throw new ReglaCarrito('Puede llevar hasta '.CarritoItem::CANTIDAD_MAXIMA.' unidades por producto.', $campo);
        }

        if ($cantidad > $variante->stock) {
            throw new ReglaCarrito('Solo quedan '.$variante->stock.' disponibles.', $campo);
        }
    }

    /**
     * El carrito del visitante, bloqueado para esta transacción, o uno nuevo.
     *
     * @return array{0: Carrito, 1: string}
     */
    private function carritoBloqueado(?string $token): array
    {
        $existente = $this->buscar($token);

        if ($existente !== null) {
            return [Carrito::whereKey($existente->id)->lockForUpdate()->firstOrFail(), $token];
        }

        $token = Str::random(self::LARGO_TOKEN);
        $carrito = Carrito::create(['token' => hash('sha256', $token), 'ultima_actividad_at' => now()]);

        return [$carrito, $token];
    }

    private function carritoExistenteBloqueado(?string $token): Carrito
    {
        $carrito = $this->buscar($token) ?? throw (new ModelNotFoundException)->setModel(CarritoItem::class);

        return Carrito::whereKey($carrito->id)->lockForUpdate()->firstOrFail();
    }

    private function registrarActividad(Carrito $carrito): void
    {
        $carrito->forceFill(['ultima_actividad_at' => now()])->save();
    }
}
