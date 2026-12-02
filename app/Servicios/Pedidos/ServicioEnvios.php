<?php

namespace App\Servicios\Pedidos;

use App\Enums\MetodoEntrega;
use App\Models\Departamento;
use App\Models\Municipio;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use App\Servicios\Dinero;
use App\Servicios\Excepciones\ReglaCheckout;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Resolución del costo de envío, de lo específico a lo general y sin
 * inventar nunca un costo por defecto:
 *
 * 1. Retiro en punto: costo cero.
 * 2. Tarifa activa del municipio exacto.
 * 3. Si no hay, la del departamento (municipio nulo).
 * 4. Si tampoco hay, la zona no tiene cobertura y la compra no sigue.
 *
 * Sobre la tarifa resuelta se aplica el envío gratis por monto.
 */
class ServicioEnvios
{
    /**
     * @return array{costo: string, dias: ?int, punto: ?PuntoRetiro, tarifa: ?TarifaEnvio}
     *
     * @throws ReglaCheckout
     */
    public function cotizar(MetodoEntrega $metodo, ?int $departamentoId, ?int $municipioId, ?int $puntoRetiroId, string $subtotalNeto): array
    {
        if ($metodo === MetodoEntrega::Retiro) {
            // El ámbito de tienda impide elegir un punto de otra tienda.
            $punto = $puntoRetiroId === null ? null : PuntoRetiro::where('activo', true)->find($puntoRetiroId);

            if ($punto === null) {
                throw new ReglaCheckout('Elija uno de nuestros puntos de retiro.', 'punto_retiro_id');
            }

            return ['costo' => '0.00', 'dias' => null, 'punto' => $punto, 'tarifa' => null];
        }

        if ($departamentoId === null || $municipioId === null
            || ! Municipio::whereKey($municipioId)->where('departamento_id', $departamentoId)->exists()) {
            throw new ReglaCheckout('Elija el departamento y el municipio de entrega.', 'municipio_id');
        }

        $tarifa = $this->tarifaPara($departamentoId, $municipioId);

        if ($tarifa === null) {
            throw new ReglaCheckout('Todavía no hacemos envíos a ese municipio. Puede elegir retiro en punto o escribirnos.', 'municipio_id');
        }

        $gratis = $tarifa->monto_envio_gratis !== null && Dinero::alcanza($subtotalNeto, $tarifa->monto_envio_gratis);

        return ['costo' => $gratis ? '0.00' : $tarifa->costo, 'dias' => $tarifa->dias_estimados, 'punto' => null, 'tarifa' => $tarifa];
    }

    /**
     * Alta o edición de una tarifa de la tienda activa. El índice único de la
     * zona protege aunque dos ediciones lleguen a la vez.
     *
     * @param  array{departamento_id: int, municipio_id?: ?int, costo: string, dias_estimados?: ?int, monto_envio_gratis?: ?string, activa: bool}  $datos
     *
     * @throws ReglaCheckout
     */
    public function guardarTarifa(?TarifaEnvio $tarifa, array $datos): TarifaEnvio
    {
        $tarifa ??= new TarifaEnvio;
        $tarifa->fill([
            'costo' => $datos['costo'],
            'dias_estimados' => $datos['dias_estimados'] ?? null,
            'monto_envio_gratis' => $datos['monto_envio_gratis'] ?? null,
            'activa' => $datos['activa'],
        ]);
        $tarifa->forceFill(['departamento_id' => $datos['departamento_id'], 'municipio_id' => $datos['municipio_id'] ?? null]);

        try {
            $tarifa->save();
        } catch (UniqueConstraintViolationException) {
            throw new ReglaCheckout('Esa zona ya tiene una tarifa. Edítela en lugar de crear otra.', 'departamento_id');
        }

        return $tarifa;
    }

    /**
     * El mismo costo de envío a todo el país: una tarifa por departamento. La
     * que ya existe para un departamento (sin municipio) se actualiza, así que
     * repetirlo no duplica nada. Las tarifas por municipio no se tocan.
     */
    public function tarifaParaTodoElPais(string $costo, ?int $diasEstimados = null): void
    {
        DB::transaction(function () use ($costo, $diasEstimados) {
            $existentes = TarifaEnvio::whereNull('municipio_id')->lockForUpdate()->get()->keyBy('departamento_id');

            foreach (Departamento::orderBy('id')->pluck('id') as $departamentoId) {
                $tarifa = $existentes->get($departamentoId) ?? new TarifaEnvio;
                $tarifa->fill(['costo' => $costo, 'dias_estimados' => $diasEstimados, 'activa' => true]);
                $tarifa->forceFill(['departamento_id' => $departamentoId, 'municipio_id' => null]);
                $tarifa->save();
            }
        });
    }

    /**
     * @param  array{nombre: string, departamento_id: int, municipio_id: int, direccion: string, horario?: ?string, activo: bool}  $datos
     */
    public function guardarPunto(?PuntoRetiro $punto, array $datos): PuntoRetiro
    {
        $punto ??= new PuntoRetiro;
        // La ubicación en el mapa es opcional: si el formulario no la trae, se conserva.
        $punto->fill(collect($datos)->only(['nombre', 'direccion', 'latitud', 'longitud', 'horario', 'activo'])->all());
        $punto->forceFill(['departamento_id' => $datos['departamento_id'], 'municipio_id' => $datos['municipio_id']]);
        $punto->save();

        return $punto;
    }

    private function tarifaPara(int $departamentoId, int $municipioId): ?TarifaEnvio
    {
        return TarifaEnvio::where('activa', true)->where('departamento_id', $departamentoId)->where('municipio_id', $municipioId)->first()
            ?? TarifaEnvio::where('activa', true)->where('departamento_id', $departamentoId)->whereNull('municipio_id')->first();
    }
}
