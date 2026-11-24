<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Autenticacion\DosFactoresBaseController;

class DosFactoresController extends DosFactoresBaseController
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
