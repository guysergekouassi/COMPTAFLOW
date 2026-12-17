<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/** Au client, après une inscription par Google : compte ouvert, essai gratuit en cours. */
class InscriptionConfirmeeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $prenom,
        public string $structure,
        public string $pack,
        public string $email,
        public int $joursEssai,
        public ?Carbon $finEssai,
        public string $lienConnexion,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Bienvenue sur ComptaFlow : votre inscription est confirmée');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.inscription.confirmee');
    }
}
