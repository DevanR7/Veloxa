<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use App\Models\Setting;

class PaymentReceivedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;
    public $type; // 'single' atau 'bulk'
    public $companyName;
    protected $pdfOutput;

    public function __construct($payment, $type = 'single', $pdfOutput = null)
    {
        $this->payment = $payment;
        $this->type = $type;
        $this->pdfOutput = $pdfOutput ? base64_encode($pdfOutput) : null;
        $this->companyName = Setting::getValue('company_name', 'Trois Dinamika');
    }

    public function envelope(): Envelope
    {
        if ($this->type === 'single') {
            $invoiceNumber = $this->payment->invoice->invoice_number ?? '-';
            $subject = "[$this->companyName] Kuitansi Pembayaran Faktur #$invoiceNumber";
        } else {
            $paymentNumber = $this->payment->payment_number ?? '-';
            $subject = "[$this->companyName] Kuitansi Pembayaran Massal #$paymentNumber";
        }

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-received',
        );
    }

    public function attachments(): array
    {
        if ($this->pdfOutput) {
            $fileName = $this->type === 'single' ? 'Kuitansi_PAY.pdf' : 'Kuitansi_Massal.pdf';
            if ($this->type === 'single' && isset($this->payment->payment_id)) {
                $fileName = 'Kuitansi_PAY-' . str_pad($this->payment->payment_id, 5, '0', STR_PAD_LEFT) . '.pdf';
            } elseif ($this->type === 'bulk' && isset($this->payment->payment_number)) {
                $fileName = 'Kuitansi_' . $this->payment->payment_number . '.pdf';
            }
            
            return [
                Attachment::fromData(fn () => base64_decode($this->pdfOutput), $fileName)
                        ->withMime('application/pdf'),
            ];
        }

        return [];
    }
}
