<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeUserMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $firstAccessUrl,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Seu acesso ao Ateliê Tech foi criado');
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.first-access',
            text: 'emails.first-access-text',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
