<?php

namespace App\Mail;

use App\Models\Rfq;
use App\Models\Supplier;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RfqInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly Rfq $rfq,
        public readonly Supplier $supplier,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Request for Quotation '.$this->rfq->number,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.rfq-invitation',
        );
    }
}
