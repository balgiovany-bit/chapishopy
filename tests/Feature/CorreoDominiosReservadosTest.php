<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Tests\TestCase;

/**
 * Las cuentas de ejemplo usan dominios que no existen (.test, example.org).
 * Con Gmail real, cada correo a ellas rebota a la bandeja de la plataforma.
 */
class CorreoDominiosReservadosTest extends TestCase
{
    /** @return list<SentMessage> */
    private function enviados(): array
    {
        return Mail::mailer('array')->getSymfonyTransport()->messages()->all();
    }

    private function enviar(array $para, array $copia = []): void
    {
        Mail::mailer('array')->raw('Hola', function ($mensaje) use ($para, $copia) {
            $mensaje->to($para)->subject('Prueba');
            if ($copia !== []) {
                $mensaje->bcc($copia);
            }
        });
    }

    public function test_no_envia_a_dominios_reservados(): void
    {
        foreach (['dueno@cafe-antigua.test', 'mramos@example.org', 'ana@example.com', 'x@algo.invalid', 'y@equipo.localhost', 'z@sub.example'] as $correo) {
            $this->enviar([$correo]);
        }

        $this->assertCount(0, $this->enviados());
    }

    public function test_envia_a_dominios_reales(): void
    {
        $this->enviar(['comprador@gmail.com']);

        $this->assertCount(1, $this->enviados());
    }

    public function test_quita_solo_los_reservados_de_un_envio_mixto(): void
    {
        $this->enviar(['comprador@gmail.com', 'dueno@textiles-xela.test'], ['copia@example.net', 'contador@empresa.com.gt']);

        [$enviado] = $this->enviados();
        $destinos = array_map(fn (Address $direccion) => $direccion->getAddress(), $enviado->getEnvelope()->getRecipients());
        $this->assertSame(['comprador@gmail.com', 'contador@empresa.com.gt'], $destinos);
    }

    public function test_un_dominio_que_solo_se_parece_si_se_envia(): void
    {
        $this->enviar(['ventas@mitest.com', 'info@example.com.gt']);

        $this->assertCount(1, $this->enviados());
        $this->assertCount(2, $this->enviados()[0]->getEnvelope()->getRecipients());
    }
}
