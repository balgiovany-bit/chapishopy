<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Autenticacion\PerfilBaseController;

class PerfilController extends PerfilBaseController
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
