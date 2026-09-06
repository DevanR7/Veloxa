<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use App\Models\SalesQuotation;

class SalesQuotationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $quotation;
    public $settings;
    protected $pdfOutput;

    public function __construct(SalesQuotation $quotation, $settings, $pdfOutput)
    {
        $this->quotation = $quotation;
        $this->settings = $settings;
        $this->pdfOutput = base64_encode($pdfOutput);
    }

    public function envelope(): Envelope
    {
        $companyName = $this->settings['company_name'] ?? 'Perusahaan';
        return new Envelope(
            subject: "[$companyName] Surat Penawaran Harga (Quotation) #{$this->quotation->quotation_number}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sales-quotation',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => base64_decode($this->pdfOutput), 'Quotation_' . str_replace('/', '_', $this->quotation->quotation_number) . '.pdf')
                    ->withMime('application/pdf'),
        ];
    }
}
