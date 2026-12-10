<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ReponseIa;

/**
 * Un fournisseur de modèles, derrière une interface unique.
 *
 * Messages (forme interne, indépendante du fournisseur) :
 *   ['role' => 'user',      'texte' => string, 'pieces' => [['mime','base64','nom'], ...]]
 *   ['role' => 'assistant', 'texte' => string, 'appels' => [['id','nom','arguments','signature'?], ...]]
 *   ['role' => 'outil',     'id' => string, 'nom' => string, 'resultat' => string (JSON)]
 *
 * Outils : [['nom' => string, 'description' => string, 'parametres' => schéma JSON (objet)], ...]
 *
 * Options : temperature, max_tokens, json (réponse JSON attendue).
 */
interface Fournisseur
{
    /** @throws \App\Services\IA\ErreurIa */
    public function converser(string $systeme, array $messages, array $outils = [], array $options = []): ReponseIa;
}
