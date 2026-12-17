<?php

namespace App\Services\IA;

use App\Models\ExerciceComptable;
use App\Services\Analytique\ComptesAnalytiques;
use App\Services\ComptesDeResultat;
use App\Services\NumerotationSaisie;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Contrôle et mise en forme des pièces comptables proposées par l'IA.
 *
 * Les codes que l'IA connaît (journal, n° de compte, n° de tiers, code de
 * section) sont résolus en identifiants du dossier courant ; tout ce qui
 * n'appartient pas à l'entreprise est refusé. La même vérification sert quand
 * l'IA propose et quand l'utilisateur valide (éventuellement après correction).
 */
class PiecesProposees
{
    private ?array $comptesAnalytiques = null;

    public function __construct(private int $companyId, private ?ExerciceComptable $exercice)
    {
    }

    /**
     * @return array{pieces: array, erreurs: array<int, string>}
     */
    public function normaliser(array $pieces): array
    {
        $sortie = [];
        $erreurs = [];

        if (!$this->exercice) {
            return ['pieces' => [], 'erreurs' => ["Aucun exercice comptable ouvert n'est sélectionné pour ce dossier."]];
        }
        if ($this->exercice->cloturer) {
            return ['pieces' => [], 'erreurs' => ["L'exercice sélectionné est clôturé : aucune écriture ne peut y être ajoutée."]];
        }
        if (!$pieces) {
            return ['pieces' => [], 'erreurs' => ['Aucune pièce à enregistrer.']];
        }

        foreach (array_values($pieces) as $i => $piece) {
            $n = $i + 1;
            [$p, $err] = $this->piece(is_array($piece) ? $piece : [], $n);
            $erreurs = array_merge($erreurs, $err);
            if ($p) {
                $sortie[] = $p;
            }
        }

        return ['pieces' => $sortie, 'erreurs' => $erreurs];
    }

    private function piece(array $piece, int $n): array
    {
        $erreurs = [];

        $journal = $this->journal((string) ($piece['journal'] ?? ''));
        if (!$journal) {
            $erreurs[] = "Pièce {$n} : journal « " . ($piece['journal'] ?? '') . " » introuvable dans le dossier (utilise lister_journaux).";
        }

        $date = null;
        try {
            $date = Carbon::parse((string) ($piece['date'] ?? ''))->startOfDay();
        } catch (\Throwable $e) {
            $erreurs[] = "Pièce {$n} : date invalide (format attendu AAAA-MM-JJ).";
        }
        if ($date && ($date->lt(Carbon::parse($this->exercice->date_debut)->startOfDay()) || $date->gt(Carbon::parse($this->exercice->date_fin)->endOfDay()))) {
            $erreurs[] = "Pièce {$n} : la date " . $date->format('d/m/Y') . " est hors de l'exercice en cours ("
                . Carbon::parse($this->exercice->date_debut)->format('d/m/Y') . ' au ' . Carbon::parse($this->exercice->date_fin)->format('d/m/Y') . ').';
        }

        $libellePiece = trim((string) ($piece['libelle'] ?? ''));
        $lignes = [];
        $totalD = 0.0;
        $totalC = 0.0;

        foreach (array_values((array) ($piece['lignes'] ?? [])) as $j => $l) {
            $l = is_array($l) ? $l : [];
            $nl = $j + 1;
            $debit = round((float) ($l['debit'] ?? 0), 2);
            $credit = round((float) ($l['credit'] ?? 0), 2);

            $tiers = !empty($l['tiers']) ? $this->tiers((string) $l['tiers']) : null;
            if (!empty($l['tiers']) && !$tiers) {
                $erreurs[] = "Pièce {$n}, ligne {$nl} : tiers « {$l['tiers']} » introuvable (utilise rechercher_tiers).";
            }

            $compte = $this->compte((string) ($l['compte'] ?? ''));
            if (!$compte && $tiers && $tiers['compte_general_id']) {
                $compte = $this->compteParId($tiers['compte_general_id']);
            }
            if (!$compte) {
                $erreurs[] = "Pièce {$n}, ligne {$nl} : compte « " . ($l['compte'] ?? '') . " » introuvable dans le plan comptable (utilise rechercher_comptes).";
                continue;
            }
            if (ComptesDeResultat::estCompteDeResultat($compte['numero'])) {
                $erreurs[] = "Pièce {$n} : l'écriture de résultat (1301/1309) se passe depuis la clôture, pas par l'assistant.";
            }
            if ($debit < 0 || $credit < 0 || ($debit > 0 && $credit > 0) || ($debit == 0.0 && $credit == 0.0)) {
                $erreurs[] = "Pièce {$n}, ligne {$nl} : chaque ligne porte un montant positif, au débit OU au crédit.";
            }

            $montant = max($debit, $credit);
            [$analytique, $ventilations, $errV] = $this->ventilations($compte, (array) ($l['ventilations'] ?? []), $montant, "Pièce {$n}, ligne {$nl}");
            $erreurs = array_merge($erreurs, $errV);

            $lignes[] = [
                'compte' => ['id' => $compte['id'], 'numero' => $compte['numero'], 'intitule' => $compte['intitule']],
                'tiers' => $tiers ? ['id' => $tiers['id'], 'numero' => $tiers['numero'], 'intitule' => $tiers['intitule']] : null,
                'libelle' => mb_substr(trim((string) ($l['libelle'] ?? '')) ?: $libellePiece, 0, 255),
                'debit' => $debit,
                'credit' => $credit,
                'analytique' => $analytique,
                'ventilations' => $ventilations,
            ];
            $totalD += $debit;
            $totalC += $credit;
        }

        if (count($lignes) < 2) {
            $erreurs[] = "Pièce {$n} : une écriture comporte au moins deux lignes.";
        }
        if (abs($totalD - $totalC) > 0.01) {
            $erreurs[] = "Pièce {$n} : déséquilibrée (débit " . number_format($totalD, 2, ',', ' ') . ' ≠ crédit ' . number_format($totalC, 2, ',', ' ') . ').';
        }

        if ($erreurs) {
            return [null, $erreurs];
        }

        return [[
            'journal' => $journal,
            'date' => $date->toDateString(),
            'reference' => mb_substr(trim((string) ($piece['reference'] ?? '')), 0, 50),
            'libelle' => mb_substr($libellePiece ?: ($lignes[0]['libelle'] ?? ''), 0, 255),
            'lignes' => $lignes,
            'total_debit' => round($totalD, 2),
            'total_credit' => round($totalC, 2),
        ], []];
    }

    /**
     * Lignes au format attendu par l'enregistrement des écritures
     * (EcritureComptableController::storeMultiple), une numérotation
     * utilisateur par pièce.
     */
    public function lignesPourEnregistrement(array $pieces, $user): array
    {
        $lignes = [];
        foreach ($pieces as $piece) {
            $nSaisie = NumerotationSaisie::utilisateur($this->companyId, $user);
            foreach ($piece['lignes'] as $l) {
                $lignes[] = [
                    'n_saisie' => $nSaisie,
                    'date' => $piece['date'],
                    'code_journal_id' => $piece['journal']['id'],
                    'exercices_comptables_id' => $this->exercice->id,
                    'description_operation' => $l['libelle'] ?: $piece['libelle'],
                    'reference_piece' => $piece['reference'] ?: null,
                    'plan_comptable_id' => $l['compte']['id'],
                    'plan_tiers_id' => $l['tiers']['id'] ?? null,
                    'debit' => $l['debit'],
                    'credit' => $l['credit'],
                    'plan_analytique' => $l['analytique'] ? 1 : 0,
                    'ventilations' => array_map(fn ($v) => [
                        'section_id' => $v['section_id'],
                        'pourcentage' => $v['pourcentage'],
                        'montant' => $v['montant'],
                    ], $l['ventilations']),
                ];
            }
        }

        return $lignes;
    }

    /** Pièces normalisées → forme d'entrée (codes), pour les rejouer après correction. */
    public static function versEntree(array $pieces): array
    {
        return array_map(fn ($p) => [
            'journal' => $p['journal']['code'] ?? '',
            'date' => $p['date'] ?? '',
            'reference' => $p['reference'] ?? '',
            'libelle' => $p['libelle'] ?? '',
            'lignes' => array_map(fn ($l) => [
                'compte' => $l['compte']['numero'] ?? '',
                'tiers' => $l['tiers']['numero'] ?? null,
                'libelle' => $l['libelle'] ?? '',
                'debit' => (float) ($l['debit'] ?? 0),
                'credit' => (float) ($l['credit'] ?? 0),
                'ventilations' => array_map(fn ($v) => ['section' => $v['code'] ?? $v['section_id'], 'pourcentage' => $v['pourcentage']], $l['ventilations'] ?? []),
            ], $p['lignes'] ?? []),
        ], $pieces);
    }

    /** Nombre de lignes qui diffèrent entre la proposition et la version validée. */
    public static function lignesCorrigees(array $proposees, array $validees): int
    {
        $cle = fn ($l) => implode('|', [
            $l['compte']['numero'] ?? '', $l['tiers']['numero'] ?? '', trim((string) ($l['libelle'] ?? '')),
            number_format((float) ($l['debit'] ?? 0), 2, '.', ''), number_format((float) ($l['credit'] ?? 0), 2, '.', ''),
            json_encode(array_map(fn ($v) => [$v['section_id'] ?? null, (float) ($v['pourcentage'] ?? 0)], $l['ventilations'] ?? [])),
        ]);
        $entete = fn ($p) => implode('|', [$p['journal']['code'] ?? '', $p['date'] ?? '', $p['reference'] ?? '']);

        $corrigees = 0;
        $n = max(count($proposees), count($validees));
        for ($i = 0; $i < $n; $i++) {
            $a = $proposees[$i] ?? null;
            $b = $validees[$i] ?? null;
            $la = $a['lignes'] ?? [];
            $lb = $b['lignes'] ?? [];
            $enteteChange = !$a || !$b || $entete($a) !== $entete($b);
            $m = max(count($la), count($lb));
            for ($j = 0; $j < $m; $j++) {
                if ($enteteChange || !isset($la[$j], $lb[$j]) || $cle($la[$j]) !== $cle($lb[$j])) {
                    $corrigees++;
                }
            }
        }

        return $corrigees;
    }

    // ── Résolution des codes, toujours dans le dossier courant ─────────────

    private function journal(string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }
        $j = DB::table('code_journals')->where('company_id', $this->companyId)
            ->where(fn ($q) => $q->whereRaw('UPPER(code_journal) = ?', [mb_strtoupper($code)])->orWhere('numero_original', $code))
            ->first(['id', 'code_journal', 'intitule']);

        return $j ? ['id' => (int) $j->id, 'code' => $j->code_journal, 'intitule' => $j->intitule] : null;
    }

    private function compte(string $numero): ?array
    {
        $numero = trim($numero);
        if ($numero === '') {
            return null;
        }
        $base = DB::table('plan_comptables')->where('company_id', $this->companyId);
        $c = (clone $base)->where('numero_de_compte', $numero)->first(['id', 'numero_de_compte', 'intitule'])
            ?? (clone $base)->where('numero_original', $numero)->first(['id', 'numero_de_compte', 'intitule']);

        if (!$c && ctype_digit($numero)) {
            // « 6011 » pour « 601100 » : accepté si un seul compte correspond.
            $candidats = (clone $base)->where('numero_de_compte', 'like', rtrim($numero, '0') . '%')->limit(2)->get(['id', 'numero_de_compte', 'intitule']);
            $c = $candidats->count() === 1 ? $candidats->first() : null;
        }

        return $c ? ['id' => (int) $c->id, 'numero' => $c->numero_de_compte, 'intitule' => $c->intitule] : null;
    }

    private function compteParId(int $id): ?array
    {
        $c = DB::table('plan_comptables')->where('company_id', $this->companyId)->where('id', $id)->first(['id', 'numero_de_compte', 'intitule']);

        return $c ? ['id' => (int) $c->id, 'numero' => $c->numero_de_compte, 'intitule' => $c->intitule] : null;
    }

    private function tiers(string $code): ?array
    {
        $code = trim($code);
        $base = DB::table('plan_tiers')->where('company_id', $this->companyId);
        $t = (clone $base)->where('numero_de_tiers', $code)->first()
            ?? (clone $base)->where('numero_original', $code)->first();
        if (!$t) {
            $candidats = (clone $base)->whereRaw('LOWER(intitule) = ?', [mb_strtolower($code)])->limit(2)->get();
            $t = $candidats->count() === 1 ? $candidats->first() : null;
        }

        return $t ? ['id' => (int) $t->id, 'numero' => $t->numero_de_tiers, 'intitule' => $t->intitule, 'compte_general_id' => $t->compte_general ? (int) $t->compte_general : null] : null;
    }

    /**
     * @return array{0: bool, 1: array, 2: array} analytique, ventilations, erreurs
     */
    private function ventilations(array $compte, array $demandees, float $montant, string $ou): array
    {
        $this->comptesAnalytiques ??= app(ComptesAnalytiques::class)->pourSociete($this->companyId);
        $exige = array_key_exists($compte['id'], $this->comptesAnalytiques);

        $sources = [];
        foreach ($demandees as $v) {
            $v = is_array($v) ? $v : [];
            $sources[] = ['section' => $v['section'] ?? $v['section_id'] ?? $v['code'] ?? null, 'pourcentage' => (float) ($v['pourcentage'] ?? 0)];
        }
        if (!$sources && $exige) {
            foreach ($this->comptesAnalytiques[$compte['id']] as $regle) {
                $sources[] = ['section' => (int) $regle['section_id'], 'pourcentage' => (float) $regle['pourcentage']];
            }
        }

        if (!$sources) {
            if ($exige && DB::table('sections_analytiques')->where('company_id', $this->companyId)->whereNull('deleted_at')->exists()) {
                return [false, [], ["{$ou} : le compte {$compte['numero']} est en saisie analytique, précise ses ventilations (utilise lister_sections_analytiques)."]];
            }
            return [false, [], []];
        }

        $erreurs = [];
        $ventilations = [];
        $parAxe = [];
        foreach ($sources as $s) {
            $q = DB::table('sections_analytiques as s')->join('axes_analytiques as a', 'a.id', '=', 's.axe_id')
                ->where('s.company_id', $this->companyId)->whereNull('s.deleted_at');
            $sec = is_int($s['section']) || ctype_digit((string) $s['section'])
                ? (clone $q)->where('s.id', (int) $s['section'])->first(['s.id', 's.code', 's.libelle', 's.axe_id', 'a.libelle as axe'])
                : null;
            $sec ??= (clone $q)->where(fn ($w) => $w->where('s.code', (string) $s['section'])->orWhereRaw('LOWER(s.libelle) = ?', [mb_strtolower((string) $s['section'])]))
                ->first(['s.id', 's.code', 's.libelle', 's.axe_id', 'a.libelle as axe']);
            if (!$sec) {
                $erreurs[] = "{$ou} : section analytique « {$s['section']} » introuvable.";
                continue;
            }
            $parAxe[$sec->axe_id] = ($parAxe[$sec->axe_id] ?? 0) + $s['pourcentage'];
            $ventilations[] = [
                'section_id' => (int) $sec->id,
                'code' => $sec->code,
                'libelle' => $sec->libelle,
                'axe' => $sec->axe,
                'pourcentage' => round($s['pourcentage'], 2),
                'montant' => round($montant * $s['pourcentage'] / 100, 2),
            ];
        }
        foreach ($parAxe as $total) {
            if (abs($total - 100) > 0.05) {
                $erreurs[] = "{$ou} : les pourcentages d'un axe analytique doivent totaliser 100 % (actuellement " . round($total, 2) . ' %).';
                break;
            }
        }

        return [true, $ventilations, $erreurs];
    }
}
