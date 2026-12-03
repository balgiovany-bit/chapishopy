<?php

namespace App\Http\Controllers\Autenticacion;

use App\Http\Controllers\Controller;
use App\Models\Notificacion;
use App\Multitienda\ContextoImpersonacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * La campanita de cada área. Los avisos se buscan siempre por la relación del
 * usuario autenticado: el de otro, aunque se conozca su id, da 404.
 */
abstract class NotificacionesBaseController extends Controller
{
    use Area;

    public function __construct(private readonly ContextoImpersonacion $impersonacion) {}

    public function index(Request $request): View
    {
        return view('notificaciones.index', $this->datosArea() + [
            'avisos' => $request->user($this->guard())->notifications()->paginate(20),
        ]);
    }

    public function abrir(Request $request, string $notificacion): RedirectResponse
    {
        /** @var Notificacion $aviso */
        $aviso = $request->user($this->guard())->notifications()->whereKey($notificacion)->firstOrFail();

        // Soporte que entra como el dueño no le apaga sus avisos.
        if (! $this->impersonacion->hayImpersonacion()) {
            $aviso->markAsRead();
        }

        return redirect($this->destino($aviso));
    }

    public function leerTodas(Request $request): RedirectResponse
    {
        if (! $this->impersonacion->hayImpersonacion()) {
            $request->user($this->guard())->unreadNotifications()->update(['read_at' => now()]);
        }

        return redirect($this->ruta('notificaciones.index'))->with('exito', 'Todas las notificaciones quedaron leídas.');
    }

    /** Solo rutas con nombre de esta misma área; cualquier otra cosa vuelve a la lista. */
    private function destino(Notificacion $aviso): string
    {
        $ruta = (string) ($aviso->data['ruta'] ?? '');

        if (! str_starts_with($ruta, $this->area().'.') || ! Route::has($ruta)) {
            return $this->ruta('notificaciones.index');
        }

        try {
            return route($ruta, (array) ($aviso->data['parametros'] ?? []));
        } catch (UrlGenerationException) {
            return $this->ruta('notificaciones.index');
        }
    }
}
