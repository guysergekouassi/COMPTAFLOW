<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Au client, dès le choix du pack : inscription prise en compte, en cours de validation. */
class InscriptionRecueMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $prenom,
        public string $structure,
        public string $pack,
        public string $email,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre inscription à ComptaFlow est bien prise en compte');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.inscription.recue');
    }
}
