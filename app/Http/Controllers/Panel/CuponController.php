<?php

namespace App\Http\Controllers\Panel;

use App\Enums\TipoCupon;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\GuardarCuponRequest;
use App\Models\Cupon;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pedidos\ServicioCupones;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Cupones de descuento de la tienda activa. */
class CuponController extends Controller
{
    public function __construct(private readonly ServicioCupones $cupones) {}

    public function index(): View
    {
        return view('panel.cupones.index', ['cupones' => Cupon::latest('id')->paginate(20)]);
    }

    public function create(): View
    {
        return view('panel.cupones.form', [
            'cupon' => new Cupon(['tipo' => TipoCupon::Porcentaje, 'activo' => true, 'inicia_at' => now()]),
            'tipos' => TipoCupon::cases(),
        ]);
    }

    public function store(GuardarCuponRequest $request): RedirectResponse
    {
        return $this->guardar(fn () => $this->cupones->guardar(null, $request->datosCupon()), 'Cupón creado.');
    }

    public function edit(Cupon $cupon): View
    {
        return view('panel.cupones.form', ['cupon' => $cupon, 'tipos' => TipoCupon::cases()]);
    }

    public function update(GuardarCuponRequest $request, Cupon $cupon): RedirectResponse
    {
        return $this->guardar(fn () => $this->cupones->guardar($cupon, $request->datosCupon()), 'Cupón actualizado.');
    }

    private function guardar(callable $operacion, string $exito): RedirectResponse
    {
        try {
            $operacion();
        } catch (ReglaCheckout $e) {
            return back()->withInput()->withErrors([$e->campo => $e->getMessage()]);
        }

        return redirect()->route('panel.cupones.index')->with('exito', $exito);
    }
}
