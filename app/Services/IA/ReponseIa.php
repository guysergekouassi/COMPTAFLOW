<?php

namespace App\Services\IA;

/**
 * Réponse d'un fournisseur, ramenée à une forme commune.
 *
 * $appels : liste de ['id' => string, 'nom' => string, 'arguments' => array, 'signature' => ?string]
 */
class ReponseIa
{
    public function __construct(
        public readonly string $texte = '',
        public readonly array $appels = [],
        public readonly int $tokensEntree = 0,
        public readonly int $tokensSortie = 0,
        public readonly ?float $cout = null,
    ) {
    }

    public function demandeDesOutils(): bool
    {
        return $this->appels !== [];
    }
}
