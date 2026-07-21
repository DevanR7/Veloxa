<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\EmployeeContract;

class ContractExpirationNotification extends Mailable
{
    use Queueable, SerializesModels;

    public $contract;
    public $days;

    /**
     * Create a new message instance.
     */
    public function __construct(EmployeeContract $contract, int $days)
    {
        $this->contract = $contract;
        $this->days = $days;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Peringatan Kontrak Karyawan Akan Berakhir H-{$this->days}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.contract_expiration',
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}
