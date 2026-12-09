<?php

namespace App\Services\Analytique;

use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Services\AccountingReportingService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * États analytiques d'une section, ou de toutes les sections d'un axe
 * (consolidé) : balance, grand livre, compte d'exploitation mensuel, compte
 * de résultat, bilan et tableau de flux.
 *
 * Tous partent des ventilations : seuls les comptes ventilés y figurent. Ce
 * qui n'a pas été ventilé sur l'axe (comptabilité générale moins l'ensemble
 * des sections de l'axe) est montré sur une ligne à part, jamais mélangé.
 *
 * Le montant d'une ventilation est porté du côté de l'écriture : sur une
 * ligne au débit il s'ajoute au débit, sur une ligne au crédit au crédit.
 */
class EtatsAnalytiques
{
    public const ETATS = [
        'balance'      => ['Balance', 'bx-spreadsheet'],
        'grand_livre'  => ['Grand livre', 'bx-book-open'],
        'exploitation' => ["Compte d'exploitation mensuel", 'bx-calendar'],
        'resultat'     => ['Compte de résultat', 'bx-line-chart'],
        'bilan'        => ['Bilan actif / passif', 'bx-columns'],
        'tft'          => ['Tableau des flux de trésorerie', 'bx-transfer-alt'],
    ];

    /** Lignes au-delà desquelles le grand livre est tronqué à l'écran comme au PDF. */
    public const GRAND_LIVRE_MAX = 3000;

    public function __construct(private AccountingReportingService $reporting)
    {
    }

    /**
     * @param array{date_debut?:string,date_fin?:string} $filtres
     * @param int|null $sectionId null → toutes les sections de l'axe (consolidé)
     */
    public function calculer(string $etat, int $companyId, ?ExerciceComptable $exercice, int $axeId, ?int $sectionId, array $filtres = []): array
    {
        $sections = DB::table('sections_analytiques')->where('company_id', $companyId)->where('axe_id', $axeId)
            ->whereNull('deleted_at')->orderBy('code')->pluck('id')->map(fn ($id) => (int) $id)->all();
        $perimetre = $sectionId ? array_values(array_intersect([$sectionId], $sections)) : $sections;

        $ctx = [$companyId, $exercice?->id, $filtres];

        return match ($etat) {
            'balance'      => $this->balance($ctx, $perimetre, $sections, $sectionId === null),
            'grand_livre'  => $this->grandLivre($ctx, $perimetre),
            'exploitation' => $this->exploitation($ctx, $perimetre, $exercice),
            'resultat'     => $this->resultat($ctx, $perimetre, $sections),
            'bilan'        => $this->bilan($ctx, $perimetre, $sections),
            'tft'          => $this->tft($ctx, $perimetre, $sections),
            default        => [],
        };
    }

    // ───────────────────────────── Balance ─────────────────────────────

    private function balance(array $ctx, array $perimetre, array $sectionsAxe, bool $consolide): array
    {
        $lignes = $this->ventile($ctx, $perimetre)
            ->groupBy($consolide ? ['v.section_id', 'pc.numero_de_compte'] : ['pc.numero_de_compte'])
            ->selectRaw(($consolide ? 'v.section_id, ' : '') . 'pc.numero_de_compte as numero, MAX(pc.intitule) as intitule, '
                . $this->sommesVentilees())
            ->orderBy('pc.numero_de_compte')->get();

        $groupes = [];
        if ($consolide) {
            $libelles = DB::table('sections_analytiques')->whereIn('id', $perimetre)->get(['id', 'code', 'libelle'])->keyBy('id');
            foreach ($lignes->groupBy('section_id') as $sid => $ls) {
                $s = $libelles[$sid] ?? null;
                $groupes[] = ['titre' => $s ? $s->code . ' – ' . $s->libelle : 'Section', 'lignes' => $this->lignesBalance($ls)];
            }
            usort($groupes, fn ($a, $b) => strcmp($a['titre'], $b['titre']));
        } else {
            $groupes[] = ['titre' => null, 'lignes' => $this->lignesBalance($lignes)];
        }

        $total = ['debit' => 0, 'credit' => 0, 'sd' => 0, 'sc' => 0];
        foreach ($groupes as &$g) {
            $g['total'] = ['debit' => 0, 'credit' => 0, 'sd' => 0, 'sc' => 0];
            foreach ($g['lignes'] as $l) {
                foreach ($g['total'] as $k => $_) {
                    $g['total'][$k] += $l[$k];
                    $total[$k] += $l[$k];
                }
            }
        }
        unset($g);

        // Non ventilé : comptes de gestion de la comptabilité générale sans section sur l'axe.
        $general = $this->generalGestion($ctx);
        $axe = $this->ventile($ctx, $sectionsAxe)->selectRaw($this->sommesVentilees())
            ->where(fn ($w) => $this->gestion($w))->first();
        $nv = [
            'debit'  => $general['debit'] - (float) ($axe->debit ?? 0),
            'credit' => $general['credit'] - (float) ($axe->credit ?? 0),
        ];

        return ['groupes' => $groupes, 'total' => $total, 'non_ventile' => $nv];
    }

    private function lignesBalance($lignes): array
    {
        return $lignes->map(function ($l) {
            $s = (float) $l->debit - (float) $l->credit;
            return [
                'numero' => $l->numero, 'intitule' => $l->intitule,
                'debit' => (float) $l->debit, 'credit' => (float) $l->credit,
                'sd' => max($s, 0), 'sc' => max(-$s, 0),
            ];
        })->values()->all();
    }

    // ─────────────────────────── Grand livre ───────────────────────────

    private function grandLivre(array $ctx, array $perimetre): array
    {
        $lignes = $this->ventile($ctx, $perimetre)
            ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
            ->join('sections_analytiques as s2', 's2.id', '=', 'v.section_id')
            ->orderBy('pc.numero_de_compte')->orderBy('e.date')->orderBy('e.id')
            ->limit(self::GRAND_LIVRE_MAX + 1)
            ->get([
                'pc.numero_de_compte as numero', 'pc.intitule', 'e.date', 'e.n_saisie', 'e.reference_piece',
                'e.description_operation', 'j.code_journal', 's2.code as section',
                DB::raw('CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END as debit'),
                DB::raw('CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END as credit'),
            ]);

        $tronque = $lignes->count() > self::GRAND_LIVRE_MAX;
        $lignes = $lignes->take(self::GRAND_LIVRE_MAX);

        $comptes = [];
        $total = ['debit' => 0, 'credit' => 0];
        foreach ($lignes->groupBy('numero') as $numero => $ls) {
            $solde = 0;
            $mouvements = [];
            foreach ($ls as $l) {
                $solde += (float) $l->debit - (float) $l->credit;
                $mouvements[] = [
                    'date' => $l->date, 'journal' => $l->code_journal, 'piece' => $l->reference_piece ?: $l->n_saisie,
                    'libelle' => $l->description_operation, 'section' => $l->section,
                    'debit' => (float) $l->debit, 'credit' => (float) $l->credit, 'solde' => $solde,
                ];
            }
            $d = array_sum(array_column($mouvements, 'debit'));
            $c = array_sum(array_column($mouvements, 'credit'));
            $total['debit'] += $d;
            $total['credit'] += $c;
            $comptes[] = ['numero' => $numero, 'intitule' => $ls->first()->intitule, 'mouvements' => $mouvements, 'debit' => $d, 'credit' => $c];
        }

        return ['comptes' => $comptes, 'total' => $total, 'tronque' => $tronque, 'max' => self::GRAND_LIVRE_MAX];
    }

    // ─────────────────── Compte d'exploitation mensuel ──────────────────

    private function exploitation(array $ctx, array $perimetre, ?ExerciceComptable $exercice): array
    {
        $mois = $this->moisDe($exercice, $ctx[2]);
        $index = array_flip(array_keys($mois));

        $q = $this->ventile($ctx, $perimetre)->where(fn ($w) => $this->gestion($w));
        $format = DB::connection()->getDriverName() === 'sqlite' ? "strftime('%Y-%m', e.date)" : "DATE_FORMAT(e.date, '%Y-%m')";
        $lignes = $q->groupBy('pc.numero_de_compte', DB::raw($format))
            ->selectRaw("pc.numero_de_compte as numero, $format as mois, " . $this->netVentile() . ' as net')->get();

        $vide = array_fill(0, count($mois), 0.0);
        $valeurs = array_fill_keys(array_keys(RapportAnalytique::RUBRIQUES), $vide);
        foreach ($lignes as $l) {
            $r = RapportAnalytique::rubriqueDuCompte($l->numero);
            if ($r && isset($index[$l->mois])) {
                $valeurs[$r][$index[$l->mois]] += (float) $l->net;
            }
        }

        return ['mois' => array_values($mois), 'valeurs' => $valeurs, 'soldes' => $this->soldes($valeurs, count($mois))];
    }

    // ─────────────────────── Compte de résultat ────────────────────────

    private function resultat(array $ctx, array $perimetre, array $sectionsAxe): array
    {
        $parCompte = fn (array $secs) => $this->ventile($ctx, $secs)->where(fn ($w) => $this->gestion($w))
            ->groupBy('pc.numero_de_compte')->selectRaw('pc.numero_de_compte as numero, ' . $this->netVentile() . ' as net')
            ->pluck('net', 'numero')->map(fn ($v) => (float) $v)->all();

        $perim = $parCompte($perimetre);
        $axe = $parCompte($sectionsAxe);
        $general = $this->generalParCompte($ctx);

        $cols = ['section' => 0, 'nv' => 1, 'general' => 2];
        $valeurs = array_fill_keys(array_keys(RapportAnalytique::RUBRIQUES), [0.0, 0.0, 0.0]);
        $details = [];
        foreach ($general + $perim as $numero => $_) {
            $r = RapportAnalytique::rubriqueDuCompte((string) $numero);
            if (!$r) {
                continue;
            }
            $v = [$perim[$numero] ?? 0.0, ($general[$numero] ?? 0.0) - ($axe[$numero] ?? 0.0), $general[$numero] ?? 0.0];
            foreach ($v as $i => $x) {
                $valeurs[$r][$i] += $x;
            }
            if (abs($v[0]) >= 0.5) {
                $details[$r][$numero] = $v[0];
            }
        }
        foreach ($details as &$d) {
            ksort($d);
        }
        unset($d);

        return ['valeurs' => $valeurs, 'soldes' => $this->soldes($valeurs, 3), 'colonnes' => $cols, 'details' => $details,
            'intitules' => PlanComptable::where('company_id', $ctx[0])->whereIn('numero_de_compte', array_keys($general + $perim))
                ->pluck('intitule', 'numero_de_compte')->all()];
    }

    // ────────────────────────────── Bilan ──────────────────────────────

    private function bilan(array $ctx, array $perimetre, array $sectionsAxe): array
    {
        $data = $this->reporting->bilanDepuisSoldes($this->soldesVentiles($ctx, $perimetre), true);

        // Part non ventilée : bilan général moins le bilan de toutes les sections de l'axe.
        $general = $this->reporting->bilanDepuisSoldes($this->soldesGeneraux($ctx), false);
        $axe = $this->reporting->bilanDepuisSoldes($this->soldesVentiles($ctx, $sectionsAxe), false);

        return [
            'data' => $data,
            'non_ventile' => [
                'actif'  => $general['actif']['total_net'] - $axe['actif']['total_net'],
                'passif' => $general['passif']['total'] - $axe['passif']['total'],
            ],
            'general' => ['actif' => $general['actif']['total_net'], 'passif' => $general['passif']['total']],
        ];
    }

    // ─────────────────── Tableau des flux de trésorerie ─────────────────

    /**
     * Méthode indirecte sur les mouvements ventilés de l'exercice : CAF, puis
     * variation du BFR (classes 3 et 4), investissements (classe 2 hors
     * amortissements) et financement (classe 1 hors résultat).
     */
    private function tft(array $ctx, array $perimetre, array $sectionsAxe): array
    {
        $calcul = function (array $mvt) {
            $t = ['resultat' => 0.0, 'dotations' => 0.0, 'reprises' => 0.0, 'bfr' => 0.0, 'invest' => 0.0, 'financement' => 0.0, 'tresorerie' => 0.0];
            foreach ($mvt as $numero => $m) {
                $n = (string) $numero;
                $dc = $m['debit'] - $m['credit'];
                if (in_array($n[0] ?? '', ['6', '7', '8'], true)) {
                    $t['resultat'] -= $dc;
                }
                if (str_starts_with($n, '68') || str_starts_with($n, '69') || str_starts_with($n, '85')) {
                    $t['dotations'] += $dc;
                } elseif (str_starts_with($n, '79') || str_starts_with($n, '86')) {
                    $t['reprises'] -= $dc;
                } elseif (($n[0] ?? '') === '3' || ($n[0] ?? '') === '4') {
                    $t['bfr'] -= $dc;
                } elseif (($n[0] ?? '') === '2' && !str_starts_with($n, '28') && !str_starts_with($n, '29')) {
                    $t['invest'] -= $dc;
                } elseif (($n[0] ?? '') === '1' && !str_starts_with($n, '13')) {
                    $t['financement'] -= $dc;
                } elseif (($n[0] ?? '') === '5') {
                    $t['tresorerie'] += $dc;
                }
            }
            $t['caf'] = $t['resultat'] + $t['dotations'] - $t['reprises'];
            $t['operationnel'] = $t['caf'] + $t['bfr'];
            $t['variation'] = $t['operationnel'] + $t['invest'] + $t['financement'];

            return $t;
        };

        $mvt = fn ($soldes) => collect($soldes)->filter(fn ($s) => $s->planComptable)
            ->mapWithKeys(fn ($s) => [$s->planComptable->numero_de_compte => ['debit' => $s->debit, 'credit' => $s->credit]])->all();

        $perim = $calcul($mvt($this->soldesVentiles($ctx, $perimetre, false)));
        $axe = $calcul($mvt($this->soldesVentiles($ctx, $sectionsAxe, false)));
        $general = $calcul($mvt($this->soldesGeneraux($ctx, false)));

        return ['flux' => $perim, 'non_ventile' => $general['variation'] - $axe['variation'], 'general' => $general['variation']];
    }

    // ───────────────────────────── Outils ──────────────────────────────

    private function ventile(array $ctx, array $sections)
    {
        [$companyId, $exerciceId, $filtres] = $ctx;
        $q = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'e.id', '=', 'v.ecriture_id')
            ->join('plan_comptables as pc', 'pc.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->whereIn('v.section_id', $sections ?: [0]);
        $this->filtrer($q, $exerciceId, $filtres);

        return $q;
    }

    private function filtrer($q, ?int $exerciceId, array $filtres, bool $avecRan = true): void
    {
        if ($exerciceId) {
            $q->where('e.exercices_comptables_id', $exerciceId);
        }
        if (!empty($filtres['date_debut'])) {
            $q->whereDate('e.date', '>=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $q->whereDate('e.date', '<=', $filtres['date_fin']);
        }
        if (!$avecRan) {
            $q->where(fn ($w) => $w->whereNull('e.is_ran')->orWhere('e.is_ran', 0));
        }
    }

    private function gestion($w): void
    {
        $w->where('pc.numero_de_compte', 'like', '6%')
          ->orWhere('pc.numero_de_compte', 'like', '7%')
          ->orWhere('pc.numero_de_compte', 'like', '8%');
    }

    private function sommesVentilees(): string
    {
        return 'SUM(CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END) as debit, '
             . 'SUM(CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END) as credit';
    }

    private function netVentile(): string
    {
        return 'SUM(CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END) - SUM(CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END)';
    }

    private function generalQuery(array $ctx, bool $avecRan = true)
    {
        [$companyId, $exerciceId, $filtres] = $ctx;
        $q = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as pc', 'pc.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId);
        $this->filtrer($q, $exerciceId, $filtres, $avecRan);

        return $q;
    }

    private function generalGestion(array $ctx): array
    {
        $l = $this->generalQuery($ctx)->where(fn ($w) => $this->gestion($w))
            ->selectRaw('SUM(e.debit) as debit, SUM(e.credit) as credit')->first();

        return ['debit' => (float) ($l->debit ?? 0), 'credit' => (float) ($l->credit ?? 0)];
    }

    private function generalParCompte(array $ctx): array
    {
        return $this->generalQuery($ctx)->where(fn ($w) => $this->gestion($w))
            ->groupBy('pc.numero_de_compte')->selectRaw('pc.numero_de_compte as numero, SUM(e.credit) - SUM(e.debit) as net')
            ->pluck('net', 'numero')->map(fn ($v) => (float) $v)->all();
    }

    /** Soldes {planComptable, debit, credit} des ventilations, au format attendu par le bilan. */
    private function soldesVentiles(array $ctx, array $sections, bool $avecRan = true)
    {
        $q = $this->ventile($ctx, $sections);
        if (!$avecRan) {
            $q->where(fn ($w) => $w->whereNull('e.is_ran')->orWhere('e.is_ran', 0));
        }
        $lignes = $q->groupBy('e.plan_comptable_id')
            ->selectRaw('e.plan_comptable_id, ' . $this->sommesVentilees())->get();

        return $this->enSoldes($lignes);
    }

    private function soldesGeneraux(array $ctx, bool $avecRan = true)
    {
        $lignes = $this->generalQuery($ctx, $avecRan)->groupBy('e.plan_comptable_id')
            ->selectRaw('e.plan_comptable_id, SUM(e.debit) as debit, SUM(e.credit) as credit')->get();

        return $this->enSoldes($lignes);
    }

    private function enSoldes($lignes)
    {
        $comptes = PlanComptable::whereIn('id', $lignes->pluck('plan_comptable_id')->filter())
            ->get(['id', 'numero_de_compte', 'intitule'])->keyBy('id');

        return $lignes->map(fn ($l) => (object) [
            'planComptable' => $comptes[$l->plan_comptable_id] ?? null,
            'debit' => (float) $l->debit,
            'credit' => (float) $l->credit,
        ]);
    }

    /** Soldes intermédiaires (VA, EBE, REX, RN) pour chaque colonne. */
    private function soldes(array $valeurs, int $nb): array
    {
        $out = [];
        foreach (RapportAnalytique::SOLDES as $cle => [, , $rubriques]) {
            $rubriques ??= array_keys(RapportAnalytique::RUBRIQUES);
            $out[$cle] = array_fill(0, $nb, 0.0);
            foreach ($rubriques as $r) {
                for ($i = 0; $i < $nb; $i++) {
                    $out[$cle][$i] += $valeurs[$r][$i];
                }
            }
        }

        return $out;
    }

    /** Mois de l'exercice (ou de la période filtrée) : ['2026-01' => 'Janv. 26', …]. */
    private function moisDe(?ExerciceComptable $exercice, array $filtres): array
    {
        $debut = Carbon::parse($filtres['date_debut'] ?? $exercice?->date_debut ?? now()->startOfYear())->startOfMonth();
        $fin = Carbon::parse($filtres['date_fin'] ?? $exercice?->date_fin ?? now()->endOfYear())->startOfMonth();
        $noms = ['Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
        $mois = [];
        for ($m = $debut->copy(); $m->lte($fin) && count($mois) < 24; $m->addMonth()) {
            $mois[$m->format('Y-m')] = $noms[$m->month - 1] . ' ' . $m->format('y');
        }

        return $mois;
    }
}
