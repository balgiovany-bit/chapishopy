<?php

namespace App\Console\Commands;

use App\Servicios\Pagos\AlmacenComprobantes;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Mueve al disco privado los comprobantes que se subieron cuando todavía iban
 * al volumen público de las fotos. Se corre una vez al desplegar. Sin
 * --confirmar solo los cuenta. El public_id no cambia: la base no se toca.
 */
#[Signature('comprobantes:privatizar {--confirmar : Moverlos de verdad}')]
#[Description('Mueve los comprobantes de transferencia del volumen público al disco privado')]
class PrivatizarComprobantes extends Command
{
    public function handle(AlmacenComprobantes $comprobantes): int
    {
        $pendientes = $comprobantes->pendientesDeMover();
        $cantidad = count($pendientes);
        $texto = $cantidad === 1 ? '1 comprobante' : "{$cantidad} comprobantes";

        if (! $this->option('confirmar')) {
            $this->info("En el volumen público: {$texto}. No se movió nada; para moverlos agregue --confirmar.");

            return self::SUCCESS;
        }

        foreach ($pendientes as $publicId) {
            $comprobantes->moverDelVolumenPublico($publicId);
        }

        Log::info('Comprobantes movidos al disco privado', ['cantidad' => $cantidad]);
        $this->info("Movidos al disco privado: {$texto}.");

        return self::SUCCESS;
    }
}
