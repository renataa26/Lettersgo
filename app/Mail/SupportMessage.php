<?php

namespace App\Mail;

use App\Models\Feedback;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Address,Content,Envelope};
use Illuminate\Mail\Mailables\Attachment;

/** Email ke pemilik situs saat pengguna mengirim pesan Dukungan/Umpan balik. Balas langsung ke pengguna lewat tombol Reply. */
class SupportMessage extends Mailable
{
    public function __construct(public Feedback $feedback)
    {
    }

    public function envelope(): Envelope
    {
        $f = $this->feedback;
        $subject = '[Lettersgo #'.$f->id.'] '.$f->type.': '.str_replace(["\r", "\n"], ' ', $f->title);

        return new Envelope(
            replyTo: $f->user?->email ? [new Address($f->user->email, $f->user->name)] : [],
            subject: mb_substr($subject, 0, 200),
        );
    }

    public function content(): Content
    {
        return new Content(text: 'emails.support');
    }

    public function attachments(): array
    {
        return $this->feedback->attachment ? [Attachment::fromStorage($this->feedback->attachment)] : [];
    }
}
