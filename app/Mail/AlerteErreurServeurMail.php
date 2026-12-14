<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Alerte à l'équipe technique : une erreur serveur vient de se produire.
 * Envoyée tout de suite (jamais mise en file : la file peut être en panne).
 */
class AlerteErreurServeurMail extends Mailable
{
    public function __construct(public array $erreur)
    {
    }

    public function envelope(): Envelope
    {
        $court = class_basename($this->erreur['classe'] ?? 'Erreur');

        return new Envelope(
            subject: '[ComptaFlow] Erreur serveur ' . ($this->erreur['reference'] ?? '') . ' — ' . $court
                . (($this->erreur['occurrences_periode'] ?? 1) > 1 ? ' (×' . $this->erreur['occurrences_periode'] . ')' : '')
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.alerte_erreur_serveur');
    }
}
