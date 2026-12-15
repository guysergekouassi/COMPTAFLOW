<?php

/**
 * Liaison avec le FlowHub (hub.dc-knowing.com).
 */
return [

    /*
    | Jeton que le FlowHub envoie dans l'en-tête X-Hub-Token pour lire les
    | indicateurs (/api/dashboard/*, /api/companies).
    |
    | **Aucune valeur de repli.** Il doit faire au moins 32 caractères et être
    | identique à COMPTAFLOW_HUB_TOKEN dans le .env du Hub. Sans lui, l'API Hub
    | refuse tout (voir App\Http\Middleware\VerifyHubToken).
    */
    'shared_token' => env('HUB_SHARED_TOKEN'),

];
