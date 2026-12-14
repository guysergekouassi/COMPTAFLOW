<?php

namespace App\Services\Liasse;

use App\Models\ExerciceComptable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Colonne N-1 de la liasse reconstruite à partir des à-nouveaux de l'exercice N,
 * quand l'exercice précédent n'existe pas dans l'application (ou ne contient
 * aucune écriture).
 *
 * Les à-nouveaux sont les écritures marquées « report à nouveau » (is_ran, posé
 * par la clôture d'exercice et par l'import quand le journal est RAN, AN,
 * REPORT…) ou passées dans un journal d'à-nouveaux de l'entreprise (code RAN,
 * AN, REP… ou type « REPORT A NOUVEAU »).
 *
 * Limite : les à-nouveaux reprennent le bilan de clôture N-1 APRÈS affectation
 * du résultat. Le bilan d'ouverture reconstruit montre donc le résultat N-1
 * dans les réserves ou le report à nouveau (sauf s'il a été reporté au compte
 * 13), et le compte de résultat N-1 ne peut pas être reconstruit.
 *
 * Stockage : table liasse_ouvertures, une ligne par entreprise et par exercice.
 */
class OuvertureReconstruite
{
    public const TABLE = 'liasse_ouvertures';

    /** Codes de journal d'à-nouveaux (ceux que reconnaissent la clôture et l'import). */
    public const CODES_JOURNAL = ['RAN', 'AN', 'REP', 'REPORT', 'REPORTS', 'OUVERTURE', 'BILAN_OUV', 'BILA'];

    /** Types de journal d'à-nouveaux (paramétrage des journaux). */
    public const TYPES_JOURNAL = ['REPORT A NOUVEAU', 'REPORT À NOUVEAU', 'A NOUVEAU', 'À NOUVEAU', 'A-NOUVEAU', 'À-NOUVEAU'];

    /** Écart toléré entre débit et crédit (arrondis au franc). */
    public const TOLERANCE = 1.0;

    /** Étapes du processus, dans l'ordre. */
    public const ETAPES = [
        'lecture' => 'Lecture des à-nouveaux',
        'equilibre' => 'Contrôle d\'équilibre',
        'calcul' => 'Calcul du bilan d\'ouverture',
        'enregistrement' => 'Enregistrement',
    ];

    public function __construct(private LiasseSyscohada $liasse) {}

    public static function disponible(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    /** Exercice précédent de l'entreprise (celui qui fournit normalement la colonne N-1). */
    public static function precedent(ExerciceComptable $ex, int $companyId): ?ExerciceComptable
    {
        return ExerciceComptable::where('company_id', $companyId)
            ->where('id', '!=', $ex->id)
            ->whereDate('date_fin', '<', $ex->date_debut)
            ->orderByDesc('date_fin')->first();
    }

    /** L'exercice N-1 manque : absent de l'application, ou sans aucune écriture. */
    public static function n1Absent(?ExerciceComptable $precedent, int $companyId): bool
    {
        return !$precedent || !DB::table('ecriture_comptables')
            ->where('company_id', $companyId)->where('exercices_comptables_id', $precedent->id)->exists();
    }

    /** Journaux d'à-nouveaux de l'entreprise : id => code. */
    public function journaux(int $companyId): array
    {
        $out = [];
        foreach (DB::table('code_journals')->where('company_id', $companyId)->get(['id', 'code_journal', 'type']) as $j) {
            $code = strtoupper(trim((string) $j->code_journal));
            $type = strtoupper(trim((string) $j->type));
            if (in_array($code, self::CODES_JOURNAL, true) || in_array($type, self::TYPES_JOURNAL, true)) {
                $out[(int) $j->id] = (string) $j->code_journal;
            }
        }

        return $out;
    }

    /**
     * Les à-nouveaux de l'exercice, en balance : numero => [numero, intitule, debit, credit, solde],
     * avec les totaux, le nombre d'écritures, les journaux lus et une empreinte.
     */
    public function aNouveaux(ExerciceComptable $ex, int $companyId): array
    {
        $journaux = $this->journaux($companyId);
        $rows = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $ex->id)
            ->where(function ($q) use ($journaux) {
                $q->where('e.is_ran', 1);
                if ($journaux) {
                    $q->orWhereIn('e.code_journal_id', array_keys($journaux));
                }
            })
            ->groupBy('p.numero_de_compte', 'p.intitule', 'j.code_journal')
            ->selectRaw('p.numero_de_compte as numero, p.intitule, j.code_journal as journal, COUNT(*) as n, SUM(e.debit) as debit, SUM(e.credit) as credit')
            ->orderBy('p.numero_de_compte')
            ->get();

        $balance = [];
        $codes = [];
        $nb = 0;
        foreach ($rows as $r) {
            $num = (string) $r->numero;
            $nb += (int) $r->n;
            if ($r->journal !== null && $r->journal !== '') {
                $codes[(string) $r->journal] = true;
            }
            $balance[$num] ??= ['numero' => $num, 'intitule' => $r->intitule, 'debit' => 0.0, 'credit' => 0.0];
            $balance[$num]['debit'] += (float) $r->debit;
            $balance[$num]['credit'] += (float) $r->credit;
        }
        $debit = $credit = 0.0;
        foreach ($balance as &$a) {
            $a['debit'] = round($a['debit'], 2);
            $a['credit'] = round($a['credit'], 2);
            $a['solde'] = round($a['debit'] - $a['credit'], 2);
            $debit += $a['debit'];
            $credit += $a['credit'];
        }
        unset($a);
        ksort($balance, SORT_STRING);
        $gestion = array_values(array_filter(array_keys($balance), fn ($n) => in_array(((string) $n)[0] ?? '', ['6', '7', '8'], true) && abs($balance[$n]['solde']) >= 0.005));

        return [
            'balance' => $balance,
            'nb_ecritures' => $nb,
            'nb_comptes' => count($balance),
            'debit' => round($debit, 2),
            'credit' => round($credit, 2),
            'ecart' => round($debit - $credit, 2),
            'journaux' => array_keys($codes),
            'gestion' => $gestion,
            'empreinte' => self::empreinte($balance),
        ];
    }

    public static function empreinte(array $balance): string
    {
        ksort($balance, SORT_STRING);

        return sha1(implode('|', array_map(fn ($a) => $a['numero'] . ':' . number_format((float) $a['debit'], 2, '.', '') . ':' . number_format((float) $a['credit'], 2, '.', ''), $balance)));
    }

    /** À-nouveaux exploitables : présents et équilibrés. */
    public static function exploitables(array $an): bool
    {
        return $an['nb_ecritures'] > 0 && abs($an['ecart']) <= self::TOLERANCE;
    }

    /** Bilan d'ouverture (format LiasseSyscohada::bilan) d'une balance d'à-nouveaux. */
    public function bilan(array $balance, int $companyId): array
    {
        return $this->liasse->bilan(null, $companyId, $balance);
    }

    public static function tresorerie(array $bilan): float
    {
        return round((float) $bilan['actif']['BT']['net'] - (float) $bilan['passif']['DT']['net'], 2);
    }

    /** Reconstruction enregistrée pour l'entreprise et l'exercice, ou null. */
    public function lire(int $companyId, int $exerciceId): ?array
    {
        if (!self::disponible()) {
            return null;
        }
        $r = DB::table(self::TABLE)->where('company_id', $companyId)->where('exercice_id', $exerciceId)->first();
        if (!$r) {
            return null;
        }
        $balance = json_decode((string) $r->balance, true);
        $u = $r->user_id ? DB::table('users')->where('id', $r->user_id)->first(['name', 'last_name']) : null;
        $auteur = $u ? trim($u->name . ' ' . $u->last_name) : null;

        return [
            'balance' => is_array($balance) ? $balance : [],
            'debit' => (float) $r->total_debit,
            'credit' => (float) $r->total_credit,
            'nb_ecritures' => (int) $r->nb_ecritures,
            'nb_comptes' => (int) $r->nb_comptes,
            'tresorerie' => (float) $r->tresorerie,
            'total_bilan' => (float) $r->total_bilan,
            'journaux' => $r->journaux ? explode(',', $r->journaux) : [],
            'empreinte' => $r->empreinte,
            'auteur' => $auteur ?: null,
            'le' => \Carbon\Carbon::parse($r->updated_at ?? $r->created_at),
        ];
    }

    public function annuler(int $companyId, int $exerciceId): bool
    {
        return self::disponible() && DB::table(self::TABLE)->where('company_id', $companyId)->where('exercice_id', $exerciceId)->delete() > 0;
    }

    /**
     * Exécute une étape du processus. Chaque étape refait les précédentes sur les
     * données du moment (rien n'est conservé entre deux appels) : l'enregistrement
     * n'a lieu que si la lecture, l'équilibre et le calcul sont satisfaits.
     *
     * @return array{ok: bool, etape: string, titre: string, message: string, import: bool}
     */
    public function etape(string $etape, ExerciceComptable $ex, int $companyId, ?int $userId = null): array
    {
        abort_unless(isset(self::ETAPES[$etape]), 422, 'Étape inconnue.');
        $fmt = fn ($v) => number_format((float) $v, 0, ',', ' ');
        $res = fn (bool $ok, string $message, bool $import = false) => ['ok' => $ok, 'etape' => $etape, 'titre' => self::ETAPES[$etape], 'message' => $message, 'import' => $import];

        if (!self::disponible()) {
            return $res(false, 'La reconstruction n\'est pas encore installée sur ce serveur (migration à exécuter).');
        }
        if (!self::n1Absent(self::precedent($ex, $companyId), $companyId)) {
            return $res(false, 'L\'exercice précédent existe dans l\'application et contient des écritures : la colonne N-1 vient de lui, la reconstruction est inutile.');
        }

        // 1. Lecture
        $an = $this->aNouveaux($ex, $companyId);
        if ($an['nb_ecritures'] === 0) {
            return $this->refus($res, 'Aucune écriture d\'à-nouveaux dans l\'exercice ' . $ex->intitule . ' (journal RAN ou écritures « report à nouveau ») : la reconstruction n\'est pas possible. Importez la balance (ou les à-nouveaux) des exercices précédents.', 'lecture', $etape);
        }
        if ($etape === 'lecture') {
            return $res(true, $an['nb_ecritures'] . ' écriture(s) d\'à-nouveaux sur ' . $an['nb_comptes'] . ' compte(s)'
                . ($an['journaux'] ? ', journal ' . implode(', ', $an['journaux']) : '') . '.');
        }

        // 2. Équilibre
        if (abs($an['ecart']) > self::TOLERANCE) {
            return $this->refus($res, 'Les à-nouveaux sont déséquilibrés : débit ' . $fmt($an['debit']) . ' ≠ crédit ' . $fmt($an['credit'])
                . ' (écart ' . $fmt($an['ecart']) . '). La reconstruction ne serait pas fiable : corrigez les à-nouveaux ou importez la balance de clôture N-1.', 'equilibre', $etape);
        }
        if ($etape === 'equilibre') {
            return $res(true, 'Débit = crédit = ' . $fmt($an['debit']) . ' FCFA.');
        }

        // 3. Calcul du bilan d'ouverture (comptes de bilan seulement)
        $balance = array_filter($an['balance'], fn ($a) => !in_array(((string) $a['numero'])[0] ?? '', ['6', '7', '8'], true));
        $bilan = $this->bilan($balance, $companyId);
        $actif = (float) $bilan['actif']['BZ']['net'];
        $passif = (float) $bilan['passif']['DZ']['net'];
        if (abs($actif - $passif) > self::TOLERANCE) {
            $pourquoi = [];
            if ($an['gestion']) {
                $pourquoi[] = 'comptes de gestion dans les à-nouveaux : ' . implode(', ', array_slice($an['gestion'], 0, 6));
            }
            if ($bilan['nonRattaches']) {
                $pourquoi[] = 'comptes sans poste du bilan : ' . implode(', ', array_slice(array_column($bilan['nonRattaches'], 'numero'), 0, 6));
            }

            return $this->refus($res, 'Le bilan d\'ouverture ne s\'équilibre pas (actif ' . $fmt($actif) . ' ≠ passif ' . $fmt($passif) . ')'
                . ($pourquoi ? ' : ' . implode(' ; ', $pourquoi) : '') . '. Corrigez les à-nouveaux ou importez la balance de clôture N-1.', 'calcul', $etape);
        }
        if ($etape === 'calcul') {
            return $res(true, 'Total du bilan ' . $fmt($actif) . ' FCFA, trésorerie d\'ouverture ' . $fmt(self::tresorerie($bilan)) . ' FCFA.');
        }

        // 4. Enregistrement
        DB::table(self::TABLE)->updateOrInsert(
            ['company_id' => $companyId, 'exercice_id' => $ex->id],
            [
                'balance' => json_encode($balance, JSON_UNESCAPED_UNICODE),
                'total_debit' => $an['debit'], 'total_credit' => $an['credit'],
                'nb_ecritures' => $an['nb_ecritures'], 'nb_comptes' => count($balance),
                'tresorerie' => self::tresorerie($bilan), 'total_bilan' => $actif,
                'journaux' => $an['journaux'] ? mb_substr(implode(',', $an['journaux']), 0, 250) : null,
                'empreinte' => self::empreinte($balance),
                'user_id' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]
        );

        return $res(true, 'Colonne N-1 reconstruite le ' . now()->format('d/m/Y à H:i') . '.');
    }

    /** Toutes les étapes à la suite : la dernière exécutée (la première refusée, ou l'enregistrement). */
    public function reconstruire(ExerciceComptable $ex, int $companyId, ?int $userId = null): array
    {
        $r = null;
        foreach (array_keys(self::ETAPES) as $e) {
            $r = $this->etape($e, $ex, $companyId, $userId);
            if (!$r['ok']) {
                break;
            }
        }

        return $r;
    }

    /** Refus : le message de l'étape qui échoue (les étapes suivantes échouent de la même façon). */
    private function refus(\Closure $res, string $message, string $etapeFautive, string $demandee): array
    {
        $r = $res(false, $message, true);
        $r['etape'] = $etapeFautive;
        $r['titre'] = self::ETAPES[$etapeFautive];

        return $r;
    }
}
