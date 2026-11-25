<?php

namespace App\Mail;

use App\Enums\TipoDte;
use App\Models\DocumentoFiscal;
use App\Models\Tienda;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: su factura (o nota de crédito) certificada, con el PDF adjunto. */
class DocumentoFiscalEmitido extends CorreoDeTienda
{
    public function __construct(
        Tienda $tienda,
        public readonly DocumentoFiscal $documento,
        private readonly string $pdf,
        private readonly string $nombreArchivo,
        public readonly string $enlace,
    ) {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        $tipo = $this->documento->tipo_dte === TipoDte::Ncre ? 'Nota de crédito' : 'Factura';

        return "{$tipo} de su pedido #{$this->documento->pedido->numero}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.documento-fiscal');
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->pdf, $this->nombreArchivo)->withMime('application/pdf')];
    }
}
