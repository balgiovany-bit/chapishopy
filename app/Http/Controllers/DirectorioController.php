<?php

namespace App\Http\Controllers;

use App\Enums\RubroTienda;
use App\Http\Requests\FiltrarDirectorioRequest;
use App\Servicios\Plataforma\ServicioDirectorio;
use Illuminate\View\View;

/** Directorio público de tiendas de la plataforma, agrupado por rubro. */
class DirectorioController extends Controller
{
    public function __invoke(FiltrarDirectorioRequest $request, ServicioDirectorio $directorio): View
    {
        $rubro = RubroTienda::tryFrom((string) $request->validated('rubro'));

        return view('directorio', [
            'tiendas' => $directorio->tiendas($rubro),
            'rubro' => $rubro,
            'rubros' => RubroTienda::cases(),
        ]);
    }
}
