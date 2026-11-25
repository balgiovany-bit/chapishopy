<?php

namespace App\Http\Controllers;

use App\Servicios\Pagos\ProcesadorWebhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Recibe el aviso de una pasarela. Toda la lógica (los siete controles) vive
 * en ProcesadorWebhook; aquí solo se lee el cuerpo crudo, tal como llegó, que
 * es lo que se firmó.
 */
class WebhookPasarelaController extends Controller
{
    public function __invoke(Request $request, ProcesadorWebhook $procesador, string $proveedor, string $token): JsonResponse
    {
        [$codigo, $cuerpo] = $procesador->procesar($proveedor, $token, $request->getContent(), $request->header('X-Firma'));

        return response()->json($cuerpo, $codigo);
    }
}
