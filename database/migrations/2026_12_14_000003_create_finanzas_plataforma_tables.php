<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finanzas de la plataforma (aprobado por el usuario el 02/12/2026: dos
     * tablas nuevas). Son registros de la plataforma, no datos de ninguna
     * tienda: solo los ve y los escribe el superadministrador.
     *
     * cobros_suscripcion: lo que de verdad entró por suscripciones. El plan se
     * congela al registrar (sale de la suscripción vigente, no del formulario).
     * Un cobro equivocado no se borra: se anula con motivo y deja de sumar.
     *
     * gastos_plataforma: lo que paga la plataforma (servidor, dominio, correo,
     * pasarela…), en quetzales o dólares. El tipo de cambio se guarda con el
     * gasto para que el balance de un mes pasado no cambie cuando cambie el
     * dólar. Borrado lógico.
     */
    public function up(): void
    {
        Schema::create('cobros_suscripcion', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('suscripcion_id')->nullable()->constrained('suscripciones')->restrictOnDelete();
            $tabla->foreignId('plan_id')->nullable()->constrained('planes')->restrictOnDelete();
            $tabla->decimal('monto', 12, 2);
            $tabla->date('cobrado_el');
            $tabla->date('periodo_desde')->nullable();
            $tabla->date('periodo_hasta')->nullable();
            $tabla->string('metodo', 15);
            $tabla->string('referencia', 80)->nullable();
            $tabla->string('notas', 255)->nullable();
            $tabla->foreignId('registrado_por')->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->timestamp('anulado_at')->nullable();
            $tabla->foreignId('anulado_por')->nullable()->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->string('anulado_motivo', 255)->nullable();
            $tabla->timestamps();

            $tabla->index('cobrado_el', 'cobros_suscripcion_cobrado_index');
            $tabla->index(['tienda_id', 'cobrado_el'], 'cobros_suscripcion_tienda_cobrado_index');
        });

        Schema::create('gastos_plataforma', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('concepto', 120);
            $tabla->string('categoria', 20);
            $tabla->string('proveedor', 120)->nullable();
            $tabla->decimal('monto', 12, 2);
            $tabla->char('moneda', 3)->default('GTQ');
            $tabla->decimal('tipo_cambio', 10, 4)->default(1);
            $tabla->string('periodicidad', 10);
            $tabla->date('vigente_desde');
            $tabla->date('vigente_hasta')->nullable();
            $tabla->string('notas', 255)->nullable();
            $tabla->foreignId('registrado_por')->constrained('administradores_plataforma')->restrictOnDelete();
            $tabla->timestamps();
            $tabla->softDeletes();

            $tabla->index(['vigente_desde', 'vigente_hasta'], 'gastos_plataforma_vigencia_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gastos_plataforma');
        Schema::dropIfExists('cobros_suscripcion');
    }
};
