<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Autenticacion\DesafioDosFactoresBaseController;

class DesafioDosFactoresController extends DesafioDosFactoresBaseController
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
