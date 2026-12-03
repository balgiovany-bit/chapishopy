<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Autenticacion\NotificacionesBaseController;

class NotificacionController extends NotificacionesBaseController
{
    protected function guard(): string
    {
        return 'web';
    }

    protected function area(): string
    {
        return 'panel';
    }
}
