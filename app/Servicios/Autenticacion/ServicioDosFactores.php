<?php

namespace App\Servicios\Autenticacion;

use App\Models\Concerns\TieneDosFactores;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Doble factor con contraseñas de un solo uso basadas en tiempo (TOTP, RFC 6238):
 * SHA-1, 6 dígitos, periodo de 30 segundos. Compatible con Google Authenticator,
 * Microsoft Authenticator, 1Password, Authy y similares.
 */
class ServicioDosFactores
{
    private const ALFABETO_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIODO = 30;

    private const DIGITOS = 6;

    /** Pasos de tolerancia hacia atrás y adelante por desfase de reloj. */
    private const VENTANA = 1;

    private const CANTIDAD_CODIGOS_RECUPERACION = 8;

    public function generarSecreto(): string
    {
        return $this->codificarBase32(random_bytes(20));
    }

    public function uriAprovisionamiento(string $secreto, string $cuenta): string
    {
        $emisor = config('app.name');
        $etiqueta = rawurlencode($emisor).':'.rawurlencode($cuenta);

        return 'otpauth://totp/'.$etiqueta.'?'.http_build_query([
            'secret' => $secreto,
            'issuer' => $emisor,
            'algorithm' => 'SHA1',
            'digits' => self::DIGITOS,
            'period' => self::PERIODO,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * El enlace de aprovisionamiento como código QR, listo para un <img>.
     *
     * Se genera aquí, en el servidor: el QR contiene la clave secreta, así que
     * nunca se pide a un servicio externo ni se arma en el navegador. Va como
     * imagen data: (no SVG en línea) para que el marcado no se imprima sin
     * escapar; la CSP ya permite data: en img-src.
     */
    public function codigoQr(string $uri): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(240, 1), new SvgImageBackEnd)))->writeString($uri);

        // Sin la declaración XML: solo el elemento <svg>.
        $svg = substr($svg, (int) strpos($svg, '<svg'));

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** El secreto agrupado de cuatro en cuatro, para escribirlo a mano. */
    public function secretoLegible(string $secreto): string
    {
        return trim(chunk_split($secreto, 4, ' '));
    }

    public function pasoActual(): int
    {
        return intdiv(Carbon::now()->getTimestamp(), self::PERIODO);
    }

    public function codigoEnPaso(string $secreto, int $paso): string
    {
        $mensaje = pack('J', $paso);
        $hash = hash_hmac('sha1', $mensaje, $this->decodificarBase32($secreto), true);
        $desplazamiento = ord($hash[19]) & 0x0F;
        $binario = ((ord($hash[$desplazamiento]) & 0x7F) << 24)
            | (ord($hash[$desplazamiento + 1]) << 16)
            | (ord($hash[$desplazamiento + 2]) << 8)
            | ord($hash[$desplazamiento + 3]);

        return str_pad((string) ($binario % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    /**
     * Devuelve el paso en el que coincidió el código, o null. Un paso igual o
     * anterior al último usado se rechaza: así un código no sirve dos veces.
     */
    public function verificarCodigo(string $secreto, string $codigo, ?int $ultimoPasoUsado = null): ?int
    {
        if (! preg_match('/^\d{6}$/', $codigo)) {
            return null;
        }

        $actual = $this->pasoActual();

        for ($desfase = -self::VENTANA; $desfase <= self::VENTANA; $desfase++) {
            $paso = $actual + $desfase;

            if ($ultimoPasoUsado !== null && $paso <= $ultimoPasoUsado) {
                continue;
            }

            if (hash_equals($this->codigoEnPaso($secreto, $paso), $codigo)) {
                return $paso;
            }
        }

        return null;
    }

    /**
     * Verifica un código TOTP o de recuperación y, si es válido, lo consume.
     *
     * @param  Model&TieneDosFactores  $usuario
     */
    public function validarYConsumir(Model $usuario, string $codigo): bool
    {
        $codigo = strtoupper(trim($codigo));

        if (preg_match('/^\d{6}$/', $codigo)) {
            $paso = $this->verificarCodigo($usuario->dos_factores_secreto, $codigo, $usuario->dos_factores_ultimo_paso);

            if ($paso === null) {
                return false;
            }

            $usuario->forceFill(['dos_factores_ultimo_paso' => $paso])->save();

            return true;
        }

        return $this->consumirCodigoRecuperacion($usuario, $codigo);
    }

    /** @return list<string> Códigos en claro, para mostrarlos una sola vez. */
    public function generarCodigosRecuperacion(): array
    {
        $codigos = [];

        for ($i = 0; $i < self::CANTIDAD_CODIGOS_RECUPERACION; $i++) {
            $aleatorio = $this->codificarBase32(random_bytes(7));
            $codigos[] = substr($aleatorio, 0, 5).'-'.substr($aleatorio, 5, 5);
        }

        return $codigos;
    }

    /** @param  list<string>  $codigos */
    public function hashesDeCodigos(array $codigos): array
    {
        return array_map(fn (string $codigo) => $this->hashCodigo($codigo), $codigos);
    }

    /** @param  Model&TieneDosFactores  $usuario */
    private function consumirCodigoRecuperacion(Model $usuario, string $codigo): bool
    {
        if (! preg_match('/^[A-Z2-7]{5}-?[A-Z2-7]{5}$/', $codigo)) {
            return false;
        }

        $buscado = $this->hashCodigo($codigo);
        $restantes = [];
        $encontrado = false;

        foreach ($usuario->dos_factores_codigos_recuperacion ?? [] as $hash) {
            if (! $encontrado && hash_equals($hash, $buscado)) {
                $encontrado = true;

                continue;
            }
            $restantes[] = $hash;
        }

        if ($encontrado) {
            $usuario->forceFill(['dos_factores_codigos_recuperacion' => $restantes])->save();
        }

        return $encontrado;
    }

    private function hashCodigo(string $codigo): string
    {
        return hash('sha256', str_replace('-', '', strtoupper($codigo)));
    }

    private function codificarBase32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $salida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $salida .= self::ALFABETO_BASE32[bindec(str_pad($grupo, 5, '0'))];
        }

        return $salida;
    }

    private function decodificarBase32(string $texto): string
    {
        $texto = strtoupper(str_replace([' ', '='], '', $texto));
        $bits = '';

        foreach (str_split($texto) as $caracter) {
            $valor = strpos(self::ALFABETO_BASE32, $caracter);
            if ($valor === false) {
                throw new InvalidArgumentException('Secreto base32 inválido.');
            }
            $bits .= str_pad(decbin($valor), 5, '0', STR_PAD_LEFT);
        }

        $bytes = '';
        foreach (str_split($bits, 8) as $octeto) {
            if (strlen($octeto) === 8) {
                $bytes .= chr(bindec($octeto));
            }
        }

        return $bytes;
    }
}
