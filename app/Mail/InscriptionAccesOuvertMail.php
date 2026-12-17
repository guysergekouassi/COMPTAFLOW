<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Au client, quand le super administrateur a validé son inscription. */
class InscriptionAccesOuvertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $prenom,
        public string $structure,
        public int $joursEssai,
        public string $lienConnexion,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre accès à ComptaFlow est ouvert');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.inscription.acces_ouvert');
    }
}
