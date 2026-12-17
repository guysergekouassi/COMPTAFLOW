<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Réponse à une demande « Mot de passe oublié » pour un compte bloqué ou
 * désactivé. La page reste neutre (elle ne dit jamais si l'adresse existe) :
 * c'est cet email, reçu par le seul titulaire, qui explique le refus.
 */
class ReinitialisationImpossible extends Notification
{
    use Queueable;

    public function __construct(public string $motif)
    {
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre demande de réinitialisation ComptaFlow')
            ->view('emails.reinitialisation_impossible', [
                'user' => $notifiable,
                'motif' => $this->motif,
            ]);
    }
}
