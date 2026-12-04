<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoCarrito;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Enums\MetodoEntrega;
use App\Enums\MetodoPago;
use App\Enums\TipoCorreo;
use App\Enums\TipoMovimientoInventario;
use App\Models\Carrito;
use App\Models\Cliente;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Correos\ServicioCorreos;
use App\Servicios\Dinero;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use App\Servicios\Pagos\ServicioPagos;
use App\Servicios\ServicioContadores;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Crea el pedido a partir del carrito. Es la operación que la prueba de carga
 * ataca, así que todo ocurre en una sola transacción y con un orden de
 * bloqueo fijo: carrito, variantes (ordenadas por id), cupón y contador. Dos
 * compras simultáneas nunca se bloquean en orden inverso.
 *
 * - Los montos se recalculan aquí desde la base; nada del navegador entra.
 * - Los precios, nombres y SKU se congelan en los renglones.
 * - El stock se descuenta con la sentencia condicional de ServicioInventario.
 * - La llave de idempotencia es única por tienda y queda ligada al carrito:
 *   repetir el envío devuelve el mismo pedido; la llave de otro carrito no
 *   revela nada.
 */
class ServicioPedidos
{
    public function __construct(
        private readonly ServicioEnvios $envios,
        private readonly ServicioCupones $cupones,
        private readonly ServicioContadores $contadores,
        private readonly ServicioInventario $inventario,
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioPagos $pagos,
        private readonly ServicioNotificaciones $notificaciones,
    ) {}

    /**
     * Comprar exige cuenta (decisión del usuario, 02/12/2026): el pedido es
     * del comprador con sesión, nunca de un correo escrito en el formulario.
     *
     * @param  array{llave_idempotencia: string, nombre: string, telefono?: ?string, metodo_entrega: string, departamento_id?: ?int, municipio_id?: ?int, punto_retiro_id?: ?int, direccion?: ?string, referencia?: ?string, nit: string, nombre_facturacion: string, metodo_pago: string, cupon?: ?string, notas?: ?string}  $datos
     *
     * @throws ReglaCheckout
     */
    public function crearDesdeCarrito(?string $token, array $datos, Cliente $cliente): Pedido
    {
        // Segunda barrera además del guard: un comprador de otra tienda nunca compra aquí.
        if ($cliente->tienda_id !== (int) app(ContextoTienda::class)->id()) {
            throw new ReglaCheckout('Ingrese a su cuenta de esta tienda para comprar.');
        }

        // Hasta tres intentos: si MySQL elige esta transacción como víctima de un interbloqueo,
        // se repite entera (todo lo que hace es idempotente por la llave y los bloqueos).
        return DB::transaction(function () use ($token, $datos, $cliente) {
            $carrito = $this->carritoBloqueado($token);
            $llave = $datos['llave_idempotencia'];

            // Idempotencia: el mismo envío devuelve el mismo pedido.
            $existente = Pedido::where('llave_idempotencia', $llave)->first();
            if ($existente !== null) {
                if ($carrito->pedido_id === $existente->id) {
                    return $existente;
                }

                throw new ReglaCheckout('Este formulario ya se usó. Recargue la página para comprar de nuevo.', 'llave_idempotencia');
            }

            if ($carrito->estado !== EstadoCarrito::Activo) {
                throw new ReglaCheckout('Este carrito ya se convirtió en un pedido.');
            }

            $renglones = $this->renglonesVendibles($carrito);
            $subtotal = Dinero::sumar(...$renglones->map(fn (array $renglon) => $renglon['subtotal'])->all());
            $this->actualizarPerfil($cliente, $datos);

            $aplicado = filled($datos['cupon'] ?? null) ? $this->cupones->aplicar($datos['cupon'], $subtotal, $cliente->id) : null;
            $descuento = $aplicado['descuento'] ?? '0.00';
            $neto = Dinero::restar($subtotal, $descuento);

            $metodo = MetodoEntrega::from($datos['metodo_entrega']);
            $envio = $this->envios->cotizar($metodo, $datos['departamento_id'] ?? null, $datos['municipio_id'] ?? null, $datos['punto_retiro_id'] ?? null, $neto);
            $costoEnvio = ($aplicado['envio_gratis'] ?? false) ? '0.00' : $envio['costo'];

            $pedido = $this->guardarPedido($cliente, $datos, $metodo, $envio, [
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'costo_envio' => $costoEnvio,
                'total' => Dinero::sumar($neto, $costoEnvio),
                'comision_plataforma' => Dinero::porcentaje($neto, $this->comisionDelPlan()),
                'cupon_id' => $aplicado['cupon']->id ?? null,
            ]);

            foreach ($renglones as $renglon) {
                $this->guardarRenglon($pedido, $renglon);
            }

            if ($aplicado !== null) {
                $this->cupones->registrarUso($aplicado['cupon'], $pedido);
            }

            // El pago nace con el pedido, por su total; si el método no está disponible, todo se revierte.
            $this->pagos->crearParaPedido($pedido, MetodoPago::from($datos['metodo_pago']));

            $estado = new PedidoEstado(['estado_anterior' => null, 'estado_nuevo' => EstadoPedido::Pendiente, 'nota' => 'Pedido recibido.']);
            $estado->pedido()->associate($pedido);
            $estado->save();

            $carrito->forceFill(['estado' => EstadoCarrito::Convertido, 'pedido_id' => $pedido->id, 'ultima_actividad_at' => now()])->save();

            $this->auditoria->registrar(EventoAuditoria::PedidoCreado, $pedido, ['numero' => $pedido->numero, 'total' => $pedido->total]);

            // Correos al comprador y a la tienda, por la cola y solo si el pedido se confirma.
            ServicioCorreos::encolar(TipoCorreo::PedidoRecibido, $pedido->tienda_id, $pedido->id);
            ServicioCorreos::encolar(TipoCorreo::AvisoNuevoPedido, $pedido->tienda_id, $pedido->id);
            $this->notificaciones->pedidoNuevo($pedido);

            return $pedido;
        }, 3);
    }

    /**
     * Totales para mostrar mientras el comprador llena el formulario, con las
     * mismas reglas que el pedido real. No guarda ni bloquea nada; el monto
     * que cuenta se vuelve a calcular dentro de crearDesdeCarrito().
     *
     * @return array{subtotal: string, descuento: string, envio: ?string, total: ?string, dias: ?int, errores: array<string, string>}
     */
    public function cotizar(string $subtotal, ?string $metodo, ?int $departamentoId, ?int $municipioId, ?int $puntoRetiroId, ?string $cupon): array
    {
        $errores = [];
        $descuento = '0.00';
        $envioGratis = false;

        if (filled($cupon)) {
            try {
                $aplicado = $this->cupones->aplicar($cupon, $subtotal, null);
                $descuento = $aplicado['descuento'];
                $envioGratis = $aplicado['envio_gratis'];
            } catch (ReglaCheckout $e) {
                $errores[$e->campo] = $e->getMessage();
            }
        }

        $neto = Dinero::restar($subtotal, $descuento);
        $envio = null;
        $dias = null;
        $metodoEntrega = MetodoEntrega::tryFrom((string) $metodo);

        if ($metodoEntrega !== null && ($metodoEntrega === MetodoEntrega::Retiro ? $puntoRetiroId !== null : $municipioId !== null)) {
            try {
                $cotizacion = $this->envios->cotizar($metodoEntrega, $departamentoId, $municipioId, $puntoRetiroId, $neto);
                $envio = $envioGratis ? '0.00' : $cotizacion['costo'];
                $dias = $cotizacion['dias'];
            } catch (ReglaCheckout $e) {
                $errores[$e->campo] = $e->getMessage();
            }
        }

        return [
            'subtotal' => $subtotal,
            'descuento' => $descuento,
            'envio' => $envio,
            'total' => $envio === null ? null : Dinero::sumar($neto, $envio),
            'dias' => $dias,
            'errores' => $errores,
        ];
    }

    private function carritoBloqueado(?string $token): Carrito
    {
        $carrito = is_string($token) && $token !== ''
            ? Carrito::where('token', hash('sha256', $token))->lockForUpdate()->first()
            : null;

        return $carrito ?? throw new ReglaCheckout('Su carrito está vacío.');
    }

    /**
     * Renglones con el precio vigente, leídos con las variantes bloqueadas en
     * orden de id. Si algo ya no se vende o no alcanza, la compra no sigue.
     *
     * @return Collection<int, array{variante: Variante, cantidad: int, nombre: string, descripcion: string, sku: string, precio: string, subtotal: string}>
     */
    private function renglonesVendibles(Carrito $carrito): Collection
    {
        $items = $carrito->items()->get(['id', 'tienda_id', 'carrito_id', 'variante_id', 'cantidad']);

        if ($items->isEmpty()) {
            throw new ReglaCheckout('Su carrito está vacío.');
        }

        $variantes = Variante::withTrashed()
            ->whereIn('id', $items->pluck('variante_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $variantes->load([
            'valores',
            'producto' => fn ($producto) => $producto->withTrashed(),
            // Para revisar también la categoría: armas y municiones nunca se cobran en línea.
            'producto.categoria:id,tienda_id,parent_id,solo_vitrina',
            'producto.categoria.padre:id,tienda_id,solo_vitrina',
        ]);

        $visibles = Producto::visiblesEnVitrina()->whereIn('id', $variantes->pluck('producto_id')->unique())->pluck('id')->flip();

        return $items->map(function ($item) use ($variantes, $visibles) {
            $variante = $variantes->get($item->variante_id);
            $nombre = $variante?->producto?->nombre ?? 'Un producto';

            if ($variante === null || $variante->trashed() || ! $variante->activa || ! $visibles->has($variante->producto_id)) {
                throw new ReglaCheckout("«{$nombre}» ya no está disponible. Quítelo del carrito para continuar.");
            }

            if ($variante->producto->seVendeSoloEnTienda()) {
                throw new ReglaCheckout("«{$nombre}» no se vende en línea: se compra en la tienda. Quítelo del carrito para continuar.");
            }

            if ($variante->stock < $item->cantidad) {
                throw new ReglaCheckout($variante->stock === 0
                    ? "«{$nombre}» se agotó mientras completaba su compra."
                    : "De «{$nombre}» solo quedan {$variante->stock}. Ajuste la cantidad en su carrito.");
            }

            return [
                'variante' => $variante,
                'cantidad' => $item->cantidad,
                'nombre' => $nombre,
                'descripcion' => $variante->huella === '' ? null : $variante->descripcion(),
                'sku' => $variante->sku,
                'precio' => $variante->precio,
                'costo' => $variante->costo,
                'subtotal' => Dinero::multiplicar($variante->precio, $item->cantidad),
            ];
        })->values();
    }

    /**
     * Lo que el comprador escribió en «Sus datos» queda en su perfil: la
     * tienda lo contacta por ese teléfono, y la próxima compra viene llena.
     * Un NIT solo se guarda si no es consumidor final. El correo no cambia.
     */
    private function actualizarPerfil(Cliente $cliente, array $datos): void
    {
        $cliente->fill(array_filter([
            'nombre' => $datos['nombre'],
            'telefono' => $datos['telefono'] ?? null,
            'nit' => $datos['nit'] === 'CF' ? null : $datos['nit'],
        ], fn ($valor) => $valor !== null));

        if ($cliente->isDirty()) {
            $cliente->save();
        }
    }

    /**
     * @param  array{costo: string, dias: ?int, punto: ?PuntoRetiro, tarifa: ?TarifaEnvio}  $envio
     * @param  array<string, mixed>  $montos
     */
    private function guardarPedido(Cliente $cliente, array $datos, MetodoEntrega $metodo, array $envio, array $montos): Pedido
    {
        $esEnvio = $metodo === MetodoEntrega::Envio;

        $pedido = new Pedido([
            'metodo_entrega' => $metodo,
            'direccion_entrega' => $esEnvio ? $datos['direccion'] : null,
            'referencia_entrega' => $esEnvio ? ($datos['referencia'] ?? null) : null,
            // El punto del mapa se congela con el pedido; al retirar en tienda no aplica.
            'latitud_entrega' => $esEnvio ? ($datos['latitud'] ?? null) : null,
            'longitud_entrega' => $esEnvio ? ($datos['longitud'] ?? null) : null,
            'nombre_facturacion' => $datos['nombre_facturacion'],
            'nit_facturacion' => $datos['nit'],
            'notas' => $datos['notas'] ?? null,
        ]);
        $pedido->forceFill($montos + [
            'numero' => $this->contadores->siguiente(ServicioContadores::PEDIDOS),
            'llave_idempotencia' => $datos['llave_idempotencia'],
            'estado' => EstadoPedido::Pendiente,
            'departamento_id' => $esEnvio ? $datos['departamento_id'] : null,
            'municipio_id' => $esEnvio ? $datos['municipio_id'] : null,
            'punto_retiro_id' => $envio['punto']?->id,
        ]);
        $pedido->cliente()->associate($cliente);

        try {
            $pedido->save();
        } catch (UniqueConstraintViolationException) {
            // Otra compra tomó la misma llave a la vez: la transacción se revierte entera.
            throw new ReglaCheckout('Este formulario ya se usó. Recargue la página para comprar de nuevo.', 'llave_idempotencia');
        }

        return $pedido;
    }

    /** @param  array{variante: Variante, cantidad: int, nombre: string, descripcion: ?string, sku: string, precio: string, costo: ?string, subtotal: string}  $renglon */
    private function guardarRenglon(Pedido $pedido, array $renglon): void
    {
        $item = new PedidoItem([
            'nombre_producto' => $renglon['nombre'],
            'descripcion_variante' => $renglon['descripcion'],
            'sku' => $renglon['sku'],
            'cantidad' => $renglon['cantidad'],
            'precio_unitario' => $renglon['precio'],
            // El costo se congela como el precio (nulo si la tienda no lo registró).
            'costo_unitario' => $renglon['costo'],
            'subtotal' => $renglon['subtotal'],
        ]);
        $item->pedido()->associate($pedido);
        $item->variante()->associate($renglon['variante']);
        $item->save();

        // La comprobación y el descuento son una sola sentencia; si no alcanza, todo se revierte.
        if (! $this->inventario->descontar($renglon['variante'], $renglon['cantidad'], TipoMovimientoInventario::Venta, $pedido)) {
            throw new ReglaCheckout("«{$renglon['nombre']}» se agotó mientras completaba su compra.");
        }
    }

    /** La comisión es informativa: el dinero no pasa por la plataforma. */
    private function comisionDelPlan(): string
    {
        $tienda = Tienda::with('suscripcionVigente.plan')->find(app(ContextoTienda::class)->id());

        return $tienda?->suscripcionVigente?->plan?->comision_porcentaje ?? '0.00';
    }
}
