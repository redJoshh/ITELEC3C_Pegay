<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Carries the plain 6-digit login code. The database only keeps its hash.
 */
class OtpCodeMail extends Mailable
{
    use Queueable;

    public function __construct(public string $code, public int $expiresInMinutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your Pegay login code',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: "<p>Your login code is <strong>{$this->code}</strong>. It expires in {$this->expiresInMinutes} minutes.</p>",
        );
    }
}
