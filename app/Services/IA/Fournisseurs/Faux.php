<?php

namespace App\Services\IA\Fournisseurs;

use App\Services\IA\ErreurIa;
use App\Services\IA\ReponseIa;

/**
 * Fournisseur simulé : rejoue des réponses écrites à l'avance et garde trace
 * de ce qu'il a reçu. Sert aux tests (aucune clé n'est nécessaire).
 */
class Faux implements Fournisseur
{
    /** @var array<int, ReponseIa|ErreurIa|callable> */
    private array $reponses;

    /** Appels reçus : ['systeme','messages','outils','options']. */
    public array $recus = [];

    public function __construct(array $reponses = [])
    {
        $this->reponses = $reponses;
    }

    public function ajouter(ReponseIa|ErreurIa|callable $reponse): self
    {
        $this->reponses[] = $reponse;
        return $this;
    }

    public function converser(string $systeme, array $messages, array $outils = [], array $options = []): ReponseIa
    {
        $this->recus[] = compact('systeme', 'messages', 'outils', 'options');

        $suivante = array_shift($this->reponses) ?? new ReponseIa('Réponse simulée.');
        if (is_callable($suivante)) {
            $suivante = $suivante($systeme, $messages, $outils, $options);
        }
        if ($suivante instanceof ErreurIa) {
            throw $suivante;
        }

        return $suivante;
    }
}
