<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vitrina\ApartarRequest;
use App\Models\Apartado;
use App\Servicios\Excepciones\ReglaApartado;
use App\Servicios\Pedidos\ServicioApartados;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\RedirectResponse;

/** Apartar y cancelar desde la vitrina. Las rutas exigen la cuenta del comprador en esta tienda. */
class ApartadoController extends Controller
{
    public function __construct(
        private readonly ServicioApartados $apartados,
        private readonly ServicioCuentaCliente $cuentas,
    ) {}

    public function store(ApartarRequest $request): RedirectResponse
    {
        try {
            $apartado = $this->apartados->apartar(
                $this->cuentas->actual(),
                $request->integer('variante_id'),
                $request->integer('cantidad'),
                $request->integer('punto_retiro_id'),
                $request->validated('llave_idempotencia'),
            );
        } catch (ReglaApartado $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->to(route('vitrina.cuenta.show').'#apartados')->with('exito',
            "Apartado #{$apartado->numero} listo. Recójalo antes del {$apartado->vence_at->copy()->timezone(config('app.zona_horaria_visual'))->format('d/m/Y')} con el código {$apartado->codigo()}.");
    }

    public function cancelar(int $numero): RedirectResponse
    {
        // Solo los apartados del comprador con sesión: el de otro da 404.
        $apartado = Apartado::where('cliente_id', $this->cuentas->actual()->id)->where('numero', $numero)->firstOrFail();

        $this->apartados->cancelar($apartado, $this->cuentas->actual());

        return redirect()->to(route('vitrina.cuenta.show').'#apartados')->with('exito', "Apartado #{$apartado->numero} cancelado.");
    }
}
