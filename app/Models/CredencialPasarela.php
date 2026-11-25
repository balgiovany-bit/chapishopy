<?php

namespace App\Models;

use App\Casts\CifradoPasarela;
use App\Multitienda\PerteneceATienda;
use Illuminate\Database\Eloquent\Model;

/**
 * Credenciales de la pasarela de una tienda: con la llave secreta se puede
 * cobrar en su nombre. Llave secreta y secreto del webhook van cifrados con
 * una llave propia; nunca se serializan ni se devuelven al panel (solo los
 * últimos cuatro caracteres). Solo ServicioCredencialesPasarela las escribe.
 */
class CredencialPasarela extends Model
{
    use PerteneceATienda;

    protected $table = 'credenciales_pasarela';

    protected $fillable = ['proveedor', 'llave_publica'];

    protected $hidden = ['llave_secreta', 'secreto_webhook', 'token_webhook'];

    protected function casts(): array
    {
        return [
            'llave_secreta' => CifradoPasarela::class,
            'secreto_webhook' => CifradoPasarela::class,
            'verificada_at' => 'datetime',
            'activa' => 'boolean',
        ];
    }
}
