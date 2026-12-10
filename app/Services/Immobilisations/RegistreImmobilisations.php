<?php

namespace App\Services\Immobilisations;

use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\Immobilisation;
use App\Models\PlanComptable;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Registre des immobilisations d'un exercice : fiches regroupées par compte
 * de classe 2, valeurs d'origine, amortissements (cumul début, dotation de
 * l'exercice, cumul fin), VNC, et contrôle avec les soldes comptables
 * (comptes 2x et 28x).
 */
class RegistreImmobilisations
{
    public function construire(int $companyId, ?ExerciceComptable $exercice, array $filtres = []): array
    {
        $annee = $exercice ? Carbon::parse($exercice->date_debut)->year : (int) date('Y');
        $fin   = $exercice ? Carbon::parse($exercice->date_fin)->format('Y-m-d') : date('Y-12-31');
        $debut = $exercice ? Carbon::parse($exercice->date_debut)->format('Y-m-d') : date('Y-01-01');

        $q = Immobilisation::where('company_id', $companyId)
            ->with(['compteImmobilisation', 'compteAmortissement', 'compteDotation', 'amortissements' => fn ($a) => $a->orderBy('annee')])
            ->whereDate('date_acquisition', '<=', $fin);
        if (!empty($filtres['categorie'])) {
            $q->where('categorie', $filtres['categorie']);
        }
        if (!empty($filtres['statut'])) {
            $q->where('statut', $filtres['statut']);
        }

        $lignes = $q->get()->map(fn (Immobilisation $i) => $this->ligne($i, $annee))
            ->sortBy(fn ($l) => [$l['compte'], $l['immo']->date_mise_en_service->format('Y-m-d'), $l['immo']->code]);

        $groupes = $lignes->groupBy('compte')->map(function (Collection $ls, $compte) {
            $compte = (string) $compte;
            $premier = $ls->first();

            return [
                'compte'   => $compte,
                'intitule' => $premier['immo']->compteImmobilisation->intitule ?? (BaremeAmortissement::pour($compte)['libelle'] ?? ''),
                'rubrique' => BaremeAmortissement::RUBRIQUES[substr($compte, 0, 2)] ?? 'Immobilisations',
                'lignes'   => $ls->values(),
                'totaux'   => $this->totaux($ls),
            ];
        })->values();

        return [
            'annee'     => $annee,
            'groupes'   => $groupes,
            'totaux'    => $this->totaux($lignes),
            'nb'        => $lignes->count(),
            'controle'  => $this->controle($companyId, $debut, $fin, $lignes),
            'a_immobiliser' => $this->ecrituresAImmobiliser($companyId, $exercice),
        ];
    }

    /** Valeurs d'une fiche pour l'année de l'exercice. */
    public function ligne(Immobilisation $i, int $annee): array
    {
        $plan = $i->amortissements;
        $cumulDebut = (float) $plan->where('annee', '<', $annee)->sum('dotation_annuelle');
        $ligneAnnee = $plan->firstWhere('annee', $annee);
        $dotation = $ligneAnnee ? (float) $ligneAnnee->dotation_annuelle : 0.0;
        if ($i->statut === 'cede' && $i->date_cession && $i->date_cession->year < $annee) {
            $dotation = 0.0;
        }
        $cumulFin = $cumulDebut + $dotation;
        $valeur = (float) $i->valeur_acquisition;
        $base = $valeur - (float) $i->valeur_residuelle;
        $annuite = $i->methode_amortissement === 'lineaire'
            ? ($i->duree_amortissement ? $base / $i->duree_amortissement : 0)
            : $dotation;

        return [
            'immo'           => $i,
            'annee'          => $annee,
            'compte'         => $i->compteImmobilisation->numero_de_compte ?? '2',
            'valeur'         => $valeur,
            'taux'           => (float) $i->taux_amortissement ?: ($i->duree_amortissement ? 100 / $i->duree_amortissement : 0),
            'annuite'        => round($annuite, 2),
            'cumul_debut'    => round($cumulDebut, 2),
            'dotation'       => round($dotation, 2),
            'dotation_statut'=> $ligneAnnee->statut ?? null,
            'cumul_fin'      => round($cumulFin, 2),
            'vnc'            => round($valeur - $cumulFin, 2),
            'plan'           => $plan,
            'plan_incomplet' => $plan->isEmpty() || abs((float) $plan->sum('dotation_annuelle') - $base) > 1,
        ];
    }

    private function totaux(Collection $lignes): array
    {
        return [
            'valeur'      => round($lignes->sum('valeur'), 2),
            'cumul_debut' => round($lignes->sum('cumul_debut'), 2),
            'dotation'    => round($lignes->sum('dotation'), 2),
            'dotation_comptabilisee' => round($lignes->where('dotation_statut', 'comptabilise')->sum('dotation'), 2),
            'cumul_fin'   => round($lignes->sum('cumul_fin'), 2),
            'vnc'         => round($lignes->sum('vnc'), 2),
        ];
    }

    /**
     * Tous les comptes 2x (hors 28/29) et 28x mouvementés ou portant des
     * fiches : solde comptable de l'exercice face aux montants du registre.
     */
    private function controle(int $companyId, string $debut, string $fin, Collection $lignes): array
    {
        // Solde au dernier jour de l'exercice : si l'exercice a ses à-nouveaux,
        // ses seules écritures suffisent ; sinon on cumule depuis l'origine.
        $avecANouveaux = EcritureComptable::withoutGlobalScopes()->where('company_id', $companyId)
            ->whereBetween('date', [$debut, $fin])->where('is_ran', 1)->exists();
        $depuis = $avecANouveaux ? $debut : '1900-01-01';

        $soldes = EcritureComptable::withoutGlobalScopes()
            ->join('plan_comptables as p', 'p.id', '=', 'ecriture_comptables.plan_comptable_id')
            ->where('ecriture_comptables.company_id', $companyId)
            ->where('p.numero_de_compte', 'like', '2%')
            ->where('p.numero_de_compte', 'not like', '29%')
            ->whereBetween('ecriture_comptables.date', [$depuis, $fin])
            ->where(fn ($q) => $q->whereNull('ecriture_comptables.statut')->orWhere('ecriture_comptables.statut', '!=', 'rejected'))
            ->groupBy('p.numero_de_compte', 'p.intitule')
            ->selectRaw('p.numero_de_compte as numero, p.intitule, SUM(ecriture_comptables.debit) - SUM(ecriture_comptables.credit) as solde')
            ->get()->keyBy('numero');

        $registre = [];
        foreach ($lignes as $l) {
            $i = $l['immo'];
            if ($i->statut === 'cede') {
                continue;
            }
            $c = $l['compte'];
            $registre[$c] = ($registre[$c] ?? 0) + $l['valeur'];
            $ca = $i->compteAmortissement->numero_de_compte ?? null;
            if ($ca) {
                // Seules les dotations comptabilisées figurent au compte 28x.
                $registre[$ca] = ($registre[$ca] ?? 0) + (float) $l['plan']
                    ->where('annee', '<=', $l['annee'])->where('statut', 'comptabilise')->sum('dotation_annuelle');
            }
        }

        $intitules = PlanComptable::withoutGlobalScopes()->where('company_id', $companyId)
            ->whereIn('numero_de_compte', array_keys($registre))->pluck('intitule', 'numero_de_compte');

        $numeros = collect(array_keys($registre))->merge($soldes->keys())->unique()->sort()->values();

        return $numeros->map(function ($n) use ($soldes, $registre, $intitules) {
            $amort = str_starts_with($n, '28');
            $solde = (float) ($soldes[$n]->solde ?? 0);
            $solde = $amort ? -$solde : $solde; // 28x : solde créditeur
            $reg = round($registre[$n] ?? 0, 2);

            return [
                'numero'   => $n,
                'intitule' => $soldes[$n]->intitule ?? ($intitules[$n] ?? ''),
                'type'     => $amort ? 'Amortissements' : 'Valeur brute',
                'solde'    => round($solde, 2),
                'registre' => $reg,
                'ecart'    => round($solde - $reg, 2),
            ];
        })->all();
    }

    /** Écritures de classe 2 (hors 28/29) de l'exercice non encore rattachées à une fiche. */
    private function ecrituresAImmobiliser(int $companyId, ?ExerciceComptable $exercice): Collection
    {
        $q = EcritureComptable::where('company_id', $companyId)
            ->with('planComptable')
            ->whereHas('planComptable', fn ($p) => $p->where('numero_de_compte', 'like', '2%')
                ->where('numero_de_compte', 'not like', '28%')
                ->where('numero_de_compte', 'not like', '29%')
                ->where('numero_de_compte', 'not like', '26%')
                ->where('numero_de_compte', 'not like', '27%'))
            ->where('debit', '>', 0)
            ->whereDoesntHave('immobilisation');
        if ($exercice) {
            $q->whereBetween('date', [Carbon::parse($exercice->date_debut)->format('Y-m-d'), Carbon::parse($exercice->date_fin)->format('Y-m-d')]);
        }

        return $q->orderByDesc('date')->get();
    }
}
