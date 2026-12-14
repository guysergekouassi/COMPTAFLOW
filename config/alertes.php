<?php

/*
|--------------------------------------------------------------------------
| Alertes de l'équipe technique
|--------------------------------------------------------------------------
|
| Erreurs serveur : chaque exception rapportée (page 500) est consignée dans
| le journal du Super Admin et envoyée par courriel aux destinataires
| ci-dessous. Une même erreur (même empreinte) n'envoie qu'un courriel par
| période ; les occurrences suivantes sont comptées et annoncées dans le
| courriel suivant. L'envoi n'a lieu que si un vrai service d'envoi est
| configuré (MAIL_MAILER autre que « log » ou « array »).
|
| .env : ALERTES_ERREURS_DESTINATAIRES="a@exemple.ci,b@exemple.ci"
|
*/

return [
    'erreurs' => [
        'actif' => (bool) env('ALERTES_ERREURS_ACTIF', true),

        'destinataires' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'ALERTES_ERREURS_DESTINATAIRES',
            'meledjeagnimel17@gmail.com,it.dcknowing@gmail.com'
        ))))),

        // Un seul courriel par erreur et par période (minutes).
        'periode_minutes' => (int) env('ALERTES_ERREURS_PERIODE_MINUTES', 10),

        // Services d'envoi qui n'envoient rien pour de vrai.
        'mailers_factices' => ['log', 'array'],
    ],

    // Contacts affichés sur les pages d'erreur et de maintenance.
    'assistance' => [
        'email' => env('ASSISTANCE_EMAIL', 'it.dcknowing@gmail.com'),
        'whatsapp' => env('ASSISTANCE_WHATSAPP', '07 67 13 19 93'),
        'whatsapp_lien' => env('ASSISTANCE_WHATSAPP_LIEN', 'https://wa.me/2250767131993'),
    ],
];
