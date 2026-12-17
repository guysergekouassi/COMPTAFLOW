<?php

namespace App\Services;

use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use Carbon\Carbon;

/**
 * Le contrôle commun de toute écriture qu'on crée, modifie ou supprime.
 *
 * Quatre règles, les mêmes partout (saisie, grille, liste, API mobile, scan) :
 *
 *   1. Montants : 2 décimales au plus. Un montant comme 125 478,2365 est
 *      REFUSÉ avec un message clair, jamais arrondi en silence par la base
 *      (colonnes decimal(15,2)) : le montant enregistré doit être celui saisi.
 *   2. Équilibre : total débit = total crédit, au centime. Les montants étant
 *      vérifiés à 2 décimales, on compare des centimes entiers : aucun calcul
 *      en virgule flottante, donc aucun écart fantôme et aucune tolérance au-delà
 *      du demi-centime (l'ancienne tolérance de 0,10 laissait passer des pièces
 *      fausses de 9 centimes).
 *   3. Exercice : il doit exister, ne pas être clôturé, et la date doit tomber
 *      dans ses bornes. L'application n'a pas d'autre clôture de période que
 *      celle de l'exercice.
 *   4. Comptes de la société : voir App\Support\ReferentielSociete (validation)
 *      et les contrôles déjà présents dans chaque contrôleur.
 *
 * Chaque méthode rend null si tout va bien, sinon le message à afficher.
 */
class ControleEcriture
{
    /** Écart toléré entre débit et crédit : strictement moins d'un demi-centime. */
    public const ECART_TOLERE = 0.005;

    /** decimal(15,2) : 13 chiffres avant la virgule au plus. */
    private const CHIFFRES_ENTIERS_MAX = 13;

    /**
     * Le montant sous forme de texte décimal exact (« 125478.2365 »), ou null
     * s'il n'est pas un nombre. Aucun arrondi : un flottant reçu du JSON est
     * écrit avec sa représentation la plus courte, celle qui a été envoyée.
     */
    private static function enTexte($valeur): ?string
    {
        if ($valeur === null || $valeur === '' || $valeur === false) {
            return '0';
        }
        if (is_int($valeur)) {
            return (string) $valeur;
        }
        if (is_float($valeur)) {
            if (!is_finite($valeur)) {
                return null;
            }
            $texte = var_export($valeur, true);
            if (stripos($texte, 'e') !== false) {
                // Notation scientifique : très petit ou très grand nombre.
                $texte = rtrim(rtrim(sprintf('%.20F', $valeur), '0'), '.');
            }
            return $texte;
        }
        if (is_string($valeur)) {
            $texte = trim($valeur);
            return preg_match('/^[+-]?(\d+(\.\d*)?|\.\d+)$/', $texte) ? $texte : null;
        }

        return null;
    }

    /** Le message d'erreur d'un montant, ou null s'il est acceptable. */
    public static function erreurMontant($valeur, string $libelle = 'Le montant'): ?string
    {
        $texte = self::enTexte($valeur);
        if ($texte === null) {
            return "$libelle n'est pas un nombre valide.";
        }

        $texte = ltrim($texte, '+');
        if (str_starts_with($texte, '-')) {
            return "$libelle ne peut pas être négatif.";
        }

        [$entier, $decimales] = array_pad(explode('.', $texte, 2), 2, '');
        $decimalesUtiles = rtrim($decimales, '0');
        if (strlen($decimalesUtiles) > 2) {
            return "$libelle ($texte) comporte plus de 2 décimales. Saisissez-le au centime près : "
                . "il n'est pas arrondi automatiquement.";
        }

        if (strlen(ltrim($entier, '0')) > self::CHIFFRES_ENTIERS_MAX) {
            return "$libelle ($texte) dépasse le montant maximal accepté.";
        }

        return null;
    }

    /** Le montant en centimes entiers. À n'appeler qu'après erreurMontant(). */
    public static function centimes($valeur): int
    {
        $texte = ltrim((string) self::enTexte($valeur), '+');
        [$entier, $decimales] = array_pad(explode('.', $texte, 2), 2, '');
        $decimales = substr(str_pad(rtrim($decimales, '0'), 2, '0'), 0, 2);

        return ((int) ($entier === '' ? '0' : $entier)) * 100 + (int) $decimales;
    }

    /** Les montants de chaque ligne (tableaux ou modèles avec debit / credit). */
    public static function erreurMontants(iterable $lignes): ?string
    {
        $numero = 0;
        foreach ($lignes as $ligne) {
            $numero++;
            foreach (['debit' => 'débit', 'credit' => 'crédit'] as $champ => $sens) {
                $erreur = self::erreurMontant(data_get($ligne, $champ), "Le $sens de la ligne $numero");
                if ($erreur) {
                    return $erreur;
                }
            }
        }

        return null;
    }

    /** Débit = crédit au centime, sur l'ensemble des lignes d'une même pièce. */
    public static function erreurEquilibre(iterable $lignes, ?string $piece = null): ?string
    {
        $erreur = self::erreurMontants($lignes);
        if ($erreur) {
            return $erreur;
        }

        $debit = 0;
        $credit = 0;
        foreach ($lignes as $ligne) {
            $debit += self::centimes(data_get($ligne, 'debit'));
            $credit += self::centimes(data_get($ligne, 'credit'));
        }

        // Des centimes entiers : un écart de moins d'un demi-centime est un écart nul.
        if ($debit === $credit) {
            return null;
        }

        $nom = $piece !== null && $piece !== '' ? "La pièce $piece" : "L'écriture";

        return "$nom est déséquilibrée : débit " . self::lisible($debit)
            . ', crédit ' . self::lisible($credit)
            . ', écart ' . self::lisible(abs($debit - $credit)) . '.';
    }

    /**
     * L'exercice accepte-t-il qu'on y crée, modifie ou supprime une écriture
     * (à la date donnée, si on en donne une) ?
     */
    public static function erreurExercice(?ExerciceComptable $exercice, $date = null): ?string
    {
        if (!$exercice) {
            return "Aucun exercice comptable ouvert pour cette écriture.";
        }

        if ($exercice->cloturer) {
            return "L'exercice du " . Carbon::parse($exercice->date_debut)->format('d/m/Y')
                . ' au ' . Carbon::parse($exercice->date_fin)->format('d/m/Y')
                . " est clôturé : aucune écriture ne peut y être créée, modifiée ni supprimée.";
        }

        if ($date !== null && $date !== '') {
            try {
                $jour = Carbon::parse($date)->startOfDay();
            } catch (\Throwable $e) {
                return "La date de l'écriture est invalide.";
            }
            $debut = Carbon::parse($exercice->date_debut)->startOfDay();
            $fin = Carbon::parse($exercice->date_fin)->startOfDay();
            if ($jour->lt($debut) || $jour->gt($fin)) {
                return 'La date doit être comprise entre ' . $debut->format('d/m/Y')
                    . ' et ' . $fin->format('d/m/Y') . ', bornes de l\'exercice.';
            }
        }

        return null;
    }

    /**
     * L'exercice d'une écriture déjà enregistrée, lu sans le filtre de société
     * (l'écriture a déjà été trouvée dans la bonne société par l'appelant).
     */
    public static function exerciceDe($ecriture): ?ExerciceComptable
    {
        $id = data_get($ecriture, 'exercices_comptables_id');

        return $id
            ? ExerciceComptable::withoutGlobalScopes()
                ->where('company_id', data_get($ecriture, 'company_id'))
                ->find($id)
            : null;
    }

    /**
     * Avant de supprimer (ou modifier en masse) les écritures d'une requête :
     * aucune ne doit appartenir à un exercice clôturé.
     */
    public static function erreurExercicesDes($requete): ?string
    {
        $ids = (clone $requete)->reorder()->select('exercices_comptables_id')->distinct()
            ->pluck('exercices_comptables_id')->filter()->all();

        if ($ids === []) {
            return null;
        }

        $exercices = ExerciceComptable::withoutGlobalScopes()->whereIn('id', $ids)->get();
        foreach ($exercices as $exercice) {
            if ($erreur = self::erreurExercice($exercice)) {
                return $erreur;
            }
        }

        return null;
    }

    /**
     * Modifier UNE ligne d'une écriture déjà enregistrée (écrans de liste et de
     * plan comptable / plan tiers). La pièce entière doit rester équilibrée :
     * changer le montant d'une seule ligne d'une écriture validée la
     * déséquilibrerait ; on refuse et on renvoie vers la modification de la pièce
     * complète.
     *
     * @param  array{date?:mixed, debit?:mixed, credit?:mixed, plan_comptable_id?:mixed}  $nouvelles
     */
    public static function erreurModificationLigne(EcritureComptable $ligne, array $nouvelles): ?string
    {
        $erreur = self::erreurExercice(self::exerciceDe($ligne), $nouvelles['date'] ?? null);
        if ($erreur) {
            return $erreur;
        }

        $debit = $nouvelles['debit'] ?? 0;
        $credit = $nouvelles['credit'] ?? 0;
        if ($erreur = self::erreurMontants([['debit' => $debit, 'credit' => $credit]])) {
            return $erreur;
        }

        // Montants inchangés : l'équilibre de la pièce ne bouge pas.
        $avantDebit = self::erreurMontant($ligne->debit) ? null : self::centimes($ligne->debit);
        $avantCredit = self::erreurMontant($ligne->credit) ? null : self::centimes($ligne->credit);
        if ($avantDebit === self::centimes($debit) && $avantCredit === self::centimes($credit)) {
            return null;
        }

        $autres = EcritureComptable::withoutGlobalScopes()
            ->where('company_id', $ligne->company_id)
            ->where('n_saisie', $ligne->n_saisie)
            ->where('exercices_comptables_id', $ligne->exercices_comptables_id)
            ->whereKeyNot($ligne->getKey())
            ->get(['debit', 'credit']);

        // L'écriture de résultat (1301 / 1309) est seule sur sa ligne, par règle.
        if ($autres->isEmpty() && self::estPieceDeResultat(
            [['plan_comptable_id' => $nouvelles['plan_comptable_id'] ?? $ligne->plan_comptable_id]],
            (int) $ligne->company_id
        )) {
            return null;
        }

        $lignes = $autres->map(fn ($l) => ['debit' => $l->debit, 'credit' => $l->credit])->all();
        $lignes[] = ['debit' => $debit, 'credit' => $credit];

        $erreur = self::erreurEquilibre($lignes, (string) $ligne->n_saisie);

        return $erreur
            ? $erreur . ' Modifiez la pièce complète (toutes ses lignes ensemble) pour la garder équilibrée.'
            : null;
    }

    /**
     * L'écriture de résultat (1301 / 1309) est, par règle, une ligne seule sans
     * contrepartie : elle échappe au contrôle d'équilibre.
     */
    public static function estPieceDeResultat(iterable $lignes, int $companyId): bool
    {
        $lignes = collect($lignes);
        if ($lignes->count() !== 1) {
            return false;
        }

        $numero = PlanComptable::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey(data_get($lignes->first(), 'plan_comptable_id'))
            ->value('numero_de_compte');

        return ComptesDeResultat::estCompteDeResultat($numero);
    }

    /**
     * Après une modification groupée : chaque pièce touchée, relue en base avec
     * TOUTES ses lignes (y compris celles qui n'étaient pas dans la demande),
     * doit être équilibrée.
     */
    public static function erreurPiecesEnBase(int $companyId, $exerciceId, iterable $pieces): ?string
    {
        foreach (collect($pieces)->filter(fn ($n) => $n !== null && $n !== '')->unique() as $piece) {
            $lignes = EcritureComptable::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('exercices_comptables_id', $exerciceId)
                ->where('n_saisie', $piece)
                ->get(['debit', 'credit', 'plan_comptable_id']);

            if ($lignes->isEmpty() || self::estPieceDeResultat($lignes, $companyId)) {
                continue;
            }
            if ($erreur = self::erreurEquilibre($lignes, (string) $piece)) {
                return $erreur;
            }
        }

        return null;
    }

    /** Montant en centimes, écrit « 125 478,23 » pour un message. */
    private static function lisible(int $centimes): string
    {
        return number_format(intdiv($centimes, 100), 0, ',', ' ')
            . ',' . str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT);
    }
}
