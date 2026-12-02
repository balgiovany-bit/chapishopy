<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoApartado;
use App\Enums\EventoAuditoria;
use App\Enums\TipoMovimientoInventario;
use App\Models\Apartado;
use App\Models\Cliente;
use App\Models\PuntoRetiro;
use App\Models\TiendaConfiguracion;
use App\Models\User;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Excepciones\ReglaApartado;
use App\Servicios\ServicioContadores;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Apartados: productos que no se compran en línea (armas, municiones o lo que
 * el dueño marque). El comprador con cuenta aparta unidades en una sucursal y
 * el stock queda reservado hasta que la tienda lo entrega, el comprador lo
 * cancela o vence. Se paga en la tienda: aquí no se mueve dinero.
 *
 * - Reservar es descontar con la sentencia atómica del inventario.
 * - El apartado lleva llave de idempotencia: el doble envío no aparta dos veces.
 * - Cerrar (entregar, cancelar, vencer) es una actualización condicional sobre
 *   el estado activo: solo un proceso gana, y el stock vuelve una sola vez.
 */
class ServicioApartados
{
    public const CLAVE_DIAS = 'apartado_dias';

    public const DIAS_POR_DEFECTO = 3;

    public const DIAS_MAXIMOS = 15;

    /** Apartados activos por comprador: nadie reserva todo el inventario de una tienda. */
    public const MAXIMO_ACTIVOS = 5;

    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioInventario $inventario,
        private readonly ServicioContadores $contadores,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    public function diasVigencia(): int
    {
        $valor = (int) TiendaConfiguracion::where('clave', self::CLAVE_DIAS)->value('valor');

        return $valor >= 1 && $valor <= self::DIAS_MAXIMOS ? $valor : self::DIAS_POR_DEFECTO;
    }

    public function guardarDias(int $dias): void
    {
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE_DIAS], ['valor' => (string) max(1, min(self::DIAS_MAXIMOS, $dias))]);
    }

    /** @throws ReglaApartado */
    public function apartar(Cliente $cliente, int $varianteId, int $cantidad, int $puntoId, string $llave): Apartado
    {
        if ($cliente->tienda_id !== (int) $this->contexto->id()) {
            throw new ReglaApartado('Ingrese a su cuenta de esta tienda para apartar.');
        }

        try {
            return DB::transaction(function () use ($cliente, $varianteId, $cantidad, $puntoId, $llave) {
                $existente = Apartado::where('llave_idempotencia', $llave)->first();
                if ($existente !== null) {
                    if ($existente->cliente_id === $cliente->id) {
                        return $existente;
                    }

                    throw new ReglaApartado('Este formulario ya se usó. Recargue la página.', 'llave_idempotencia');
                }

                // El bloqueo del cliente serializa sus apartados: dos envíos a la vez no pasan del tope.
                Cliente::whereKey($cliente->id)->lockForUpdate()->first(['id', 'tienda_id']);
                if (Apartado::where('cliente_id', $cliente->id)->where('estado', EstadoApartado::Activo)->count() >= self::MAXIMO_ACTIVOS) {
                    throw new ReglaApartado('Ya tiene '.self::MAXIMO_ACTIVOS.' apartados activos. Recoja o cancele alguno para apartar otro.');
                }

                $punto = PuntoRetiro::where('activo', true)->whereKey($puntoId)->first(['id', 'tienda_id', 'nombre']);
                if ($punto === null) {
                    throw new ReglaApartado('Elija en qué sucursal lo recoge.', 'punto_retiro_id');
                }

                $variante = Variante::whereKey($varianteId)
                    ->where('activa', true)
                    ->whereHas('producto', fn ($producto) => $producto->visiblesEnVitrina()->where('solo_apartado', true))
                    ->with(['valores', 'producto:id,tienda_id,nombre'])
                    ->first();
                if ($variante === null) {
                    throw new ReglaApartado('Esa opción no se puede apartar.');
                }

                $apartado = new Apartado;
                $apartado->forceFill([
                    'numero' => $this->contadores->siguiente(ServicioContadores::APARTADOS),
                    'nombre_producto' => mb_substr($variante->producto->nombre, 0, 150),
                    'descripcion_variante' => $variante->huella === '' ? null : mb_substr($variante->descripcion(), 0, 150),
                    'sku' => $variante->sku,
                    'precio_unitario' => $variante->precio,
                    'cantidad' => $cantidad,
                    'estado' => EstadoApartado::Activo,
                    'vence_at' => now()->addDays($this->diasVigencia()),
                    'llave_idempotencia' => $llave,
                ]);
                $apartado->cliente()->associate($cliente);
                $apartado->variante()->associate($variante);
                $apartado->puntoRetiro()->associate($punto);
                $apartado->save();

                // Leer y descontar es una sola sentencia; si no alcanza, se revierte todo.
                if (! $this->inventario->descontar($variante, $cantidad, TipoMovimientoInventario::Apartado, $apartado)) {
                    throw new ReglaApartado($variante->stock > 0 ? "Solo quedan {$variante->stock}." : 'Se agotó mientras lo apartaba.', 'cantidad');
                }

                $this->auditoria->registrar(EventoAuditoria::ApartadoCreado, $apartado, ['numero' => $apartado->numero, 'cantidad' => $cantidad], actor: $cliente, guard: 'cliente');

                return $apartado;
            });
        } catch (UniqueConstraintViolationException) {
            // El mismo formulario llegó dos veces a la vez: el otro envío ya lo creó.
            return Apartado::where('llave_idempotencia', $llave)->where('cliente_id', $cliente->id)->firstOrFail();
        }
    }

    /** La tienda lo entregó: las unidades ya salieron. Devuelve si cambió (false si ya estaba cerrado). */
    public function entregar(Apartado $apartado, User $usuario): bool
    {
        return $this->cerrar($apartado, EstadoApartado::Entregado, $usuario, devolverStock: false);
    }

    public function cancelar(Apartado $apartado, User|Cliente $actor): bool
    {
        return $this->cerrar($apartado, EstadoApartado::Cancelado, $actor, devolverStock: true);
    }

    /** Vence los apartados activos cuya fecha ya pasó, en la tienda activa. Devuelve cuántos. */
    public function vencerVencidos(): int
    {
        $vencidos = 0;

        Apartado::where('estado', EstadoApartado::Activo)->where('vence_at', '<', now())->orderBy('id')
            ->each(function (Apartado $apartado) use (&$vencidos) {
                if ($this->cerrar($apartado, EstadoApartado::Vencido, null, devolverStock: true)) {
                    $vencidos++;
                }
            });

        return $vencidos;
    }

    /**
     * Pasa de activo a $estado con una actualización condicional: si otro
     * proceso lo cerró primero, no hace nada. Así el stock vuelve una sola vez.
     */
    private function cerrar(Apartado $apartado, EstadoApartado $estado, User|Cliente|null $actor, bool $devolverStock): bool
    {
        return DB::transaction(function () use ($apartado, $estado, $actor, $devolverStock) {
            $cambiadas = Apartado::whereKey($apartado->id)->where('estado', EstadoApartado::Activo)
                ->update(['estado' => $estado, 'cerrado_at' => now(), 'updated_at' => now()]);

            if ($cambiadas === 0) {
                return false;
            }

            if ($devolverStock) {
                $this->inventario->liberar($apartado->variante, $apartado->cantidad, $apartado, $actor instanceof User ? $actor : null);
            }

            $apartado->refresh();
            $this->auditoria->registrar(EventoAuditoria::ApartadoCerrado, $apartado, ['numero' => $apartado->numero, 'estado' => $estado->value],
                tiendaId: $apartado->tienda_id, actor: $actor, guard: $actor instanceof Cliente ? 'cliente' : null);

            return true;
        });
    }
}
