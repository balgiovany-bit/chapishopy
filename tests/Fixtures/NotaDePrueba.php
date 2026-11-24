<?php

namespace Tests\Fixtures;

use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modelo operativo mínimo, solo para probar el ámbito de tienda sin depender
 * de un módulo concreto. Su tabla es temporal: no provoca commit implícito en
 * MySQL y desaparece al cerrar la conexión.
 */
class NotaDePrueba extends Model
{
    use PerteneceATienda;

    protected $table = 'notas_de_prueba';

    protected $fillable = ['titulo'];

    public static function crearTabla(): void
    {
        try {
            Schema::create('notas_de_prueba', function (Blueprint $tabla) {
                $tabla->temporary();
                $tabla->id();
                $tabla->unsignedBigInteger('tienda_id');
                $tabla->string('titulo');
                $tabla->timestamps();
            });
        } catch (QueryException $e) {
            // La conexión de una prueba anterior ya la creó; las filas se
            // revirtieron con la transacción, así que la tabla está vacía.
            if (! str_contains($e->getMessage(), 'already exists')) {
                throw $e;
            }
        }
    }
}
