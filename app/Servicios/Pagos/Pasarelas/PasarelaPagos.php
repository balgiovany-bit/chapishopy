<?php

namespace App\Servicios\Pagos\Pasarelas;

use App\Models\CredencialPasarela;
use App\Models\Pago;

/**
 * Lo que cambia de una pasarela a otra. El resto (webhook, idempotencia,
 * conciliación, estados) es común y no sabe con qué pasarela habla. Pasar del
 * simulador a una pasarela real es agregar una implementación, no reescribir
 * el módulo.
 *
 * Ninguna implementación recibe ni devuelve datos de tarjeta: el comprador los
 * escribe en la página de la pasarela.
 */
interface PasarelaPagos
{
    /** Llamada de prueba antes de activar: el comercio no descubre en su primera venta que escribió mal una llave. */
    public function verificarCredenciales(?string $llavePublica, string $llaveSecreta): bool;

    /**
     * Crea el cobro y devuelve la referencia de la transacción y la dirección
     * a la que se envía al comprador.
     *
     * @return array{referencia: string, url: string}
     */
    public function iniciarCobro(CredencialPasarela $credencial, Pago $pago, string $urlRetorno): array;

    /**
     * Estado de la transacción según la API de la pasarela. Es lo que cuenta:
     * el webhook avisa, la API confirma.
     *
     * @return array{estado: string, monto: ?string, moneda: ?string}
     */
    public function consultar(CredencialPasarela $credencial, string $referencia): array;

    /**
     * Verifica la firma del webhook con el secreto de la tienda. Devuelve la
     * marca de tiempo firmada si la firma es válida, o null si no lo es.
     */
    public function verificarFirma(string $cuerpo, ?string $cabeceraFirma, string $secreto): ?int;
}
