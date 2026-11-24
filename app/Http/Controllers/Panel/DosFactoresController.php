<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Autenticacion\DosFactoresBaseController;

class DosFactoresController extends DosFactoresBaseController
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
