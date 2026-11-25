<?php

namespace App\Servicios\Pagos;

use App\Enums\MetodoPago;
use App\Models\CredencialPasarela;
use App\Models\TiendaConfiguracion;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;

/**
 * Qué métodos de pago ofrece la tienda activa:
 * - Tarjeta, si tiene credenciales de pasarela activas y verificadas.
 * - Transferencia, si escribió las instrucciones (banco y cuenta).
 * - Contra entrega, salvo que la haya desactivado.
 */
class ServicioMetodosPago
{
    public const CLAVE_TRANSFERENCIA = 'pago_transferencia_instrucciones';

    public const CLAVE_CONTRA_ENTREGA = 'pago_contra_entrega';

    public function __construct(private readonly ProveedoresPasarela $proveedores) {}

    /** @return list<MetodoPago> */
    public function disponibles(): array
    {
        return array_values(array_filter([
            $this->credencialDeTarjeta() !== null ? MetodoPago::Tarjeta : null,
            filled($this->instruccionesTransferencia()) ? MetodoPago::Transferencia : null,
            $this->aceptaContraEntrega() ? MetodoPago::ContraEntrega : null,
        ]));
    }

    public function disponible(MetodoPago $metodo): bool
    {
        return in_array($metodo, $this->disponibles(), true);
    }

    /** La credencial con la que se cobra con tarjeta: la primera activa de un proveedor disponible. */
    public function credencialDeTarjeta(): ?CredencialPasarela
    {
        return CredencialPasarela::whereIn('proveedor', $this->proveedores->disponibles())
            ->where('activa', true)
            ->whereNotNull('verificada_at')
            ->orderBy('id')
            ->first();
    }

    public function instruccionesTransferencia(): ?string
    {
        return TiendaConfiguracion::where('clave', self::CLAVE_TRANSFERENCIA)->value('valor');
    }

    public function aceptaContraEntrega(): bool
    {
        return TiendaConfiguracion::where('clave', self::CLAVE_CONTRA_ENTREGA)->value('valor') !== '0';
    }

    public function guardar(?string $instrucciones, bool $contraEntrega): void
    {
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE_TRANSFERENCIA], ['valor' => $instrucciones]);
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE_CONTRA_ENTREGA], ['valor' => $contraEntrega ? '1' : '0']);
    }
}
