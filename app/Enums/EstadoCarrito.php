<?php

namespace App\Enums;

/** activo: en uso. convertido: ya es un pedido. abandonado: lo marcó la tarea de recordatorios. */
enum EstadoCarrito: string
{
    case Activo = 'activo';
    case Convertido = 'convertido';
    case Abandonado = 'abandonado';
}
