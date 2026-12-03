<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Autenticacion\NotificacionesBaseController;

class NotificacionController extends NotificacionesBaseController
{
    protected function guard(): string
    {
        return 'plataforma';
    }

    protected function area(): string
    {
        return 'plataforma';
    }
}
