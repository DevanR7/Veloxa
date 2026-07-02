<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use App\Models\Invoice;

class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public $invoice;
    public $settings;
    protected $pdfOutput;

    public function __construct(Invoice $invoice, $settings, $pdfOutput)
    {
        $this->invoice = $invoice;
        $this->settings = $settings;
        $this->pdfOutput = base64_encode($pdfOutput);
    }

    public function envelope(): Envelope
    {
        $companyName = $this->settings['company_name'] ?? 'Perusahaan';
        return new Envelope(
            subject: "[$companyName] Tagihan Invoice #{$this->invoice->invoice_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => base64_decode($this->pdfOutput), 'Invoice_' . str_replace('/', '_', $this->invoice->invoice_number) . '.pdf')
                    ->withMime('application/pdf'),
        ];
    }
}
