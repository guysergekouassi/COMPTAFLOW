<?php

namespace App\Console\Commands;

use App\Services\Abonnements\GestionAbonnements;
use Illuminate\Console\Command;

/**
 * Passe à « échu » les abonnements dont l'échéance est dépassée, et prévient
 * les clients dont l'échéance approche (notification interne et courriel).
 *
 * Le blocage lui-même est immédiat (le middleware lit la date à chaque
 * requête) ; cette tâche tient le statut à jour pour les listes et les
 * indicateurs du super admin.
 */
class VerifierEcheancesAbonnements extends Command
{
    protected $signature = 'abonnements:verifier-echeances';

    protected $description = 'Marque comme échus les abonnements dont l\'échéance est dépassée (cabinet et entreprises indépendantes).';

    public function handle(GestionAbonnements $abonnements): int
    {
        if (!GestionAbonnements::disponible()) {
            $this->warn('Tables des abonnements absentes : migration à jouer.');

            return self::SUCCESS;
        }

        $nombre = $abonnements->marquerLesEchus();
        $this->info($nombre . ' abonnement(s) passé(s) à échu.');

        $avis = $abonnements->avertirEcheancesProches();
        $this->info($avis . ' client(s) prévenu(s) d\'une échéance proche (J-15, J-7, J-3, J-1).');

        return self::SUCCESS;
    }
}
