<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos del emisor que exige el DTE: el establecimiento de la SAT donde opera la tienda.
        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->unsignedSmallInteger('codigo_establecimiento')->default(1)->after('regimen_fiscal');
        });

        // Documentos fiscales (FACT, FPEQ y, desde la fase 7, NCRE). Ninguno se borra: se anulan.
        Schema::create('documentos_fiscales', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->foreignId('tienda_id')->constrained('tiendas')->restrictOnDelete();
            $tabla->foreignId('pedido_id')->constrained('pedidos')->restrictOnDelete();
            // La llave foránea a devoluciones llega con esa tabla, en la fase 7.
            $tabla->unsignedBigInteger('devolucion_id')->nullable();
            $tabla->string('tipo_dte', 4);
            // 1 en la factura del pedido, NULL en las notas de crédito: una sola factura por pedido.
            $tabla->unsignedTinyInteger('principal')->nullable();
            // Correlativo interno por tienda y serie (ServicioContadores). Serie y número
            // "de la SAT" se derivan del UUID de autorización, como lo hace el certificador.
            $tabla->string('serie', 10);
            $tabla->unsignedInteger('numero');
            $tabla->char('uuid_autorizacion', 36)->nullable()->unique();
            $tabla->timestamp('fecha_certificacion')->nullable();
            $tabla->string('regimen', 30);
            $tabla->decimal('monto_gravable', 12, 2);
            $tabla->decimal('monto_iva', 12, 2);
            $tabla->decimal('total', 12, 2);
            $tabla->string('nit_receptor', 13);
            $tabla->string('nombre_receptor', 120);
            $tabla->foreignId('documento_origen_id')->nullable()->constrained('documentos_fiscales')->restrictOnDelete();
            $tabla->longText('xml')->nullable();
            // El PDF se genera al descargarlo a partir del documento certificado; no se guarda archivo.
            $tabla->string('pdf_path', 255)->nullable();
            $tabla->string('estado', 12)->default('pendiente');
            $tabla->unsignedSmallInteger('intentos')->default(0);
            $tabla->string('error', 255)->nullable();
            $tabla->timestamps();

            $tabla->unique(['pedido_id', 'principal'], 'documentos_fiscales_factura_unica');
            $tabla->unique('devolucion_id');
            $tabla->unique(['tienda_id', 'serie', 'numero']);
            $tabla->index(['tienda_id', 'estado']);
            $tabla->index(['tienda_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documentos_fiscales');

        Schema::table('tiendas', function (Blueprint $tabla) {
            $tabla->dropColumn('codigo_establecimiento');
        });
    }
};
