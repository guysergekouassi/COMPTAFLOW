<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\URL;

/**
 * Email « Mot de passe oublié », en français et aux couleurs de ComptaFlow.
 *
 * Le lien porte deux protections : le jeton du broker (haché en base, à usage
 * unique, 60 minutes) et une signature d'URL qui expire en même temps.
 */
class ReinitialisationMotDePasse extends ResetPassword
{
    public function lien(object $notifiable): string
    {
        return URL::temporarySignedRoute('password.reset', now()->addMinutes(self::dureeMinutes()), [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
    }

    public static function dureeMinutes(): int
    {
        return (int) config('auth.passwords.' . config('auth.defaults.passwords') . '.expire', 60);
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Réinitialisation de votre mot de passe ComptaFlow')
            ->view('emails.reinitialisation_mot_de_passe', [
                'user' => $notifiable,
                'lien' => $this->lien($notifiable),
                'minutes' => self::dureeMinutes(),
            ]);
    }
}
