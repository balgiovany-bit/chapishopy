<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tiendas', function (Blueprint $tabla) {
            $tabla->id();
            $tabla->string('nombre', 120);
            $tabla->string('slug', 60);
            $tabla->string('estado', 20)->default('ACTIVA')->index();
            $tabla->string('correo_contacto', 255)->nullable();
            $tabla->string('telefono', 20)->nullable();
            $tabla->timestamps();
            $tabla->softDeletes();

            // En MySQL dos NULL nunca chocan dentro de un índice único, así que
            // UNIQUE(slug, deleted_at) permitiría dos tiendas vivas con el mismo slug.
            // "vigente" vale 1 mientras la fila no está borrada y NULL después: solo
            // puede existir una tienda viva por slug y las borradas no estorban.
            $tabla->unsignedTinyInteger('vigente')
                ->nullable()
                ->storedAs('IF(deleted_at IS NULL, 1, NULL)');
            $tabla->unique(['slug', 'vigente'], 'tiendas_slug_vigente_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tiendas');
    }
};
