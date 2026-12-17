<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Avis au client d'un changement sur son abonnement ComptaFlow. */
class AvisAbonnementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $titre, public string $texte, public string $titulaire)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'ComptaFlow — ' . $this->titre);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.avis_abonnement');
    }
}
