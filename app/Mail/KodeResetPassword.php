<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

// Email kode reset password (O5). Dikirim lewat SMTP ke Mailpit (server email tiruan lokal).
class KodeResetPassword extends Mailable
{
    public function __construct(
        public string $nama,
        public string $kode,
        public int $menit,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode reset password PKE Kurir');
    }

    public function content(): Content
    {
        return new Content(text: 'emails.kode-reset');
    }
}
