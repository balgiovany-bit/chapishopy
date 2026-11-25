<?php

namespace App\Console\Commands;

use App\Enums\EstadoCarrito;
use App\Enums\TipoCorreo;
use App\Models\Carrito;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Console\Command;

/**
 * Un solo recordatorio por carrito activo sin actividad por más de un día,
 * con cliente identificado que verificó su correo y aceptó recibir avisos.
 * El carrito se marca (recordatorio_enviado_at) con una actualización
 * condicional antes de encolar el correo: dos corridas simultáneas no lo
 * envían dos veces. Recorre tienda por tienda dentro de su ámbito.
 */
class RecordarCarritosAbandonados extends Command
{
    protected $signature = 'carritos:recordar-abandonados';

    protected $description = 'Envía un recordatorio a los clientes que dejaron productos en su carrito';

    public function handle(ContextoTienda $contexto): int
    {
        $limite = now()->subHours((int) config('plataforma.horas_carrito_abandonado'));
        $enviados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $limite, &$enviados) {
            $contexto->ejecutarEn($tienda, function () use ($tienda, $limite, &$enviados) {
                Carrito::where('estado', EstadoCarrito::Activo)
                    ->whereNull('recordatorio_enviado_at')
                    ->where('ultima_actividad_at', '<', $limite)
                    ->whereHas('items')
                    ->whereHas('cliente', fn ($cliente) => $cliente->whereNotNull('email_verified_at')->where('acepta_marketing', true))
                    ->orderBy('id')
                    ->each(function (Carrito $carrito) use ($tienda, &$enviados) {
                        $marcado = Carrito::whereKey($carrito->id)->whereNull('recordatorio_enviado_at')->update(['recordatorio_enviado_at' => now()]);

                        if ($marcado === 1) {
                            ServicioCorreos::encolar(TipoCorreo::RecordatorioCarrito, $tienda->id, $carrito->id);
                            $enviados++;
                        }
                    });
            });
        });

        $this->info("Recordatorios encolados: {$enviados}.");

        return self::SUCCESS;
    }
}
