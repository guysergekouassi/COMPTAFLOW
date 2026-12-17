<?php

namespace App\Console\Commands;

use App\Support\RapportsEnregistres;
use Illuminate\Console\Command;

/**
 * Déplace les grands livres, balances et rapports analytiques déjà générés de
 * public/<dossier> (servis sans connexion) vers storage/app/private/<dossier>,
 * d'où la route authentifiée les sert à la même adresse. À lancer une fois
 * après la mise à jour ; sans effet ensuite.
 */
class ProtegerLesRapports extends Command
{
    protected $signature = 'rapports:proteger {--simulation : Compter sans déplacer}';

    protected $description = 'Range hors de public les rapports enregistrés (grands livres, balances, analytique)';

    public function handle(): int
    {
        $total = 0;
        foreach (array_keys(RapportsEnregistres::DOSSIERS) as $dossier) {
            $source = public_path($dossier);
            if (!is_dir($source)) {
                continue;
            }
            $cible = RapportsEnregistres::dossier($dossier);
            foreach (scandir($source) as $nom) {
                $chemin = $source . DIRECTORY_SEPARATOR . $nom;
                if (str_starts_with($nom, '.') || !is_file($chemin)) {
                    continue;
                }
                $total++;
                if (!$this->option('simulation')) {
                    rename($chemin, $cible . DIRECTORY_SEPARATOR . $nom);
                }
            }
        }

        $this->info(($this->option('simulation') ? 'À déplacer : ' : 'Déplacés : ') . $total . ' fichier(s).');

        return self::SUCCESS;
    }
}
