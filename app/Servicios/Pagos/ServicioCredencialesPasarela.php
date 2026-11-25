<?php

namespace App\Servicios\Pagos;

use App\Enums\EventoAuditoria;
use App\Models\CredencialPasarela;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Multitienda\Excepciones\SinTiendaActiva;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alta y reemplazo de las credenciales de pasarela de la tienda activa. Se
 * verifican con una llamada de prueba antes de activarse, se cifran con la
 * llave propia y nunca se devuelven: el panel solo conoce los últimos cuatro
 * caracteres. La auditoría registra el cambio, jamás la llave.
 */
class ServicioCredencialesPasarela
{
    private const LARGO_TOKEN = 48;

    private const LARGO_SECRETO_WEBHOOK = 48;

    public function __construct(
        private readonly ProveedoresPasarela $proveedores,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    /** @throws ReglaCheckout */
    public function guardar(string $proveedor, ?string $llavePublica, string $llaveSecreta, ?User $usuario, ?string $secretoWebhook = null): CredencialPasarela
    {
        $pasarela = $this->proveedores->para($proveedor) ?? throw new ReglaCheckout('Esa pasarela no está disponible.', 'proveedor');

        if (! $pasarela->verificarCredenciales($llavePublica, $llaveSecreta)) {
            throw new ReglaCheckout('La pasarela no aceptó estas llaves. Revise que estén completas y sean del modo correcto.', 'llave_secreta');
        }

        $tiendaId = app(ContextoTienda::class)->id() ?? throw new SinTiendaActiva(CredencialPasarela::class);

        return DB::transaction(function () use ($proveedor, $llavePublica, $llaveSecreta, $secretoWebhook, $tiendaId, $usuario) {
            $credencial = CredencialPasarela::where('proveedor', $proveedor)->lockForUpdate()->first();
            $nueva = $credencial === null;
            $credencial ??= new CredencialPasarela(['proveedor' => $proveedor]);

            $credencial->llave_publica = $llavePublica;
            $credencial->forceFill([
                'llave_secreta' => $llaveSecreta,
                'llave_secreta_final' => substr($llaveSecreta, -4),
                // El simulador genera su secreto; una pasarela real lo entrega al comercio y él lo pega aquí.
                'secreto_webhook' => $secretoWebhook ?? ($nueva ? Str::random(self::LARGO_SECRETO_WEBHOOK) : $credencial->secreto_webhook),
                'modo' => 'prueba',
                'verificada_at' => now(),
                'activa' => true,
            ]);

            // El token no cambia al reemplazar llaves: la URL ya registrada en la pasarela sigue sirviendo.
            if ($nueva) {
                $credencial->token_webhook = $tiendaId.'.'.Str::random(self::LARGO_TOKEN);
            }

            $credencial->save();

            $this->auditoria->registrar(EventoAuditoria::CredencialesPasarelaCambiadas, $credencial, [
                'proveedor' => $proveedor,
                'accion' => $nueva ? 'alta' : 'reemplazo',
            ], actor: $usuario);

            return $credencial;
        });
    }

    /** La credencial activa de un proveedor, o null. */
    public function activa(string $proveedor): ?CredencialPasarela
    {
        return CredencialPasarela::where('proveedor', $proveedor)->where('activa', true)->whereNotNull('verificada_at')->first();
    }
}
