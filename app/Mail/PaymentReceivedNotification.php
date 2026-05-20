<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\Setting;

class PaymentReceivedNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $payment;
    public $type; // 'single' atau 'bulk'
    public $companyName;

    public function __construct($payment, $type = 'single')
    {
        $this->payment = $payment;
        $this->type = $type;
        $this->companyName = Setting::getValue('company_name', 'Trois Dinamika');
    }

    public function envelope(): Envelope
    {
        if ($this->type === 'single') {
            $invoiceNumber = $this->payment->salesInvoice->invoice_number ?? '-';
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
}