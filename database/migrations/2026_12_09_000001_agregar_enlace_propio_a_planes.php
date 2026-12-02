<?php

use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Enlace propio de la tienda (02/12/2026, decisión del usuario): lo tienen
     * los planes de pago. Los planes con funciones en nulo ya tienen todas; a los
     * de pago con lista se les agrega, y el gratuito se queda sin ella.
     */
    public function up(): void
    {
        Plan::query()->whereNotNull('funciones')->where('precio_mensual', '>', 0)->get()->each(function (Plan $plan) {
            $plan->funciones = array_values(array_unique([...$plan->funciones, 'enlace_propio']));
            $plan->save();
        });
    }

    public function down(): void
    {
        Plan::query()->whereNotNull('funciones')->get()->each(function (Plan $plan) {
            $plan->funciones = array_values(array_diff($plan->funciones, ['enlace_propio']));
            $plan->save();
        });
    }
};
