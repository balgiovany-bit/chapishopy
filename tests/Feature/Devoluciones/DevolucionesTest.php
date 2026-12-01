<?php

namespace Tests\Feature\Devoluciones;

use App\Enums\EstadoDevolucion;
use App\Enums\EstadoDocumentoFiscal;
use App\Enums\EstadoPedido;
use App\Enums\RegimenFiscal;
use App\Enums\TipoDte;
use App\Enums\TipoMovimientoInventario;
use App\Jobs\AnularFacturaDePedido;
use App\Models\Devolucion;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Fiscal\RenderizadorFactura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Devoluciones (fase 7). La tienda registra qué renglones y cantidades
 * vuelven y si cada uno reingresa al inventario; al aprobarla, el stock
 * marcado vuelve con su movimiento y se emite una NCRE por el monto devuelto,
 * referida a la factura original. Cancelar un pedido ya facturado también
 * emite su NCRE; si la factura aún no estaba certificada, se anula.
 */
class DevolucionesTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function item(Pedido $pedido): PedidoItem
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => PedidoItem::where('pedido_id', $pedido->id)->orderBy('id')->firstOrFail());
    }

    private function stock(PedidoItem $item): int
    {
        return $this->enTienda(Tienda::findOrFail($item->tienda_id), fn () => Variante::withTrashed()->findOrFail($item->variante_id)->stock);
    }

    /** Registra la devolución desde el panel y devuelve la creada. */
    private function registrar(Pedido $pedido, int $cantidad, bool $reingresa = true, bool $devolverEnvio = false, string $motivo = 'No era la talla')
    {
        $item = $this->item($pedido);

        return $this->actingAs($this->duenoDe(Tienda::findOrFail($pedido->tienda_id)))->post(route('panel.devoluciones.store', $pedido), [
            'motivo' => $motivo,
            'items' => [$item->id => ['cantidad' => $cantidad, 'reingresa' => $reingresa ? '1' : '0']],
            'devolver_envio' => $devolverEnvio ? '1' : '0',
        ]);
    }

    private function ultimaDevolucion(Pedido $pedido): Devolucion
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => Devolucion::where('pedido_id', $pedido->id)->latest('id')->firstOrFail());
    }

    private function aprobar(Devolucion $devolucion)
    {
        return $this->actingAs($this->duenoDe(Tienda::findOrFail($devolucion->tienda_id)))->post(route('panel.devoluciones.aprobar', $devolucion));
    }

    public function test_una_devolucion_parcial_reingresa_el_stock_marcado_y_emite_una_ncre_por_el_monto_devuelto(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $factura = $this->documentoDe($pedido);
        $item = $this->item($pedido);
        $this->assertSame('290.00', $factura->total);
        $this->assertSame(17, $this->stock($item));

        $this->registrar($pedido, 1)->assertRedirect()->assertSessionHasNoErrors();
        $devolucion = $this->ultimaDevolucion($pedido);
        $this->assertSame(EstadoDevolucion::Solicitada, $devolucion->estado);
        $this->assertSame(17, $this->stock($item), 'Registrar no mueve stock: lo mueve la aprobación.');

        $this->aprobar($devolucion)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(18, $this->stock($item));
        $this->assertSame(1, $this->item($pedido)->cantidad_devuelta);
        $this->enTienda($tienda, function () use ($item, $devolucion) {
            $movimiento = MovimientoInventario::where('variante_id', $item->variante_id)->latest('id')->first();
            $this->assertSame(TipoMovimientoInventario::Devolucion, $movimiento->tipo);
            $this->assertSame(1, $movimiento->cantidad);
            $this->assertSame(EstadoDevolucion::Aprobada, Devolucion::find($devolucion->id)->estado);
        });

        $nota = $this->notasDe($pedido)->sole();
        $this->assertSame(TipoDte::Ncre, $nota->tipo_dte);
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $nota->estado);
        $this->assertSame(['85.00', '75.89', '9.11'], [$nota->total, $nota->monto_gravable, $nota->monto_iva]);
        $this->assertSame($factura->id, $nota->documento_origen_id);
        $this->assertSame($devolucion->id, $nota->devolucion_id);
        $this->assertNull($nota->principal);
        $this->assertSame(['NCRE', 1], [$nota->serie, $nota->numero]);

        $xpath = $this->xpathDe($nota);
        $this->assertSame('NCRE', $xpath->evaluate('string(//dte:DatosGenerales/@Tipo)'));
        $this->assertSame('85.00', $xpath->evaluate('string(//dte:GranTotal)'));
        $this->assertSame($factura->uuid_autorizacion, $xpath->evaluate('string(//*[local-name()="ReferenciasNota"]/@NumeroAutorizacionDocumentoOrigen)'));
        $this->assertSame('No era la talla', $xpath->evaluate('string(//*[local-name()="ReferenciasNota"]/@MotivoAjuste)'));
        $this->assertSame(EstadoPedido::Entregado, $this->enTienda($tienda, fn () => Pedido::find($pedido->id)->estado));

        // El PDF de la nota dice qué corrige.
        $html = $this->enTienda($tienda, fn () => app(RenderizadorFactura::class)->html($nota));
        $this->assertStringContainsString('Nota de crédito', $html);
        $this->assertStringContainsString($factura->uuid_autorizacion, $html);
    }

    public function test_un_renglon_que_vuelve_danado_no_reingresa_al_inventario_pero_si_se_acredita(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $item = $this->item($pedido);

        $this->registrar($pedido, 2, reingresa: false)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();

        $this->assertSame(17, $this->stock($item));
        $this->assertSame(2, $this->item($pedido)->cantidad_devuelta);
        $this->assertSame('170.00', $this->notasDe($pedido)->sole()->total);
    }

    public function test_no_se_devuelve_mas_de_lo_que_se_vendio(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);

        $this->registrar($pedido, 4)->assertSessionHasErrors('items');

        $this->registrar($pedido, 2)->assertSessionHasNoErrors();
        $primera = $this->ultimaDevolucion($pedido);
        $this->registrar($pedido, 2)->assertSessionHasNoErrors();
        $segunda = $this->ultimaDevolucion($pedido);

        $this->aprobar($primera)->assertSessionHasNoErrors();
        // Solo queda una unidad: la segunda ya no cabe al aprobarla.
        $this->aprobar($segunda)->assertSessionHasErrors('devolucion');

        $this->assertSame(2, $this->item($pedido)->cantidad_devuelta);
        $this->assertCount(1, $this->notasDe($pedido));
        $this->assertSame(EstadoDevolucion::Solicitada, $this->enTienda($tienda, fn () => Devolucion::find($segunda->id)->estado));
    }

    public function test_devolver_todo_deja_el_pedido_devuelto_y_las_notas_suman_la_factura(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearCupon($tienda, 'UNQUETZAL', 'monto_fijo', '1.00');
        $pedido = $this->pedidoEntregado($tienda, '10.00', 3, ['cupon' => 'UNQUETZAL']);
        $factura = $this->documentoDe($pedido);
        $this->assertSame('64.00', $factura->total);

        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();
        $this->registrar($pedido, 2, devolverEnvio: true)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();

        $notas = $this->notasDe($pedido);
        // 29.00 de producto (30 − 1 de cupón): 9.67 por una unidad y el resto, 19.33, más el envío.
        $this->assertSame(['9.67', '54.33'], $notas->pluck('total')->all());
        $this->assertSame('64.00', bcadd($notas[0]->total, $notas[1]->total, 2));
        $this->assertSame(EstadoPedido::Devuelto, $this->enTienda($tienda, fn () => Pedido::find($pedido->id)->estado));

        $xpath = $this->xpathDe($notas[0]);
        $this->assertSame('10.00', $xpath->evaluate('string(//dte:Item[1]/dte:PrecioUnitario)'));
        $this->assertSame('0.33', $xpath->evaluate('string(//dte:Item[1]/dte:Descuento)'));
        $this->assertSame('9.67', $xpath->evaluate('string(//dte:Item[1]/dte:Total)'));
        $this->assertSame(2.0, $this->xpathDe($notas[1])->evaluate('count(//dte:Item)'), 'Producto y envío.');

        // El envío se devuelve una sola vez.
        $this->registrar($pedido, 0, devolverEnvio: true)->assertSessionHasErrors();
    }

    public function test_la_ncre_de_un_pequeno_contribuyente_no_desglosa_impuesto(): void
    {
        $tienda = $this->crearTiendaFacturable('artesanias', RegimenFiscal::PequenoContribuyente);
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);

        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();

        $nota = $this->notasDe($pedido)->sole();
        $this->assertSame(['85.00', '85.00', '0.00'], [$nota->total, $nota->monto_gravable, $nota->monto_iva]);
        $xpath = $this->xpathDe($nota);
        $this->assertSame('PEQ', $xpath->evaluate('string(//dte:Emisor/@AfiliacionIVA)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//dte:Impuestos)'));
    }

    public function test_una_devolucion_se_aprueba_una_sola_vez(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $devolucion = $this->ultimaDevolucion($pedido);

        $this->aprobar($devolucion)->assertSessionHasNoErrors();
        $this->aprobar($devolucion)->assertSessionHasErrors('devolucion');

        $this->assertSame(1, $this->item($pedido)->cantidad_devuelta);
        $this->assertCount(1, $this->notasDe($pedido));
    }

    public function test_rechazar_no_mueve_stock_ni_emite_nada(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $item = $this->item($pedido);
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $devolucion = $this->ultimaDevolucion($pedido);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.devoluciones.rechazar', $devolucion))->assertSessionHasNoErrors();

        $this->assertSame(EstadoDevolucion::Rechazada, $this->ultimaDevolucion($pedido)->estado);
        $this->assertSame(17, $this->stock($item));
        $this->assertSame(0, $this->item($pedido)->cantidad_devuelta);
        $this->assertCount(0, $this->notasDe($pedido));
        $this->aprobar($devolucion)->assertSessionHasErrors('devolucion');
    }

    public function test_el_reembolso_se_registra_y_completa_la_devolucion(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $devolucion = $this->ultimaDevolucion($pedido);
        $dueno = $this->duenoDe($tienda);

        // Antes de aprobarla no hay reembolso que registrar.
        $this->actingAs($dueno)->post(route('panel.devoluciones.reembolso', $devolucion), ['metodo_reembolso' => 'transferencia', 'monto_reembolsado' => '85.00'])
            ->assertSessionHasErrors('devolucion');
        $this->aprobar($devolucion)->assertSessionHasNoErrors();
        $this->actingAs($dueno)->post(route('panel.devoluciones.reembolso', $devolucion), ['metodo_reembolso' => 'transferencia', 'monto_reembolsado' => '85.01'])
            ->assertSessionHasErrors('monto_reembolsado');
        $this->actingAs($dueno)->post(route('panel.devoluciones.reembolso', $devolucion), ['metodo_reembolso' => 'transferencia', 'monto_reembolsado' => '85.00'])
            ->assertSessionHasNoErrors();

        $actual = $this->ultimaDevolucion($pedido);
        $this->assertSame(EstadoDevolucion::Completada, $actual->estado);
        $this->assertSame('85.00', $actual->monto_reembolsado);
        $this->assertSame('transferencia', $actual->metodo_reembolso->value);
    }

    public function test_solo_se_devuelve_un_pedido_entregado(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda, '85.00', 3);

        $this->registrar($pedido, 1)->assertSessionHasErrors('devolucion');
        $this->assertSame(0, $this->enTienda($tienda, fn () => Devolucion::count()));
    }

    public function test_cancelar_un_pedido_facturado_emite_una_ncre_por_el_total(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda, '85.00', 2);
        $factura = $this->documentoDe($pedido);

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO', 'nota' => 'El cliente desistió'])
            ->assertSessionHasNoErrors();
        (new AnularFacturaDePedido($tienda->id, $pedido->id))->handle();

        $nota = $this->notasDe($pedido)->sole();
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $nota->estado);
        $this->assertSame($factura->total, $nota->total);
        $this->assertSame($factura->monto_iva, $nota->monto_iva);
        $this->assertSame($factura->id, $nota->documento_origen_id);
        $this->assertNull($nota->devolucion_id);
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $this->documentoDe($pedido)->estado, 'La factura certificada no se edita: la corrige la nota.');
    }

    public function test_cancelar_antes_de_certificar_anula_el_documento_sin_emitir_nota(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua', atributos: ['nit' => null]);
        $pedido = $this->pedidoPagado($tienda, '85.00', 2);
        $this->assertSame(EstadoDocumentoFiscal::Error, $this->documentoDe($pedido)->estado);

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoDocumentoFiscal::Anulado, $this->documentoDe($pedido)->estado);
        $this->assertCount(0, $this->notasDe($pedido));

        // Aunque después la tienda complete el NIT, un documento anulado no se certifica.
        $tienda->forceFill(['nit' => $this->nitValido()])->save();
        $this->actingAs($this->duenoDe($tienda))->post(route('panel.documentos.reintentar', $this->documentoDe($pedido)))->assertRedirect();
        $this->assertSame(EstadoDocumentoFiscal::Anulado, $this->documentoDe($pedido)->estado);
    }

    public function test_la_ncre_emitida_desde_el_tercer_mes_lleva_la_frase_9_22(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);

        // Se mueve la fecha de la factura y no el reloj: adelantar meses vencería la suscripción de la tienda.
        // En hora de Guatemala, como la regla: en UTC, el último día del mes después de las 18:00 ya es el mes siguiente.
        $factura = $this->documentoDe($pedido);
        $this->enTienda($tienda, fn () => $factura->forceFill(['created_at' => now('America/Guatemala')->subMonthsNoOverflow(2)->setDay(15)])->save());
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();

        $this->enTienda($tienda, fn () => $factura->forceFill(['created_at' => now('America/Guatemala')->subMonthsNoOverflow(3)->setDay(15)])->save());
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();

        [$antes, $despues] = $this->notasDe($pedido)->all();
        $this->assertSame(0.0, $this->xpathDe($antes)->evaluate('count(//dte:Frase[@TipoFrase="9"][@CodigoEscenario="22"])'));
        $this->assertSame(1.0, $this->xpathDe($despues)->evaluate('count(//dte:Frase[@TipoFrase="9"][@CodigoEscenario="22"])'));
    }

    public function test_el_comprador_descarga_su_nota_de_credito(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $this->registrar($pedido, 1)->assertSessionHasNoErrors();
        $this->aprobar($this->ultimaDevolucion($pedido))->assertSessionHasNoErrors();
        $nota = $this->notasDe($pedido)->sole();

        $pagina = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
        $this->get($pagina)->assertOk()->assertSee('Nota de crédito');

        $url = URL::temporarySignedRoute('vitrina.pedido.nota', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero, 'documento' => $nota->id]);
        $this->assertStringStartsWith('%PDF', $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent());

        // La factura principal no se pide por esta ruta, ni una nota de otro pedido.
        $factura = $this->documentoDe($pedido);
        $this->get(URL::temporarySignedRoute('vitrina.pedido.nota', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero, 'documento' => $factura->id]))->assertNotFound();
    }
}
