<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Autenticacion\ActivarDosFactoresRequest;
use App\Servicios\Autenticacion\ServicioDosFactores;
use App\Servicios\Autenticacion\ServicioSeguridadCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Configuración del doble factor de la propia cuenta. */
abstract class DosFactoresBaseController extends Controller
{
    use Area;

    public function __construct(
        protected readonly ServicioSeguridadCuenta $seguridad,
        protected readonly ServicioDosFactores $dosFactores,
    ) {}

    public function edit(Request $request): Response
    {
        $usuario = $request->user($this->guard());
        $datos = $this->datosArea() + ['usuario' => $usuario];

        if (! $usuario->tieneDosFactoresActivos()) {
            $secreto = $this->seguridad->prepararDosFactores($usuario);
            $datos['secretoLegible'] = $this->dosFactores->secretoLegible($secreto);
            $datos['secreto'] = $secreto;
            $datos['uri'] = $this->dosFactores->uriAprovisionamiento($secreto, $usuario->email);
            $datos['qr'] = $this->dosFactores->codigoQr($datos['uri']);
        }

        // La página puede mostrar la clave secreta: ni el navegador ni un proxy la guardan.
        return response()->view('seguridad.dos-factores', $datos)->header('Cache-Control', 'no-store, private');
    }

    public function store(ActivarDosFactoresRequest $request): RedirectResponse
    {
        $codigos = $this->seguridad->activarDosFactores($request->user($this->guard()), $request->validated('codigo'));

        return redirect($this->ruta('dos-factores.edit'))
            ->with('exito', 'Doble factor activado.')
            ->with('codigos_recuperacion', $codigos);
    }

    public function reiniciar(Request $request): RedirectResponse
    {
        $this->seguridad->reiniciarSecretoPendiente($request->user($this->guard()));

        return redirect($this->ruta('dos-factores.edit'))->with('info', 'Generamos una clave nueva. Vuelva a escanearla.');
    }

    public function regenerarCodigos(Request $request): RedirectResponse
    {
        $codigos = $this->seguridad->regenerarCodigos($request->user($this->guard()));

        return redirect($this->ruta('dos-factores.edit'))
            ->with('exito', 'Códigos nuevos generados. Los anteriores ya no sirven.')
            ->with('codigos_recuperacion', $codigos);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->seguridad->desactivarDosFactores($request->user($this->guard()));

        return redirect($this->ruta('dos-factores.edit'))->with('aviso', 'Desactivó el doble factor de su cuenta.');
    }
}
