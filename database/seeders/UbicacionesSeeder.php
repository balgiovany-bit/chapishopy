<?php

namespace Database\Seeders;

use App\Models\Departamento;
use App\Models\Municipio;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Catálogo nacional: 22 departamentos y 340 municipios. Idempotente y seguro
 * en producción.
 *
 * Fuente de los nombres: Wikipedia, "Anexo:Municipios de Guatemala"
 * (consultado el 24/11/2026). Los códigos de departamento son los del INE; los
 * de municipio quedan vacíos hasta cargarlos desde una fuente oficial.
 */
class UbicacionesSeeder extends Seeder
{
    private const ARCHIVO = 'data/municipios.csv';

    private const TOTAL_ESPERADO = 340;

    public function run(): void
    {
        $filas = $this->leer();

        if (count($filas) !== self::TOTAL_ESPERADO) {
            throw new RuntimeException('El catálogo debe tener '.self::TOTAL_ESPERADO.' municipios; tiene '.count($filas).'.');
        }

        $departamentos = [];

        foreach ($filas as [$codigoDepartamento, $nombreDepartamento, $municipio]) {
            $departamentos[$codigoDepartamento] ??= Departamento::updateOrCreate(
                ['codigo' => $codigoDepartamento],
                ['nombre' => $nombreDepartamento],
            );

            Municipio::firstOrCreate([
                'departamento_id' => $departamentos[$codigoDepartamento]->id,
                'nombre' => $municipio,
            ]);
        }
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function leer(): array
    {
        $manejador = fopen(database_path(self::ARCHIVO), 'r');
        fgetcsv($manejador, escape: '');
        $filas = [];

        while (($fila = fgetcsv($manejador, escape: '')) !== false) {
            if ($fila !== [null]) {
                $filas[] = [$fila[0], $fila[1], $fila[2]];
            }
        }

        fclose($manejador);

        return $filas;
    }
}
