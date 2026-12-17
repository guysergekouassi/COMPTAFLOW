<?php

namespace App\Services;

use App\Models\ExerciceComptable;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indicateurs des tableaux de bord (personnel et administrateur).
 *
 * Toutes les requêtes restent portables MySQL / SQLite : aucun MONTH(),
 * YEAR() ou SUBSTRING() propre à un moteur, seulement SUBSTR() et LIKE.
 * Seules les écritures validées (statut « approved ») sont comptées.
 */
class TableauDeBordService
{
    /** Libellés des postes de charges (deux premiers chiffres SYSCOHADA). */
    public const POSTES_CHARGES = [
        '60' => 'Achats et variations de stocks',
        '61' => 'Transports',
        '62' => 'Services extérieurs A',
        '63' => 'Services extérieurs B',
        '64' => 'Impôts et taxes',
        '65' => 'Autres charges',
        '66' => 'Charges de personnel',
        '67' => 'Frais financiers',
        '68' => 'Dotations aux amortissements',
        '69' => 'Dotations aux provisions',
    ];

    public function calculer(int $companyId, ?ExerciceComptable $exercice, ?int $userId = null): array
    {
        $precedent = $exercice ? $this->exercicePrecedent($companyId, $exercice) : null;

        $n = $this->indicateurs($companyId, $exercice);
        $n1 = $precedent ? $this->indicateurs($companyId, $precedent) : null;

        return [
            'exercice' => $exercice,
            'precedent' => $precedent,
            'kpi' => $n,
            'kpiN1' => $n1,
            'comparatif' => $this->comparatif($n, $n1),
            'mensuel' => $this->mensuel($companyId, $exercice),
            'postesCharges' => $this->postesCharges($companyId, $exercice),
            'analytique' => $this->analytique($companyId, $exercice),
            'activite' => $this->activite($companyId, $exercice, $userId),
            'alertes' => $this->alertes($companyId, $exercice, $n),
        ];
    }

    public function exercicePrecedent(int $companyId, ExerciceComptable $exercice): ?ExerciceComptable
    {
        return ExerciceComptable::where('company_id', $companyId)
            ->where('date_fin', '<', $exercice->date_debut)
            ->orderByDesc('date_fin')
            ->first();
    }

    private function base(int $companyId, ?ExerciceComptable $exercice)
    {
        return DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.statut', 'approved')
            ->when($exercice, fn ($q) => $q->where('e.exercices_comptables_id', $exercice->id))
            ->when(!$exercice, fn ($q) => $q->whereRaw('1 = 0'));
    }

    /** Somme débit − crédit des comptes commençant par l'un des préfixes. */
    private function solde(int $companyId, ?ExerciceComptable $exercice, array $prefixes): float
    {
        $q = $this->base($companyId, $exercice)->where(function ($w) use ($prefixes) {
            foreach ($prefixes as $p) {
                $w->orWhere('p.numero_de_compte', 'like', $p . '%');
            }
        });

        return (float) $q->sum(DB::raw('e.debit - e.credit'));
    }

    /** Soldes par compte pour séparer les comptes débiteurs des créditeurs (tiers). */
    private function soldesParCompte(int $companyId, ?ExerciceComptable $exercice, array $prefixes)
    {
        return $this->base($companyId, $exercice)
            ->where(function ($w) use ($prefixes) {
                foreach ($prefixes as $p) {
                    $w->orWhere('p.numero_de_compte', 'like', $p . '%');
                }
            })
            ->groupBy('e.plan_comptable_id', 'e.plan_tiers_id')
            ->selectRaw('SUM(e.debit) - SUM(e.credit) as solde')
            ->pluck('solde')
            ->map(fn ($v) => (float) $v);
    }

    public function indicateurs(int $companyId, ?ExerciceComptable $exercice): array
    {
        $ca = -$this->solde($companyId, $exercice, ['70']);
        $produits = -$this->solde($companyId, $exercice, ['7', '82', '84', '86', '88']);
        $charges = $this->solde($companyId, $exercice, ['6', '81', '83', '85', '87', '89']);
        $resultat = $produits - $charges;

        $achatsMarchandises = $this->solde($companyId, $exercice, ['601', '6031']);
        $ventesMarchandises = -$this->solde($companyId, $exercice, ['701']);
        $personnel = $this->solde($companyId, $exercice, ['66']);

        // Valeur ajoutée et EBE simplifiés (SYSCOHADA : XC et XD).
        $produitsExploitation = -$this->solde($companyId, $exercice, ['70', '71', '72', '73', '75']);
        $consommations = $this->solde($companyId, $exercice, ['60', '61', '62', '63', '64', '65']);
        $valeurAjoutee = $produitsExploitation - $consommations;
        $ebe = $valeurAjoutee - $personnel;

        $tresorerie = $this->solde($companyId, $exercice, ['5']);

        $clients = $this->soldesParCompte($companyId, $exercice, ['41']);
        $fournisseurs = $this->soldesParCompte($companyId, $exercice, ['40']);
        $fiscalSocial = $this->soldesParCompte($companyId, $exercice, ['42', '43', '44']);

        return [
            'ca' => $ca,
            'produits' => $produits,
            'charges' => $charges,
            'resultat' => $resultat,
            'marge_nette' => $ca != 0.0 ? round($resultat / $ca * 100, 1) : null,
            'marge_commerciale' => $ventesMarchandises - $achatsMarchandises,
            'valeur_ajoutee' => $valeurAjoutee,
            'ebe' => $ebe,
            'personnel' => $personnel,
            'poids_personnel' => $ca != 0.0 ? round($personnel / $ca * 100, 1) : null,
            'tresorerie' => $tresorerie,
            'creances' => $clients->filter(fn ($v) => $v > 0)->sum(),
            'dettes_fournisseurs' => -$fournisseurs->filter(fn ($v) => $v < 0)->sum(),
            'dettes_fiscales' => -$fiscalSocial->filter(fn ($v) => $v < 0)->sum(),
        ];
    }

    private function comparatif(array $n, ?array $n1): array
    {
        $lignes = [
            'ca' => "Chiffre d'affaires",
            'produits' => 'Total des produits',
            'charges' => 'Total des charges',
            'valeur_ajoutee' => 'Valeur ajoutée',
            'ebe' => "Excédent brut d'exploitation",
            'resultat' => 'Résultat net',
            'tresorerie' => 'Trésorerie nette',
            'creances' => 'Créances clients',
            'dettes_fournisseurs' => 'Dettes fournisseurs',
        ];

        $out = [];
        foreach ($lignes as $cle => $libelle) {
            $vn = $n[$cle];
            $vn1 = $n1[$cle] ?? null;
            $out[] = [
                'cle' => $cle,
                'libelle' => $libelle,
                'n' => $vn,
                'n1' => $vn1,
                'ecart' => $vn1 === null ? null : $vn - $vn1,
                'variation' => ($vn1 === null || $vn1 == 0.0) ? null : round(($vn - $vn1) / abs($vn1) * 100, 1),
                // Une hausse des charges ou des dettes n'est pas une bonne nouvelle.
                'inverse' => in_array($cle, ['charges', 'dettes_fournisseurs'], true),
            ];
        }

        return $out;
    }

    /** Mois de l'exercice (clé AAAA-MM) avec CA, charges et résultat. */
    public function mensuel(int $companyId, ?ExerciceComptable $exercice): array
    {
        if (!$exercice) {
            return [];
        }

        $mois = [];
        $c = Carbon::parse($exercice->date_debut)->startOfMonth();
        $fin = Carbon::parse($exercice->date_fin)->startOfMonth();
        while ($c->lte($fin) && count($mois) < 24) {
            $mois[$c->format('Y-m')] = [
                'cle' => $c->format('Y-m'),
                'libelle' => ucfirst($c->locale('fr')->translatedFormat('M')),
                'ca' => 0.0, 'produits' => 0.0, 'charges' => 0.0, 'resultat' => 0.0,
            ];
            $c->addMonth();
        }

        $lignes = $this->base($companyId, $exercice)
            ->selectRaw("SUBSTR(e.date, 1, 7) as mois, SUBSTR(p.numero_de_compte, 1, 2) as rac, SUM(e.debit) - SUM(e.credit) as solde")
            ->where(function ($w) {
                $w->where('p.numero_de_compte', 'like', '6%')
                    ->orWhere('p.numero_de_compte', 'like', '7%')
                    ->orWhere('p.numero_de_compte', 'like', '8%');
            })
            ->groupByRaw('SUBSTR(e.date, 1, 7), SUBSTR(p.numero_de_compte, 1, 2)')
            ->get();

        foreach ($lignes as $l) {
            if (!isset($mois[$l->mois])) {
                continue;
            }
            $s = (float) $l->solde;
            $rac = (string) $l->rac;
            $estProduit = $rac[0] === '7' || in_array($rac, ['82', '84', '86', '88'], true);
            if ($estProduit) {
                $mois[$l->mois]['produits'] += -$s;
                if ($rac === '70') {
                    $mois[$l->mois]['ca'] += -$s;
                }
            } elseif ($rac[0] === '6' || in_array($rac, ['81', '83', '85', '87', '89'], true)) {
                $mois[$l->mois]['charges'] += $s;
            }
        }

        foreach ($mois as &$m) {
            $m['resultat'] = $m['produits'] - $m['charges'];
        }

        return array_values($mois);
    }

    public function postesCharges(int $companyId, ?ExerciceComptable $exercice): array
    {
        $lignes = $this->base($companyId, $exercice)
            ->where('p.numero_de_compte', 'like', '6%')
            ->selectRaw('SUBSTR(p.numero_de_compte, 1, 2) as rac, SUM(e.debit) - SUM(e.credit) as solde')
            ->groupByRaw('SUBSTR(p.numero_de_compte, 1, 2)')
            ->get();

        $total = max(0.0, (float) $lignes->sum(fn ($l) => max(0, (float) $l->solde)));

        return $lignes
            ->map(fn ($l) => [
                'rac' => $l->rac,
                'libelle' => self::POSTES_CHARGES[$l->rac] ?? ('Comptes ' . $l->rac),
                'montant' => (float) $l->solde,
                'part' => $total > 0 ? round(max(0, (float) $l->solde) / $total * 100, 1) : 0,
            ])
            ->filter(fn ($l) => $l['montant'] > 0)
            ->sortByDesc('montant')
            ->values()
            ->all();
    }

    /**
     * Contribution de chaque section de l'axe principal :
     * produits ventilés − charges ventilées.
     */
    public function analytique(int $companyId, ?ExerciceComptable $exercice): array
    {
        if (!$exercice || !Schema::hasTable('ventilations_analytiques') || !Schema::hasTable('axes_analytiques')) {
            return ['axe' => null, 'sections' => []];
        }

        $lignes = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'e.id', '=', 'v.ecriture_id')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->join('sections_analytiques as s', 's.id', '=', 'v.section_id')
            ->join('axes_analytiques as a', 'a.id', '=', 's.axe_id')
            ->where('e.company_id', $companyId)
            ->where('e.statut', 'approved')
            ->where('e.exercices_comptables_id', $exercice->id)
            ->whereNull('s.deleted_at')
            ->whereNull('a.deleted_at')
            ->selectRaw("a.id as axe_id, a.libelle as axe, s.id as section_id, s.code, s.libelle,
                SUM(CASE WHEN p.numero_de_compte LIKE '7%' THEN (CASE WHEN e.debit <> 0 THEN -v.montant ELSE v.montant END) ELSE 0 END) as produits,
                SUM(CASE WHEN p.numero_de_compte LIKE '6%' THEN (CASE WHEN e.debit <> 0 THEN v.montant ELSE -v.montant END) ELSE 0 END) as charges")
            ->groupBy('a.id', 'a.libelle', 's.id', 's.code', 's.libelle')
            ->get();

        if ($lignes->isEmpty()) {
            return ['axe' => null, 'sections' => []];
        }

        // Axe principal : celui qui porte le plus de montants ventilés.
        $axeId = $lignes->groupBy('axe_id')
            ->map(fn ($g) => $g->sum(fn ($l) => abs((float) $l->produits) + abs((float) $l->charges)))
            ->sortDesc()
            ->keys()
            ->first();

        $sections = $lignes->where('axe_id', $axeId)
            ->map(fn ($l) => [
                'code' => $l->code,
                'libelle' => $l->libelle,
                'produits' => (float) $l->produits,
                'charges' => (float) $l->charges,
                'marge' => (float) $l->produits - (float) $l->charges,
            ])
            ->sortByDesc('marge')
            ->values()
            ->all();

        return [
            'axe' => $lignes->firstWhere('axe_id', $axeId)->axe,
            'sections' => $sections,
        ];
    }

    private function activite(int $companyId, ?ExerciceComptable $exercice, ?int $userId): array
    {
        $q = DB::table('ecriture_comptables')
            ->where('company_id', $companyId)
            ->when($exercice, fn ($w) => $w->where('exercices_comptables_id', $exercice->id))
            ->when($userId, fn ($w) => $w->where('user_id', $userId));

        $pieces = (clone $q)->distinct()->count('n_saisie');
        $lignes = (clone $q)->count();
        $attente = (clone $q)->where('statut', '!=', 'approved')->distinct()->count('n_saisie');
        $sansPiece = (clone $q)->where(fn ($w) => $w->whereNull('piece_justificatif')->orWhere('piece_justificatif', ''))
            ->distinct()->count('n_saisie');
        $derniere = (clone $q)->max('date');

        $parUtilisateur = [];
        if (!$userId) {
            $parUtilisateur = DB::table('ecriture_comptables as e')
                // Jointure externe : les saisies d'un utilisateur supprimé (auteur nul) comptent aussi.
                ->leftJoin('users as u', 'u.id', '=', 'e.user_id')
                ->where('e.company_id', $companyId)
                ->when($exercice, fn ($w) => $w->where('e.exercices_comptables_id', $exercice->id))
                ->groupBy('u.id', 'u.name')
                ->selectRaw("u.id, COALESCE(u.name, 'Utilisateur supprimé') as name, COUNT(DISTINCT e.n_saisie) as pieces, COUNT(*) as lignes, MAX(e.date) as derniere")
                ->orderByDesc('pieces')
                ->limit(6)
                ->get()
                ->all();
        }

        return [
            'pieces' => $pieces,
            'lignes' => $lignes,
            'attente' => $attente,
            'sans_piece' => $sansPiece,
            'derniere' => $derniere,
            'par_utilisateur' => $parUtilisateur,
        ];
    }

    private function alertes(int $companyId, ?ExerciceComptable $exercice, array $kpi): array
    {
        $alertes = [];
        if (!$exercice) {
            return [['niveau' => 'haut', 'texte' => "Aucun exercice actif : créez ou sélectionnez un exercice."]];
        }

        $fin = Carbon::parse($exercice->date_fin);
        $jours = (int) Carbon::now()->startOfDay()->diffInDays($fin, false);
        if ($jours >= 0 && $jours <= 45) {
            $alertes[] = ['niveau' => $jours <= 10 ? 'haut' : 'moyen', 'texte' => "L'exercice se termine dans {$jours} jour(s)."];
        }
        if ($kpi['tresorerie'] < 0) {
            $alertes[] = ['niveau' => 'haut', 'texte' => 'La trésorerie nette est négative.'];
        }
        if ($kpi['resultat'] < 0 && $kpi['produits'] > 0) {
            $alertes[] = ['niveau' => 'moyen', 'texte' => "L'exercice est déficitaire à ce jour."];
        }

        // Comptes de trésorerie créditeurs (découvert).
        $decouverts = $this->soldesParCompte($companyId, $exercice, ['52', '57'])->filter(fn ($v) => $v < 0)->count();
        if ($decouverts > 0) {
            $alertes[] = ['niveau' => 'haut', 'texte' => "{$decouverts} compte(s) de banque ou de caisse en solde créditeur."];
        }

        return $alertes;
    }
}
