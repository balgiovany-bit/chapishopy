<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Encryption\Encrypter;
use LogicException;

/**
 * Cifra un atributo con la llave propia de la pasarela (config/pasarela.php),
 * no con APP_KEY. Sin llave configurada no se guarda nada: es preferible un
 * error a una credencial en claro.
 *
 * @implements CastsAttributes<string, string>
 */
class CifradoPasarela implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::cifrador()->decryptString($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : self::cifrador()->encryptString((string) $value);
    }

    private static function cifrador(): Encrypter
    {
        $llave = (string) config('pasarela.llave_cifrado');

        if (! str_starts_with($llave, 'base64:')) {
            throw new LogicException('Falta PASARELA_LLAVE_CIFRADO (base64:…): no se guardan credenciales sin cifrar.');
        }

        return new Encrypter(base64_decode(substr($llave, 7)), 'aes-256-cbc');
    }
}
