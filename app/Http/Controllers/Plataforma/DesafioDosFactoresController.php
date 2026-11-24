<?php

namespace App\Http\Controllers\Plataforma;

use App\Http\Controllers\Autenticacion\DesafioDosFactoresBaseController;

class DesafioDosFactoresController extends DesafioDosFactoresBaseController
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
