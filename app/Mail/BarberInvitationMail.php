<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BarberInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $name,
        public readonly string $inviteUrl,
        public readonly string $expiresAt,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Undangan bergabung sebagai barber',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.barber-invitation',
            with: [
                'name' => $this->name,
                'inviteUrl' => $this->inviteUrl,
                'expiresAt' => $this->expiresAt,
            ],
        );
    }
}
