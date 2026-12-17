<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

/** Aux super administrateurs : une inscription attend leur validation. */
class InscriptionANouvelleDemandeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $responsable,
        public string $email,
        public string $structure,
        public string $pack,
        public ?string $telephone,
        public Carbon $recueLe,
        public string $lienValidation,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nouvelle inscription à valider : ' . $this->structure);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.inscription.nouvelle_demande');
    }
}
