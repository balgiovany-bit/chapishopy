<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Páginas secundarias armadas con secciones (autorizado por el usuario el
     * 01/12/2026): galería, texto con imagen, preguntas… con el mismo editor
     * visual de la página de inicio, sin HTML ni Markdown.
     *
     * Nulo: la página es de texto simple (Markdown), como hasta ahora. Con
     * valor: la lista de secciones, normalizada por NormalizadorBloques al
     * guardar y otra vez al leer; el contenido queda vacío.
     */
    public function up(): void
    {
        Schema::table('paginas', function (Blueprint $tabla) {
            $tabla->json('secciones')->nullable()->after('contenido');
        });
    }

    public function down(): void
    {
        Schema::table('paginas', function (Blueprint $tabla) {
            $tabla->dropColumn('secciones');
        });
    }
};
