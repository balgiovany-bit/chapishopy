<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Multitienda\ContextoTienda;
use App\Servicios\Vitrina\UbicacionesVitrina;
use Illuminate\View\View;

/** «Nuestras ubicaciones»: no existe si la tienda no tiene ninguna o la desactivó. */
class UbicacionController extends Controller
{
    public function __invoke(UbicacionesVitrina $ubicaciones, ContextoTienda $contexto): View
    {
        $lista = $ubicaciones->de($contexto->tienda());
        abort_if($lista === [], 404);

        return view('vitrina.ubicaciones', ['ubicaciones' => $lista]);
    }
}
