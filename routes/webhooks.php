<?php

use App\Http\Controllers\WebhookPasarelaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Webhooks de pasarelas
|--------------------------------------------------------------------------
| Fuera del grupo "web": sin sesión, sin cookies y sin CSRF, porque los envía
| un servidor, no un navegador. Lo que autentica el aviso es la firma HMAC con
| el secreto de la tienda; el token de la URL solo la identifica.
*/

Route::post('webhooks/{proveedor}/{token}', WebhookPasarelaController::class)
    ->where(['proveedor' => '[a-z0-9-]{1,30}', 'token' => '[A-Za-z0-9.]{1,80}'])
    ->middleware('throttle:webhooks')
    ->name('webhooks.pasarela');
