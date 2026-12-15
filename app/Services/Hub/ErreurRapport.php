<?php

namespace App\Services\Hub;

/**
 * Une demande de rapport que l'on refuse, avec le code HTTP à renvoyer au Hub.
 */
class ErreurRapport extends \RuntimeException
{
    public function __construct(string $message, public readonly int $statut = 422)
    {
        parent::__construct($message);
    }
}
