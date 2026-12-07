<?php

namespace App\Services\Hub;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Société, exercice et période d'un rapport du Hub, et les deux ensembles
 * d'écritures dont tous les rapports partent :
 *
 *  - courant()   : les écritures de l'exercice, report à nouveau exclu
 *                  (comme les produits et charges des KPI) ;
 *  - ouverture() : ce qui précède l'exercice pour les comptes de bilan — son
 *                  report à nouveau, ou, sans report, les exercices précédents
 *                  jusqu'au dernier report (règle perimetreBilan des KPI).
 *
 * Sans mois demandé, courant() prend toutes les écritures rattachées à
 * l'exercice, quelle que soit leur date : c'est ce que font les KPI, et le
 * résultat du compte de résultat est ainsi le `resultat_net` du tableau de bord.
 */
final class ContexteRapport
{
    public const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** @var array<int, string> */
    public array $avertissements = [];

    /** Exercices précédents ajoutés au périmètre des comptes de bilan (sans report à nouveau). */
    public array $exercicesAnterieurs = [];

    public object $company;
    public int $companyId;
    public ?object $exercice = null;
    /** Début et fin de l'exercice (ou de l'année civile sans exercice). */
    public string $debutExercice;
    public string $finExercice;
    /** Premier et dernier jour du mois demandé, ou null. */
    public ?string $debutMois = null;
    public ?string $finMois = null;

    public function __construct(public readonly PerimetreComptable $perimetre)
    {
    }

    /**
     * @throws ErreurRapport
     */
    public static function depuis(Request $request, PerimetreComptable $perimetre): self
    {
        $ctx = new self($perimetre);

        $companyId = $request->query('company_id');
        if ($companyId === null || $companyId === '') {
            throw new ErreurRapport('company_id requis.', 422);
        }
        if (!ctype_digit((string) $companyId)) {
            throw new ErreurRapport('company_id invalide.', 422);
        }

        $company = DB::table('companies')->where('id', (int) $companyId);
        if ($perimetre->aColonne('companies', 'deleted_at')) {
            $company->whereNull('deleted_at');
        }
        $company = $company->first();
        if (!$company) {
            throw new ErreurRapport("Société introuvable (ID: {$companyId}).", 404);
        }
        $ctx->company = $company;
        $ctx->companyId = (int) $company->id;

        // Un exercice demandé qui n'est pas celui de la société : refus net (les KPI, eux, se rabattent).
        $exerciceId = $request->query('exercice_id');
        if ($exerciceId !== null && $exerciceId !== '') {
            $existe = ctype_digit((string) $exerciceId) && DB::table('exercices_comptables')
                ->where('company_id', $ctx->companyId)->where('id', (int) $exerciceId)->exists();
            if (!$existe) {
                throw new ErreurRapport("Exercice n°{$exerciceId} introuvable pour cette société.", 404);
            }
        }

        $ctx->exercice = $perimetre->resoudreExercice($ctx->companyId, $exerciceId, $ctx->avertissements);
        $ctx->debutExercice = $ctx->exercice ? PerimetreComptable::jour($ctx->exercice->date_debut) : Carbon::now()->startOfYear()->toDateString();
        $ctx->finExercice = $ctx->exercice ? PerimetreComptable::jour($ctx->exercice->date_fin) : Carbon::now()->toDateString();

        $ctx->resoudreMois($request->query('month'));

        [, $ids] = $perimetre->perimetreBilan($ctx->companyId, $ctx->exercice, $ctx->finPeriode(), $ctx->avertissements);
        $ctx->exercicesAnterieurs = array_values(array_slice($ids, 1));

        return $ctx;
    }

    /** `month` : 1…12 (mois de l'exercice) ou AAAA-MM. */
    private function resoudreMois($month): void
    {
        if ($month === null || $month === '') {
            return;
        }
        $month = (string) $month;
        $debut = Carbon::parse($this->debutExercice)->startOfMonth();
        $fin = Carbon::parse($this->finExercice)->startOfMonth();

        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $mois = Carbon::createFromFormat('!Y-m', $month);
        } elseif (ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
            $mois = null;
            for ($m = $debut->copy(); $m->lte($fin); $m->addMonth()) {
                if ($m->month === (int) $month) {
                    $mois = $m->copy();
                    break;
                }
            }
            if (!$mois) {
                throw new ErreurRapport("Le mois {$month} n'appartient pas à l'exercice.", 422);
            }
        } else {
            throw new ErreurRapport('month invalide : attendu 1 à 12 ou AAAA-MM.', 422);
        }

        if ($mois->lt($debut) || $mois->gt($fin)) {
            throw new ErreurRapport("Le mois {$month} est hors de l'exercice ({$this->debutExercice} – {$this->finExercice}).", 422);
        }

        $this->debutMois = max($mois->toDateString(), $this->debutExercice);
        $this->finMois = min($mois->copy()->endOfMonth()->toDateString(), $this->finExercice);
    }

    public function moisDemande(): bool
    {
        return $this->debutMois !== null;
    }

    /** Fin de la période des rapports cumulés : fin du mois demandé, sinon fin de l'exercice. */
    public function finPeriode(): string
    {
        return $this->finMois ?? $this->finExercice;
    }

    /**
     * Les écritures de l'exercice (report à nouveau exclu), éventuellement bornées.
     * Sans borne, toutes celles rattachées à l'exercice, quelle que soit leur date.
     */
    public function courant(Builder $q, ?string $depuis = null, ?string $jusqua = null, bool $avant = false): Builder
    {
        $this->perimetre->surExercice($q, $this->exercice, $this->debutExercice, $this->finExercice);
        if ($avant && $depuis !== null) {
            $q->where('e.date', '<', $depuis);
        } elseif ($depuis !== null) {
            $q->where('e.date', '>=', $depuis);
        }
        if ($jusqua !== null) {
            $q->where('e.date', '<=', $jusqua);
        }

        return $q;
    }

    /** Ce qui précède l'exercice pour les comptes de bilan. */
    public function ouverture(Builder $q): Builder
    {
        if (!$this->exercice) {
            return $q->where('e.date', '<', $this->debutExercice);
        }

        $exerciceId = (int) $this->exercice->id;
        $anterieurs = $this->exercicesAnterieurs;
        $avecRan = $this->perimetre->aColonne('ecriture_comptables', 'is_ran');

        return $q->where(function ($w) use ($exerciceId, $anterieurs, $avecRan) {
            if ($avecRan) {
                $w->where(fn ($r) => $r->where('e.exercices_comptables_id', $exerciceId)->where('e.is_ran', true));
            } else {
                $w->whereRaw('1 = 0');
            }
            if ($anterieurs) {
                $w->orWhereIn('e.exercices_comptables_id', $anterieurs);
            }
        });
    }

    /** Fin de période des rapports cumulés, appliquée seulement si un mois est demandé. */
    public function bornePeriode(): ?string
    {
        return $this->finMois;
    }

    public function lignes(): Builder
    {
        return $this->perimetre->lignes($this->companyId);
    }

    /** Signale les lignes en attente de validation comprises dans un ensemble. */
    public function signalerEnAttente(\Closure ...$ensembles): void
    {
        if (!$this->perimetre->aColonne('ecriture_comptables', 'statut')) {
            return;
        }
        $total = 0;
        foreach ($ensembles as $ensemble) {
            $q = $this->lignes()->where('e.statut', 'pending');
            $ensemble($q);
            $total += $q->count();
        }
        if ($total > 0) {
            $this->avertissements[] = "{$total} ligne(s) d'écriture en attente de validation sont incluses dans les chiffres.";
        }
    }

    public function intituleExercice(): string
    {
        return $this->exercice ? ($this->exercice->intitule ?: 'Exercice') : 'Année ' . substr($this->debutExercice, 0, 4);
    }

    public static function date(string $jour): string
    {
        return Carbon::parse($jour)->format('d/m/Y');
    }

    public function libelleMois(): ?string
    {
        if (!$this->debutMois) {
            return null;
        }
        $d = Carbon::parse($this->debutMois);

        return self::MOIS[$d->month - 1] . ' ' . $d->year;
    }

    /** La période d'un rapport cumulé : du début de l'exercice à la fin de la période. */
    public function periodeCumulee(): array
    {
        return [
            'debut'   => $this->debutExercice,
            'fin'     => $this->finPeriode(),
            'libelle' => 'du ' . self::date($this->debutExercice) . ' au ' . self::date($this->finPeriode()),
        ];
    }
}
