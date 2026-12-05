<?php

namespace App\Http\Controllers\Vitrina;

use App\Enums\CategoriaSolicitud;
use App\Http\Controllers\Controller;
use App\Http\Requests\MensajeSoporteRequest;
use App\Http\Requests\Vitrina\QuejaRequest;
use App\Models\SolicitudSoporte;
use App\Multitienda\ContextoTienda;
use App\Servicios\Plataforma\ServicioSoporte;
use App\Servicios\Vitrina\ServicioCuentaCliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Quejas y sugerencias del comprador. El seguimiento es por enlace firmado y
 * además se comprueba que la queja sea de la tienda de la URL y de origen
 * comprador: con la firma de otra tienda o de una solicitud del comercio, 404.
 */
class QuejaController extends Controller
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioSoporte $soporte,
        private readonly ServicioCuentaCliente $cuentas,
    ) {}

    /**
     * El botón «Pedir una devolución» del pedido llega con ?pedido=N&tipo=devolucion.
     * Solo se usan para preseleccionar: lo que no es un número o un tipo de
     * comprador se ignora, y nunca se llenan datos del comprador a partir de
     * un número en la URL.
     */
    public function create(Request $request): View
    {
        $pedido = $request->query('pedido');
        $tipo = CategoriaSolicitud::tryFrom((string) $request->query('tipo'));

        return view('vitrina.quejas.create', [
            'categorias' => CategoriaSolicitud::deComprador(),
            'cliente' => $this->cuentas->actual(),
            'pedidoElegido' => is_string($pedido) && preg_match('/^\d{1,12}\z/', $pedido) ? $pedido : null,
            'categoriaElegida' => in_array($tipo, CategoriaSolicitud::deComprador(), true) ? $tipo->value : null,
        ]);
    }

    public function store(QuejaRequest $request): RedirectResponse
    {
        $queja = $this->soporte->abrirDesdeComprador($this->contexto->tienda(), $this->cuentas->actual(), $request->validated());

        return redirect()->to($this->enlace($queja, 'vitrina.quejas.show'))
            ->with('exito', 'Recibimos su mensaje. Guarde esta página para ver las respuestas.');
    }

    public function show(int $solicitud): View
    {
        $queja = $this->buscar($solicitud);

        return view('vitrina.quejas.show', [
            'solicitud' => $queja,
            'mensajes' => $queja->mensajes()->where('interno', false)->orderBy('id')->get(),
            'accionResponder' => $this->enlace($queja, 'vitrina.quejas.responder'),
        ]);
    }

    public function responder(MensajeSoporteRequest $request, int $solicitud): RedirectResponse
    {
        $queja = $this->buscar($solicitud);
        $this->soporte->responder($queja, 'comprador', $queja->cliente_id, $queja->nombre_contacto, $request->validated('mensaje'));

        return redirect()->to($this->enlace($queja, 'vitrina.quejas.show'))->with('exito', 'Respuesta enviada.');
    }

    private function buscar(int $id): SolicitudSoporte
    {
        return SolicitudSoporte::whereKey($id)
            ->where('tienda_id', $this->contexto->id())
            ->where('origen', 'comprador')
            ->firstOrFail();
    }

    private function enlace(SolicitudSoporte $queja, string $ruta): string
    {
        return URL::signedRoute($ruta, ['solicitud' => $queja->id]);
    }
}
