<?php

namespace App\Servicios\Fiscal;

use App\Models\TiendaConfiguracion;

/** Ajustes fiscales de la tienda activa que no son columnas de tiendas: hoy, su régimen de ISR. */
class ServicioDatosFiscales
{
    public const CLAVE_ESCENARIO_ISR = 'fel_escenario_isr';

    public function escenarioIsr(): int
    {
        $valor = (int) TiendaConfiguracion::where('clave', self::CLAVE_ESCENARIO_ISR)->value('valor');

        return array_key_exists($valor, FrasesFel::ESCENARIOS_ISR) ? $valor : 1;
    }

    public function guardarEscenarioIsr(int $escenario): void
    {
        TiendaConfiguracion::updateOrCreate(['clave' => self::CLAVE_ESCENARIO_ISR], ['valor' => (string) $escenario]);
    }
}
