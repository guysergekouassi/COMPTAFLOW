<?php

namespace App\Services;

use App\Models\PlanComptable;

/**
 * Plan comptable SYSCOHADA de référence.
 *
 * Une seule source : config/syscohada_complet.php, versionné dans le dépôt.
 * L'ancien bouton « plan par défaut » lisait storage/app/sous_compte.json,
 * exclu de Git : un serveur installé par git pull ne l'avait jamais
 * (« Fichier de plan comptable introuvable »).
 *
 * Le chargement complète le plan du dossier : un compte déjà présent n'est
 * ni écrasé ni dupliqué.
 */
class PlanSyscohada
{
    /** @return array<string, string> numéro => intitulé, triés par numéro */
    public static function referentiel(): array
    {
        $comptes = require config_path('syscohada_complet.php');

        if (!is_array($comptes)) {
            return [];
        }

        ksort($comptes);

        return $comptes;
    }

    /**
     * Ajoute au dossier les comptes du référentiel qui lui manquent.
     *
     * @param int|null $longueur longueur des numéros (complétés à droite par des
     *                           zéros) ; null garde la longueur du référentiel.
     * @return int nombre de comptes ajoutés
     */
    public static function completer(int $companyId, int $userId, ?int $longueur = null): int
    {
        $existants = array_fill_keys(
            PlanComptable::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->pluck('numero_de_compte')
                ->map(fn ($n) => (string) $n)
                ->all(),
            true
        );

        $ajoutes = 0;
        foreach (self::referentiel() as $prefixe => $intitule) {
            $prefixe = (string) $prefixe;
            if ($longueur !== null && strlen($prefixe) > $longueur) {
                continue;
            }
            $numero = $longueur !== null ? str_pad($prefixe, $longueur, '0', STR_PAD_RIGHT) : $prefixe;

            if (isset($existants[$numero])) {
                continue;
            }

            $classe = (int) substr($prefixe, 0, 1);
            PlanComptable::create([
                'numero_de_compte' => $numero,
                'intitule' => mb_strtoupper($intitule),
                'type_de_compte' => in_array($classe, [1, 2, 3, 4, 5, 9]) ? 'Bilan' : 'Compte de résultat',
                'classe' => $classe,
                'user_id' => $userId,
                'company_id' => $companyId,
                'adding_strategy' => 'auto',
            ]);
            $existants[$numero] = true;
            $ajoutes++;
        }

        return $ajoutes;
    }
}
