<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Autenticacion\PerfilBaseController;

class PerfilController extends PerfilBaseController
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
