<?php

namespace App\Services\Rapprochement;

use App\Models\CodeJournal;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\LigneReleveBancaire;
use App\Models\PlanComptable;
use App\Models\PointageRapprochement;
use App\Models\RapprochementBancaire;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rapprochement bancaire : banque = journal de trésorerie de l'entreprise,
 * comptabilité = écritures du compte 52x de ce journal sur la période.
 */
class RapprochementBancaireService
{
    public function __construct(private RapprochementMatcher $matcher) {}

    /**
     * Journaux de banque de l'entreprise, avec leur compte de trésorerie.
     *
     * @return Collection<int, array{journal: CodeJournal, compte: PlanComptable}>
     */
    public function journauxBanque(int $companyId): Collection
    {
        return CodeJournal::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->orderBy('code_journal')
            ->get()
            ->map(fn (CodeJournal $j) => ['journal' => $j, 'compte' => $this->compteBanque($j)])
            ->filter(function ($x) {
                if (!$x['compte']) {
                    return false;
                }
                $numero = (string) $x['compte']->numero_de_compte;
                $type   = \Illuminate\Support\Str::ascii(mb_strtolower((string) $x['journal']->type));
                if (str_starts_with($numero, '57')) {
                    return false; // caisse : pas de relevé bancaire
                }

                return str_starts_with($numero, '52')
                    || (str_starts_with($numero, '5') && in_array($type, ['tresorerie', 'banque'], true));
            })
            ->values();
    }

    public function compteBanque(CodeJournal $journal): ?PlanComptable
    {
        $q = PlanComptable::withoutGlobalScopes()->where('company_id', $journal->company_id);
        if ($journal->compte_de_tresorerie) {
            $compte = (clone $q)->where('id', $journal->compte_de_tresorerie)->first();
            if ($compte) {
                return $compte;
            }
        }
        if ($journal->compte_de_contrepartie) {
            return (clone $q)->where('numero_de_compte', $journal->compte_de_contrepartie)->first();
        }

        return null;
    }

    /** Journal de banque de l'entreprise, ou null s'il n'en est pas un. */
    public function journalBanque(int $companyId, int $journalId): ?array
    {
        return $this->journauxBanque($companyId)->first(fn ($x) => (int) $x['journal']->id === $journalId);
    }

    /** Exercice sélectionné dans l'application (sinon l'exercice actif). */
    public function exerciceCourant(int $companyId): ?ExerciceComptable
    {
        foreach ([session('current_exercice_id'), session('exercice_actif_id')] as $id) {
            if ($id) {
                $e = ExerciceComptable::withoutGlobalScopes()->where('company_id', $companyId)->find($id);
                if ($e) {
                    return $e;
                }
            }
        }

        return ExerciceComptable::withoutGlobalScopes()->where('company_id', $companyId)
            ->orderByDesc('is_active')->orderByDesc('date_debut')->first();
    }

    private function requeteEcritures(RapprochementBancaire $r, PlanComptable $compte)
    {
        return EcritureComptable::withoutGlobalScopes()
            ->where('company_id', $r->company_id)
            ->where('plan_comptable_id', $compte->id)
            ->where(fn ($q) => $q->whereNull('statut')->orWhere('statut', '!=', 'rejected'));
    }

    /**
     * Écritures du compte banque sur la période du rapprochement, plus les
     * quelques jours qui la précèdent (tolérance de date) : une opération
     * passée en comptabilité le 31 et débitée par la banque le 2 doit pouvoir
     * être rapprochée. Ces écritures « de marge » ne sont jamais présentées
     * comme suspens : elles relèvent de la période précédente.
     */
    public function ecritures(RapprochementBancaire $r): Collection
    {
        $compte = $r->codeJournal ? $this->compteBanque($r->codeJournal) : null;
        if (!$compte) {
            return collect();
        }
        $debut = $r->date_debut->copy()->subDays((int) ($r->tolerance_jours ?? RapprochementMatcher::TOLERANCE_DEFAUT));
        if ($r->exercice && $debut->lt(\Carbon\Carbon::parse($r->exercice->date_debut))) {
            $debut = \Carbon\Carbon::parse($r->exercice->date_debut);
        }

        return $this->requeteEcritures($r, $compte)
            ->whereBetween('date', [$debut->format('Y-m-d'), $r->date_fin->format('Y-m-d')])
            ->orderBy('date')->orderBy('id')
            ->get(['id', 'date', 'n_saisie', 'n_saisie_user', 'reference_piece', 'description_operation', 'debit', 'credit', 'code_journal_id']);
    }

    /** Solde comptable (débit − crédit) du compte banque à la date de fin. */
    public function soldeComptable(RapprochementBancaire $r): float
    {
        $compte = $r->codeJournal ? $this->compteBanque($r->codeJournal) : null;
        if (!$compte) {
            return 0.0;
        }
        $debut = $r->exercice ? \Carbon\Carbon::parse($r->exercice->date_debut)->format('Y-m-d') : '1900-01-01';

        $s = $this->requeteEcritures($r, $compte)
            ->whereBetween('date', [$debut, $r->date_fin->format('Y-m-d')])
            ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();

        return round((float) $s->d - (float) $s->c, 2);
    }

    /**
     * Relance le rapprochement automatique sur ce qui n'est pas pointé
     * (les pointages manuels sont conservés). Renvoie le nombre de paires créées.
     */
    public function rapprocherAutomatiquement(RapprochementBancaire $r, bool $garderAuto = false): int
    {
        return DB::transaction(function () use ($r, $garderAuto) {
            if (!$garderAuto) {
                $r->pointages()->where('type_pointage', 'auto')->delete();
            }
            $pointages = $r->pointages()->get();
            $lignesPrises = $pointages->pluck('ligne_releve_id')->all();
            $ecrituresPrises = $pointages->pluck('ecriture_comptable_id')->all();

            $banque = $r->lignesReleve()->whereNotIn('id', $lignesPrises)->get()->map(fn ($l) => [
                'id' => $l->id, 'date' => $l->date_operation->format('Y-m-d'),
                'entree' => (float) $l->credit, 'sortie' => (float) $l->debit,
                'libelle' => $l->libelle, 'reference' => $l->reference,
            ])->all();
            $compta = $this->ecritures($r)->whereNotIn('id', $ecrituresPrises)->map(fn ($e) => [
                'id' => $e->id, 'date' => substr((string) $e->date, 0, 10),
                'entree' => (float) $e->debit, 'sortie' => (float) $e->credit,
                'libelle' => $e->description_operation, 'reference' => $e->reference_piece,
            ])->values()->all();

            $paires = $this->matcher->apparier($banque, $compta, (int) ($r->tolerance_jours ?? RapprochementMatcher::TOLERANCE_DEFAUT));
            foreach ($paires as $ligneId => $ecritureId) {
                PointageRapprochement::create([
                    'rapprochement_id' => $r->id, 'ligne_releve_id' => $ligneId, 'ecriture_comptable_id' => $ecritureId,
                    'type_pointage' => 'auto', 'ecart' => 0, 'created_by' => auth()->id(),
                ]);
            }
            $this->synchroniserStatuts($r);

            return count($paires);
        });
    }

    /** Pointage manuel d'une ligne de relevé avec une écriture, toutes deux libres. */
    public function pointer(RapprochementBancaire $r, int $ligneId, int $ecritureId): PointageRapprochement
    {
        $ligne = $r->lignesReleve()->whereKey($ligneId)->firstOrFail();
        $ecriture = $this->ecritures($r)->firstWhere('id', $ecritureId);
        abort_unless($ecriture, 404);
        abort_if($r->pointages()->where(fn ($q) => $q->where('ligne_releve_id', $ligneId)->orWhere('ecriture_comptable_id', $ecritureId))->exists(),
            422, 'Cette ligne ou cette écriture est déjà rapprochée.');

        $ecart = round(((float) $ligne->credit - (float) $ligne->debit) - ((float) $ecriture->debit - (float) $ecriture->credit), 2);
        $p = PointageRapprochement::create([
            'rapprochement_id' => $r->id, 'ligne_releve_id' => $ligne->id, 'ecriture_comptable_id' => $ecriture->id,
            'type_pointage' => 'manuel', 'ecart' => $ecart, 'created_by' => auth()->id(),
        ]);
        $this->synchroniserStatuts($r);

        return $p;
    }

    public function depointer(RapprochementBancaire $r, int $pointageId): void
    {
        $r->pointages()->whereKey($pointageId)->firstOrFail()->delete();
        $this->synchroniserStatuts($r);
    }

    private function synchroniserStatuts(RapprochementBancaire $r): void
    {
        $pointees = $r->pointages()->pluck('ligne_releve_id')->all();
        LigneReleveBancaire::where('rapprochement_id', $r->id)->update(['statut' => 'non_pointe']);
        if ($pointees) {
            LigneReleveBancaire::where('rapprochement_id', $r->id)->whereIn('id', $pointees)->update(['statut' => 'pointe']);
        }
    }

    /**
     * Tableau de rapprochement : lignes rapprochées, suspens de part et
     * d'autre, totaux et état de rapprochement.
     */
    public function etat(RapprochementBancaire $r): array
    {
        $r->loadMissing(['lignesReleve', 'pointages', 'codeJournal', 'exercice']);
        $ecritures = $this->ecritures($r)->keyBy('id');
        $lignes    = $r->lignesReleve->keyBy('id');

        $rapproches = [];
        $lignesPrises = [];
        $ecrituresPrises = [];
        foreach ($r->pointages as $p) {
            $l = $lignes->get($p->ligne_releve_id);
            $e = $ecritures->get($p->ecriture_comptable_id)
                ?? EcritureComptable::withoutGlobalScopes()->where('company_id', $r->company_id)->find($p->ecriture_comptable_id);
            if (!$l || !$e) {
                continue;
            }
            $lignesPrises[$l->id] = true;
            $ecrituresPrises[$e->id] = true;
            $rapproches[] = ['pointage' => $p, 'ligne' => $l, 'ecriture' => $e];
        }
        usort($rapproches, fn ($a, $b) => [$a['ligne']->date_operation, $a['ligne']->ordre] <=> [$b['ligne']->date_operation, $b['ligne']->ordre]);

        $banqueSeule = $lignes->reject(fn ($l) => isset($lignesPrises[$l->id]))
            ->sortBy(fn ($l) => [$l->date_operation->format('Y-m-d'), $l->ordre])->values();
        $debut = $r->date_debut->format('Y-m-d');
        $comptaSeule = $ecritures->reject(fn ($e) => isset($ecrituresPrises[$e->id]) || substr((string) $e->date, 0, 10) < $debut)->values();

        $tot = fn ($entrees, $sorties) => ['entrees' => round($entrees, 2), 'sorties' => round($sorties, 2)];
        $totaux = [
            'rapproches'   => $tot(collect($rapproches)->sum(fn ($x) => (float) $x['ligne']->credit), collect($rapproches)->sum(fn ($x) => (float) $x['ligne']->debit)),
            'banque_seule' => $tot($banqueSeule->sum(fn ($l) => (float) $l->credit), $banqueSeule->sum(fn ($l) => (float) $l->debit)),
            'compta_seule' => $tot($comptaSeule->sum(fn ($e) => (float) $e->debit), $comptaSeule->sum(fn ($e) => (float) $e->credit)),
        ];

        $soldeBanque = round((float) $r->solde_final_banque, 2);
        $soldeCompta = $this->soldeComptable($r);
        $netBanqueSeule = $totaux['banque_seule']['entrees'] - $totaux['banque_seule']['sorties'];
        $netComptaSeule = $totaux['compta_seule']['entrees'] - $totaux['compta_seule']['sorties'];
        $banqueRectifie = round($soldeBanque + $netComptaSeule, 2);
        $comptaRectifie = round($soldeCompta + $netBanqueSeule, 2);
        $ecartBrut      = round($soldeBanque - $soldeCompta, 2);
        $ecartExplique  = round($netBanqueSeule - $netComptaSeule, 2);
        $ecartResiduel  = round($banqueRectifie - $comptaRectifie, 2);

        return [
            'rapproches'   => $rapproches,
            'banque_seule' => $banqueSeule,
            'compta_seule' => $comptaSeule,
            'totaux'       => $totaux,
            'synthese'     => [
                'solde_banque'    => $soldeBanque,
                'solde_compta'    => $soldeCompta,
                'compta_seule_entrees' => $totaux['compta_seule']['entrees'],
                'compta_seule_sorties' => $totaux['compta_seule']['sorties'],
                'banque_seule_entrees' => $totaux['banque_seule']['entrees'],
                'banque_seule_sorties' => $totaux['banque_seule']['sorties'],
                'banque_rectifie' => $banqueRectifie,
                'compta_rectifie' => $comptaRectifie,
                'ecart_brut'      => $ecartBrut,
                'ecart_explique'  => $ecartExplique,
                'ecart_residuel'  => $ecartResiduel,
                'equilibre'       => abs($ecartResiduel) < 0.01,
            ],
            'compte' => $r->codeJournal ? $this->compteBanque($r->codeJournal) : null,
        ];
    }
}
