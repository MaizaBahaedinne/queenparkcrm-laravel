<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail écrit à la main (page E-mails), aux couleurs de Queen Park, avec la signature des réglages. */
class MessageLibre extends Mailable
{
    /** @param array{adresse: string, nom: string, signature: string} $reglages */
    public function __construct(public string $sujet, public string $texte, public array $reglages) {}

    public function envelope(): Envelope
    {
        $de = new Address($this->reglages['adresse'], $this->reglages['nom'] ?: 'Queen Park');

        return new Envelope(from: $de, replyTo: [$de], subject: $this->sujet);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.message-libre',
            text: 'emails.message-libre-texte',
            with: ['texte' => $this->texte, 'signature' => (string) ($this->reglages['signature'] ?? '')],
        );
    }
}
