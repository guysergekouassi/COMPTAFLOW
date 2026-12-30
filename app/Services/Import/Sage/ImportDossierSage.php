<?php

namespace App\Services\Import\Sage;

use App\Models\ArchivedRecord;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Models\JournalSaisi;
use App\Models\User;
use App\Scopes\TenantScope;
use App\Services\Analytique\ComptesAnalytiques;
use App\Services\ExerciceActif;
use App\Services\ImmobilisationService;
use App\Services\NumerotationSaisie;
use App\Services\SuppressionTracee;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Import d'un dossier Sage 100 (.mae) déposé en une fois, et redéposé pour
 * mettre à jour.
 *
 * Le navigateur lit le fichier (public/js/sage-mae/lecteur-mae.js) et n'envoie
 * que ce qui a changé, par lots. Ici, dans l'ordre : état du dossier (rien
 * n'est écrit), exercices, comptes, tiers, journaux, sections, écritures,
 * puis contrôle des totaux.
 *
 * Chaque lot est une transaction faite de pièces entières et équilibrées. Un
 * import interrompu ne laisse donc jamais une moitié de pièce, et déposer le
 * même fichier à nouveau reprend là où il s'était arrêté.
 *
 * Une écriture se reconnaît par l'exercice et son n° interne dans Sage
 * (cle_sage), et par ce qu'elle contenait au dernier dépôt (empreinte_sage) :
 *   - même empreinte : ignorée, même si on l'a complétée dans ComptaFlow ;
 *   - autre empreinte : mise à jour, sans toucher au poste de trésorerie ni au flux ;
 *   - déjà là par l'import fichier par fichier : reconnue, jamais doublée ;
 *   - disparue de Sage : retirée seulement si la personne le demande.
 *
 * Aucun montant n'est arrondi : ils arrivent en texte, au centime.
 */
final class ImportDossierSage
{
    public const TYPE = 'sage_mae';

    private ReferentielSage $referentiel;

    public function __construct(private Company $company, private User $user)
    {
        $this->referentiel = new ReferentielSage($company, (int) $user->id);
    }

    public function referentiel(): ReferentielSage
    {
        return $this->referentiel;
    }

    // ─────────────────────────────────────────────────────────────
    // 1. État du dossier : rien n'est écrit
    // ─────────────────────────────────────────────────────────────

    /**
     * Ce que ComptaFlow sait déjà de ce dossier Sage.
     *
     * @param array<int, array{debut: string, fin: string, premier: ?string, dernier: ?string}> $exercices
     */
    public function etat(string $nomDuDossier, array $exercices): array
    {
        $reponse = [];
        foreach ($exercices as $x) {
            [$exercice, $statut] = $this->exercicePour($x);
            $etat = ['statut' => $statut, 'intitule' => $exercice?->intitule, 'connues' => (object) [], 'presentes' => [], 'autres' => 0, 'reports' => 0];
            if ($exercice && in_array($statut, ['ouvert', 'cloture'], true)) {
                // Colonnes nommées avec leur table : la jointure plus bas en a d'homonymes.
                $base = DB::table('ecriture_comptables')->where('ecriture_comptables.company_id', $this->company->id)
                    ->where('ecriture_comptables.exercices_comptables_id', $exercice->id);
                $prefixe = $exercice->id . '|';
                $connues = [];
                foreach ((clone $base)->whereNotNull('cle_sage')->pluck('empreinte_sage', 'cle_sage') as $cle => $empreinte) {
                    $connues[substr((string) $cle, strlen($prefixe))] = $empreinte;
                }
                $etat['connues'] = (object) $connues;
                $ailleurs = (clone $base)->whereNull('cle_sage');
                $etat['reports'] = (clone $ailleurs)->where('is_ran', true)->count();
                if ($statut === 'ouvert') {
                    $etat['presentes'] = (clone $ailleurs)->whereNull('cle_selflow')
                        ->join('plan_comptables as p', 'p.id', '=', 'ecriture_comptables.plan_comptable_id')
                        ->get(['ecriture_comptables.date', 'p.numero_de_compte', 'p.numero_original', 'ecriture_comptables.debit', 'ecriture_comptables.credit'])
                        ->map(fn ($e) => substr((string) $e->date, 0, 10) . '|' . (trim((string) $e->numero_original) ?: $e->numero_de_compte)
                            . '|' . self::decimal($e->debit) . '|' . self::decimal($e->credit))->all();
                    $etat['autres'] = (clone $ailleurs)->count();
                }
            }
            $reponse[] = $etat;
        }

        return [
            'exercices' => $reponse,
            'entreprise' => $this->company->company_name,
            'nom_proche' => self::nomsProches($nomDuDossier, (string) $this->company->company_name),
            'premier_depot' => !DB::table('sage_correspondances')->where('company_id', $this->company->id)->exists(),
            'chiffres_compte' => (int) ($this->company->account_digits ?: 8),
        ];
    }

    /** @return array{0: ?ExerciceComptable, 1: string} */
    private function exercicePour(array $x): array
    {
        $premier = $x['premier'] ?? null ?: $x['debut'];
        $dernier = $x['dernier'] ?? null ?: $x['fin'];
        $touches = $this->exercices()->whereDate('date_debut', '<=', $x['fin'])->whereDate('date_fin', '>=', $x['debut'])->get();
        $contient = $touches->first(fn ($e) => $e->date_debut->toDateString() <= $premier && $e->date_fin->toDateString() >= $dernier);
        if ($contient) {
            return [$contient, $contient->cloturer ? 'cloture' : 'ouvert'];
        }
        if ($touches->isNotEmpty()) {
            return [$touches->first(), 'chevauche'];
        }
        if ((int) substr($x['debut'], 0, 4) > now()->year + 1) {
            return [null, 'trop_loin'];
        }

        return [null, $this->user->hasPermission('compta.create') ? 'a_creer' : 'non_autorise'];
    }

    private function exercices()
    {
        return ExerciceComptable::withoutGlobalScopes()->where('company_id', $this->company->id);
    }

    /** « NEGOCE DU LAC SARL » et « Négoce du Lac » : le même dossier, au vu d'un mot distinctif commun. */
    public static function nomsProches(string $a, string $b): bool
    {
        $mots = function (string $s): array {
            $s = strtoupper((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s));
            $vides = ['SARL', 'SARLU', 'SUARL', 'SAS', 'SASU', 'ETS', 'STE', 'SOCIETE', 'COMPAGNIE', 'GROUPE', 'ENTREPRISE',
                'COTE', 'IVOIRE', 'DES', 'LES', 'THE', 'AND', 'COMPTA', 'COMPTABILITE', 'DISTRIBUTION', 'SERVICES', 'SERVICE',
                'GENERALE', 'GENERAL', 'COMMERCE', 'INTERNATIONAL', 'CABINET', 'CENTRE', 'ABIDJAN', 'TEST'];

            return array_diff(array_filter(preg_split('/[^A-Z0-9]+/', $s) ?: [], fn ($m) => strlen($m) >= 3), $vides);
        };

        return array_intersect($mots($a), $mots($b)) !== [];
    }

    // ─────────────────────────────────────────────────────────────
    // 2. Ouverture de l'import
    // ─────────────────────────────────────────────────────────────

    /**
     * @param array<int, array{debut: string, fin: string, premier: ?string, dernier: ?string, regle?: ?string}> $exercices
     * @return array{import: ImportStaging, crees: string[]}
     */
    public function ouvrir(string $fichier, string $nom, array $exercices): array
    {
        return DB::transaction(function () use ($fichier, $nom, $exercices) {
            $cibles = $crees = [];
            foreach ($exercices as $x) {
                [$exercice, $statut] = $this->exercicePour($x);
                if ($statut === 'a_creer' && ($x['regle'] ?? null) !== 'tout') {
                    $exercice = $this->creerExercice($x['debut'], $x['fin']);
                    $crees[] = $exercice->intitule;
                    $statut = 'ouvert';
                }
                $cibles[] = $statut === 'ouvert' && ($x['regle'] ?? null) !== 'tout' ? (int) $exercice->id : null;
            }

            // Un dépôt interrompu se poursuit sous le même numéro d'import :
            // son annulation retirera bien tout ce qu'il a créé.
            $import = ImportStaging::where('company_id', $this->company->id)->where('type', self::TYPE)
                ->where('status', 'processing')->latest('id')->first();
            $suivi = ['nom' => mb_substr($nom, 0, 60), 'exercices' => $cibles, 'compte' => $import ? data_get($import->metadata, 'sage.compte', []) : []];
            $valeurs = [
                'company_id' => $this->company->id, 'user_id' => $this->user->id, 'exercice_id' => null,
                'source' => 'mae', 'type' => self::TYPE, 'file_name' => mb_substr($fichier, 0, 250), 'status' => 'processing',
                'error_log' => null, 'metadata' => ['commit_status' => 'processing', 'sage' => $suivi],
            ];
            $import ? $import->update($valeurs) : $import = ImportStaging::create($valeurs);

            return ['import' => $import, 'crees' => $crees];
        });
    }

    private function creerExercice(string $debut, string $fin): ExerciceComptable
    {
        $exercice = ExerciceComptable::create([
            'company_id' => $this->company->id, 'user_id' => $this->user->id,
            'intitule' => 'EXERCICE ' . substr($debut, 0, 4), 'date_debut' => $debut, 'date_fin' => $fin,
            'nombre_journaux_saisis' => 0, 'cloturer' => 0, 'is_active' => 0,
        ]);
        app(ImmobilisationService::class)->syncOrphanAmortissements($exercice);
        // L'année sur laquelle la personne travaille ne change pas ; un dossier
        // neuf en reçoit une par défaut.
        ExerciceActif::garantirParDefaut($this->company->id);

        return $exercice;
    }

    /** Après les journaux : les journaux saisis de chaque mois de chaque exercice. */
    public function ouvrirLesJournaux(ImportStaging $import): void
    {
        foreach ($this->exercices()->whereIn('id', array_filter($this->cibles($import)))->get() as $exercice) {
            $exercice->syncJournaux();
        }
    }

    /** @return array<int, ?int> indice de l'exercice dans le fichier => id */
    private function cibles(ImportStaging $import): array
    {
        return array_map(fn ($id) => $id ? (int) $id : null, data_get($import->metadata, 'sage.exercices', []));
    }

    // ─────────────────────────────────────────────────────────────
    // 3. Écritures
    // ─────────────────────────────────────────────────────────────

    /**
     * Un lot de pièces entières.
     *
     * @param array<int, array{0: int, 1: array}> $pieces [indice de l'exercice, lignes]
     *   ligne : [clé, empreinte, journal, date, pièce, référence, compte, tiers, libellé, sens, montant, report, ventilations?]
     */
    public function ecritures(ImportStaging $import, array $pieces): array
    {
        $bilan = ['creees' => 0, 'modifiees' => 0, 'reconnues' => 0, 'identiques' => 0, 'rapprochees' => 0, 'refusees' => 0, 'ventilations' => 0];
        $erreurs = [];
        $comptes = $this->referentiel->correspondances('compte');
        $tiers = $this->referentiel->correspondances('tiers');
        $journaux = $this->referentiel->correspondances('journal');
        $sections = $this->referentiel->correspondances('section');

        DB::transaction(function () use ($import, $pieces, $comptes, $tiers, $journaux, $sections, &$bilan, &$erreurs) {
            $ouverts = $this->exercices()->whereIn('id', array_filter($this->cibles($import)))->where('cloturer', 0)
                ->lockForUpdate()->get()->keyBy('id');

            // ── Contrôle, puis mise en forme de chaque pièce ──
            $aFaire = $parExercice = [];
            foreach ($pieces as $piece) {
                $exercice = $ouverts->get($this->cibles($import)[(int) ($piece[0] ?? -1)] ?? 0);
                [$lignes, $erreur] = $this->preparer((array) ($piece[1] ?? []), $exercice, $comptes, $tiers, $journaux, $sections);
                if ($erreur) {
                    $bilan['refusees'] += count((array) ($piece[1] ?? []));
                    $erreurs[] = $erreur;
                    continue;
                }
                $aFaire[] = [$exercice, $lignes];
                foreach ($lignes as $l) {
                    $parExercice[$exercice->id][$l['date']] = true;
                }
            }

            $cles = array_merge([], ...array_map(fn ($p) => array_column($p[1], 'cle_sage'), $aFaire));
            $connues = collect();
            foreach (array_chunk($cles, 900) as $lot) {
                $connues = $connues->concat(DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                    ->whereIn('cle_sage', $lot)->get());
            }
            $connues = $connues->keyBy('cle_sage');
            $anciennes = $this->sansCle($parExercice);

            $nouvelles = $ventiler = $comptesVentiles = $saisies = [];
            foreach ($aFaire as [$exercice, $lignes]) {
                $dejaLa = array_filter(array_map(fn ($l) => $connues->get($l['cle_sage']), $lignes));

                // Pièce entière déjà importée fichier par fichier : reconnue, pas doublée.
                if (!$dejaLa && ($memes = $this->reconnaitre($lignes, $anciennes))) {
                    foreach ($lignes as $i => $l) {
                        DB::table('ecriture_comptables')->where('id', $memes[$i])
                            ->update(['cle_sage' => $l['cle_sage'], 'empreinte_sage' => $l['empreinte_sage']]);
                    }
                    $bilan['reconnues'] += count($lignes);
                    continue;
                }

                $numero = $this->numeroDeSaisie($lignes, $connues, $exercice);
                $communs = array_unique(array_column($lignes, 'n_saisie_user'));
                $numeroUtilisateur = count($communs) === 1 && $communs[0] !== '' ? $communs[0] : null;

                foreach ($lignes as $l) {
                    $ventilations = $l['ventilations'];
                    unset($l['ventilations']);
                    $l['n_saisie'] = $numero;
                    $l['n_saisie_user'] = $numeroUtilisateur;
                    $ancienne = $connues->get($l['cle_sage']);

                    if ($ancienne && $ancienne->empreinte_sage === $l['empreinte_sage']) {
                        if ($ancienne->n_saisie !== $numero) {
                            DB::table('ecriture_comptables')->where('id', $ancienne->id)->update(['n_saisie' => $numero, 'updated_at' => now()]);
                        }
                        $bilan['identiques']++;
                        continue;
                    }

                    $mois = (int) $exercice->id . '|' . $l['code_journal_id'] . '|' . substr($l['date'], 0, 7);
                    $l['journaux_saisis_id'] = $saisies[$mois] ??= (int) JournalSaisi::withoutGlobalScopes()->firstOrCreate([
                        'annee' => (int) substr($l['date'], 0, 4), 'mois' => (int) substr($l['date'], 5, 2),
                        'exercices_comptables_id' => $exercice->id, 'code_journals_id' => $l['code_journal_id'], 'company_id' => $this->company->id,
                    ], ['user_id' => $this->user->id])->id;
                    $l['plan_analytique'] = $ventilations ? 1 : 0;
                    if ($ventilations) {
                        $ventiler[$l['cle_sage']] = $ventilations;
                        $comptesVentiles[] = $l['plan_comptable_id'];
                    }

                    if ($ancienne) {
                        $change = (int) $ancienne->plan_comptable_id !== $l['plan_comptable_id']
                            || self::decimal($ancienne->debit) !== $l['debit'] || self::decimal($ancienne->credit) !== $l['credit'];
                        if ($change && ($ancienne->lettrage_id || $this->estLiee((int) $ancienne->id))) {
                            $bilan['rapprochees']++;
                        }
                        DB::table('ventilations_analytiques')->where('ecriture_id', $ancienne->id)->delete();
                        DB::table('ecriture_comptables')->where('id', $ancienne->id)->update($l + ['updated_at' => now()]);
                        $bilan['modifiees']++;
                        continue;
                    }

                    $nouvelles[] = $l + [
                        'exercices_comptables_id' => $exercice->id, 'company_id' => $this->company->id, 'user_id' => $this->user->id,
                        'statut' => 'approved', 'import_staging_id' => $import->id, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }

            foreach (array_chunk($nouvelles, 500) as $lot) {
                DB::table('ecriture_comptables')->insert($lot);
            }
            $bilan['creees'] += count($nouvelles);
            $bilan['ventilations'] += $this->ventiler($ventiler);
            app(ComptesAnalytiques::class)->marquer($this->company->id, $comptesVentiles);
            $this->compter($import, $bilan, $erreurs);
        });
        NumerotationSaisie::oublierReservations();

        return $bilan + ['erreurs' => array_slice($erreurs, 0, 20)];
    }

    /** @return array{0: array, 1: ?string} les lignes prêtes, ou ce qui empêche de reprendre la pièce */
    private function preparer(array $lignes, ?ExerciceComptable $exercice, array $comptes, array $tiers, array $journaux, array $sections): array
    {
        $premiere = (array) ($lignes[0] ?? []);
        $nom = sprintf('Pièce %s du %s, journal %s', ($premiere[4] ?? '') !== '' ? $premiere[4] : 'sans numéro',
            implode('/', array_reverse(explode('-', (string) ($premiere[3] ?? '')))), $premiere[2] ?? '?');
        if (!$exercice) {
            return [[], "$nom : son exercice est clôturé ou n'a pas été ouvert."];
        }
        $debut = $exercice->date_debut->toDateString();
        $fin = $exercice->date_fin->toDateString();
        $pretes = [];
        $solde = 0;
        foreach ($lignes as $l) {
            if (!is_array($l) || count($l) < 12 || !preg_match('/^[nc][0-9a-z-]{1,30}$/', (string) $l[0]) || !preg_match('/^[0-9a-z]{1,20}$/', (string) $l[1])) {
                return [[], "$nom : ligne illisible."];
            }
            [$cle, $empreinte, $journal, $date, $piece, $reference, $compte, $codeTiers, $libelle, $sens, $montant, $report] = $l;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date) || $date < $debut || $date > $fin) {
                return [[], "$nom : une date est hors de l'exercice."];
            }
            if (!preg_match('/^-?\d{1,13}\.\d{2}$/', (string) $montant)) {
                return [[], "$nom : un montant ne peut pas être repris tel quel ($montant)."];
            }
            $compteId = $comptes[self::code($compte)] ?? null;
            $journalId = $journaux[self::code($journal)] ?? null;
            if (!$compteId || !$journalId) {
                return [[], $compteId ? "$nom : journal $journal introuvable." : "$nom : compte $compte introuvable."];
            }
            $tiersId = trim((string) $codeTiers) !== '' ? ($tiers[self::code($codeTiers)] ?? null) : null;
            if (trim((string) $codeTiers) !== '' && !$tiersId) {
                return [[], "$nom : tiers $codeTiers introuvable."];
            }
            $ventilations = [];
            foreach ((array) ($l[12] ?? []) as $v) {
                $section = $sections[(int) ($v[0] ?? 0) . '|' . self::code($v[1] ?? '')] ?? null;
                if (!$section || !preg_match('/^-?\d{1,13}\.\d{2}$/', (string) ($v[2] ?? ''))) {
                    return [[], "$nom : section analytique " . ($v[1] ?? '?') . ' introuvable.'];
                }
                $ventilations[] = [$section, (string) $v[2], (string) $montant];
            }
            $solde += (int) str_replace('.', '', (string) $montant) * ((int) $sens === 1 ? -1 : 1);
            $pretes[] = [
                'cle_sage' => $exercice->id . '|' . $cle, 'empreinte_sage' => (string) $empreinte, 'date' => $date,
                'n_saisie_user' => trim((string) $piece),
                'reference_piece' => trim((string) $reference) !== '' ? mb_substr(trim((string) $reference), 0, 255) : 'IMPORT',
                'plan_comptable_id' => $compteId, 'plan_tiers_id' => $tiersId, 'code_journal_id' => $journalId,
                'description_operation' => mb_strtoupper(trim((string) $libelle)) ?: 'IMPORT SAGE',
                'debit' => (int) $sens === 1 ? '0.00' : (string) $montant, 'credit' => (int) $sens === 1 ? (string) $montant : '0.00',
                'is_ran' => $report ? 1 : 0, 'ventilations' => $ventilations,
            ];
        }
        if (!$pretes) {
            return [[], "$nom : aucune ligne."];
        }

        return $solde === 0 ? [$pretes, null] : [[], "$nom : débit et crédit ne sont pas égaux."];
    }

    /** Les écritures sans clé Sage, aux dates de ce lot : candidates à la reconnaissance. */
    private function sansCle(array $datesParExercice): array
    {
        $sac = [];
        foreach ($datesParExercice as $exerciceId => $dates) {
            foreach (array_chunk(array_keys($dates), 400) as $lot) {
                $lignes = DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                    ->where('exercices_comptables_id', $exerciceId)->whereNull('cle_sage')->whereNull('cle_selflow')
                    ->whereIn('date', $lot)->orderBy('id')->get(['id', 'date', 'code_journal_id', 'plan_comptable_id', 'debit', 'credit']);
                foreach ($lignes as $e) {
                    $sac[self::signature($e->date, $e->code_journal_id, $e->plan_comptable_id, $e->debit, $e->credit)][] = (int) $e->id;
                }
            }
        }

        return $sac;
    }

    private static function signature($date, $journal, $compte, $debit, $credit): string
    {
        return implode('|', [substr((string) $date, 0, 10), (int) $journal, (int) $compte, self::decimal($debit), self::decimal($credit)]);
    }

    /**
     * Toutes les lignes de la pièce existent-elles déjà (date, journal, compte,
     * montant) ? Une seule qui manque, et la pièce est nouvelle.
     *
     * @return int[]|null l'écriture qui répond à chaque ligne
     */
    private function reconnaitre(array $lignes, array &$sac): ?array
    {
        if (!$sac) {
            return null;
        }
        $essai = $sac;
        $ids = [];
        foreach ($lignes as $i => $l) {
            $t = self::signature($l['date'], $l['code_journal_id'], $l['plan_comptable_id'], $l['debit'], $l['credit']);
            if (empty($essai[$t])) {
                return null;
            }
            $ids[$i] = array_shift($essai[$t]);
        }
        $sac = $essai;

        return $ids;
    }

    /** Une pièce déjà connue garde son numéro ; sinon le suivant du jour. */
    private function numeroDeSaisie(array $lignes, $connues, ExerciceComptable $exercice): string
    {
        $stables = $changees = [];
        foreach ($lignes as $l) {
            if ($e = $connues->get($l['cle_sage'])) {
                $e->empreinte_sage === $l['empreinte_sage'] ? $stables[] = $e->n_saisie : $changees[] = $e->n_saisie;
            }
        }
        if ($stables) {
            $nb = array_count_values($stables);
            arsort($nb);

            return (string) array_key_first($nb);
        }
        // Rien que des lignes changées : leur ancien numéro ne sert que s'il
        // n'appartient pas aussi à d'autres écritures.
        $cles = array_column($lignes, 'cle_sage');
        foreach (array_unique($changees) as $numero) {
            $partage = DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                ->where('exercices_comptables_id', $exercice->id)->where('n_saisie', $numero)
                ->where(fn ($q) => $q->whereNull('cle_sage')->orWhereNotIn('cle_sage', $cles))->exists();
            if (!$partage) {
                return (string) $numero;
            }
        }

        return NumerotationSaisie::global($this->company->id, $exercice->id, $lignes[0]['date']);
    }

    /** @param array<string, array<int, array{0: int, 1: string, 2: string}>> $parCle */
    private function ventiler(array $parCle): int
    {
        $n = 0;
        foreach (array_chunk($parCle, 500, true) as $lot) {
            $ids = DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                ->whereIn('cle_sage', array_map('strval', array_keys($lot)))->pluck('id', 'cle_sage');
            $lignes = [];
            foreach ($lot as $cle => $ventilations) {
                foreach ($ventilations as [$section, $montant, $total]) {
                    $part = (float) $total != 0.0 ? abs((float) $montant) / abs((float) $total) * 100 : 100;
                    $lignes[] = [
                        'ecriture_id' => $ids[$cle], 'section_id' => $section, 'montant' => $montant,
                        'pourcentage' => min(999.99, round($part, 2)), 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
            }
            foreach (array_chunk($lignes, 1000) as $paquet) {
                DB::table('ventilations_analytiques')->insert($paquet);
            }
            $n += count($lignes);
        }

        return $n;
    }

    /** Pointée au rapprochement, ou origine d'une immobilisation ou d'un amortissement. */
    private function estLiee(int $ecritureId): bool
    {
        return DB::table('pointages_rapprochement')->where('ecriture_comptable_id', $ecritureId)->exists()
            || DB::table('immobilisations')->where('ecriture_id', $ecritureId)->exists()
            || DB::table('amortissements')->where('ecriture_comptable_id', $ecritureId)->exists();
    }

    private function compter(ImportStaging $import, array $bilan, array $erreurs = []): void
    {
        $import->refresh();
        $meta = $import->metadata ?? [];
        foreach ($bilan as $cle => $n) {
            data_set($meta, "sage.compte.$cle", (int) data_get($meta, "sage.compte.$cle", 0) + (int) $n);
        }
        if ($erreurs) {
            data_set($meta, 'sage.erreurs', array_slice(array_merge(data_get($meta, 'sage.erreurs', []), $erreurs), 0, 50));
        }
        $import->update(['metadata' => $meta]);
    }

    // ─────────────────────────────────────────────────────────────
    // 4. Fin : écritures supprimées dans Sage, contrôle, rapport
    // ─────────────────────────────────────────────────────────────

    /**
     * @param array<int, string[]> $disparues indice d'exercice => clés absentes du fichier
     * @param array<int, array<string, array{0: int, 1: string, 2: string}>> $totaux indice d'exercice => journal => [lignes, débit, crédit]
     */
    public function terminer(ImportStaging $import, array $disparues, bool $retirer, array $totaux, array $remarques, array $referentiel): array
    {
        $cibles = $this->cibles($import);
        $retirees = ['retirees' => 0, 'gardees' => 0];
        $restantes = 0;
        foreach ($disparues as $x => $cles) {
            if (!($cibles[$x] ?? null)) {
                continue;
            }
            if ($retirer) {
                $fait = $this->retirer($import, $cibles[$x], $cles);
                $retirees['retirees'] += $fait['retirees'];
                $retirees['gardees'] += $fait['gardees'];
            } else {
                $restantes += count($cles);
            }
        }

        $ecarts = $this->controler($cibles, $totaux);
        $import->refresh();
        $compte = data_get($import->metadata, 'sage.compte', []) + ['creees' => 0, 'modifiees' => 0, 'reconnues' => 0, 'identiques' => 0, 'rapprochees' => 0, 'refusees' => 0, 'ventilations' => 0];
        $erreurs = data_get($import->metadata, 'sage.erreurs', []);
        $debit = $credit = 0.0;
        foreach ($totaux as $x => $parJournal) {
            foreach (($cibles[$x] ?? null) ? $parJournal : [] as $t) {
                $debit += (float) $t[1];
                $credit += (float) $t[2];
            }
        }

        $avertissements = array_map(fn ($r) => mb_substr((string) $r, 0, 300), array_slice($remarques, 0, 20));
        if ($restantes) {
            $avertissements[] = "$restantes écriture(s) supprimée(s) dans Sage sont restées dans ComptaFlow, comme demandé.";
        }
        if ($retirees['gardees']) {
            $avertissements[] = "{$retirees['gardees']} écriture(s) supprimée(s) dans Sage n'ont pas été retirées : leur pièce est lettrée, pointée ou liée à une immobilisation. Dénouez d'abord ce lien.";
        }
        if ($compte['rapprochees']) {
            $avertissements[] = "{$compte['rapprochees']} écriture(s) modifiée(s) dans Sage étaient lettrées ou pointées : vérifiez leur lettrage.";
        }

        $rapport = [
            'status' => 'success',
            // Ce que cet import a créé : l'annulation compare à ce nombre.
            'processed_g' => EcritureComptable::withoutGlobalScopes()->where('import_staging_id', $import->id)->count(),
            'filtered_a' => 0, 'deduplicated' => 0, 'total_debit' => $debit, 'total_credit' => $credit,
            'new_accounts' => (int) data_get($referentiel, 'comptes.crees', 0), 'new_tiers' => (int) data_get($referentiel, 'tiers.crees', 0),
            'errors' => $erreurs, 'warnings' => array_values($avertissements),
        ];
        $sage = ['compte' => $compte, 'referentiel' => $referentiel, 'ecarts' => array_slice($ecarts, 0, 40), 'nb_ecarts' => count($ecarts), 'restantes' => $restantes] + $retirees;
        // Les comptes que le dossier ventile, tels que ComptaFlow les connaît maintenant.
        $analytiques = array_values(array_filter(app(ComptesAnalytiques::class)->liste($this->company->id), fn ($c) => $c['ventilees'] > 0));
        $sage['analytiques'] = count($analytiques);
        $sage['analytiques_sans_regle'] = count(array_filter($analytiques, fn ($c) => !$c['regle']));
        $import->update([
            'status' => 'committed',
            'error_log' => sprintf('Dossier Sage : %d écriture(s) créée(s), %d mise(s) à jour, %d déjà là.', $compte['creees'], $compte['modifiees'], $compte['reconnues'] + $compte['identiques']),
            'metadata' => ['commit_status' => 'done', 'commit_progress' => 100, 'commit_report' => $rapport,
                'sage' => $sage + ['nom' => data_get($import->metadata, 'sage.nom'), 'exercices' => $cibles]],
        ]);

        try {
            AuditLog::create([
                'user_id' => $this->user->id, 'company_id' => $this->company->id, 'action' => 'IMPORT',
                'model_type' => ImportStaging::class, 'model_id' => $import->id,
                'description' => sprintf('Dossier Sage « %s » : %d écriture(s) créée(s), %d mise(s) à jour, %d retirée(s).', $import->file_name, $compte['creees'], $compte['modifiees'], $retirees['retirees']),
            ]);
        } catch (\Throwable $e) {
            Log::warning("Import Sage n° {$import->id} : trace d'audit impossible : " . $e->getMessage());
        }

        return $rapport + ['sage' => $sage, 'comptes_analytiques' => array_map(fn ($c) => [
            $c['numero'], $c['intitule'], $c['ventilees'], $c['lignes'], array_map(fn ($x) => [$x['code'], $x['axe'], $x['lignes']], $c['sections']),
        ], $analytiques)];
    }

    /** Retire les écritures disparues de Sage, archivées une à une, sauf les pièces lettrées, pointées ou liées. */
    private function retirer(ImportStaging $import, int $exerciceId, array $cles): array
    {
        if (!$this->exercices()->whereKey($exerciceId)->where('cloturer', 0)->exists()) {
            return ['retirees' => 0, 'gardees' => count($cles)];
        }
        $lignes = collect();
        foreach (array_chunk($cles, 900) as $lot) {
            $lignes = $lignes->concat(DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                ->where('exercices_comptables_id', $exerciceId)
                ->whereIn('cle_sage', array_map(fn ($c) => $exerciceId . '|' . $c, $lot))
                ->get(['id', 'n_saisie', 'lettrage_id', 'import_staging_id']));
        }
        $bloquees = $lignes->filter(fn ($l) => $l->lettrage_id || $this->estLiee((int) $l->id))->pluck('n_saisie')->flip();
        [$gardees, $aRetirer] = $lignes->partition(fn ($l) => $bloquees->has($l->n_saisie));

        DB::transaction(function () use ($aRetirer) {
            $archive = ArchivedRecord::nouveauLot();
            foreach ($aRetirer->pluck('id')->chunk(500) as $ids) {
                SuppressionTracee::supprimer(EcritureComptable::withoutGlobalScopes()->whereIn('id', $ids->all()), $archive);
            }
            // Les imports qui les avaient créées en comptent autant de moins :
            // sans cela, leur annulation serait refusée pour un nombre faux.
            foreach ($aRetirer->whereNotNull('import_staging_id')->countBy('import_staging_id') as $id => $n) {
                if ($origine = ImportStaging::where('company_id', $this->company->id)->find($id)) {
                    $meta = $origine->metadata ?? [];
                    if (data_get($meta, 'commit_report.processed_g') !== null) {
                        data_set($meta, 'commit_report.processed_g', max(0, (int) data_get($meta, 'commit_report.processed_g') - $n));
                        $origine->timestamps = false;
                        $origine->update(['metadata' => $meta]);
                    }
                }
            }
        });

        return ['retirees' => $aRetirer->count(), 'gardees' => $gardees->count()];
    }

    /**
     * Fichier Sage et ComptaFlow, exercice par exercice et journal par journal,
     * au centime. Une différence n'est pas une erreur en soi (écriture
     * retouchée ou supprimée dans ComptaFlow) : elle est montrée.
     */
    private function controler(array $cibles, array $totaux): array
    {
        $ecarts = [];
        $journaux = $this->referentiel->correspondances('journal');
        foreach ($totaux as $x => $parJournal) {
            if (!($cibles[$x] ?? null)) {
                continue;
            }
            $la = DB::table('ecriture_comptables')->where('company_id', $this->company->id)
                ->where('exercices_comptables_id', $cibles[$x])->whereNotNull('cle_sage')
                ->groupBy('code_journal_id')
                ->selectRaw('code_journal_id, count(*) as n, sum(debit) as d, sum(credit) as c')->get()->keyBy('code_journal_id');
            $annee = $this->exercices()->whereKey($cibles[$x])->value('intitule');
            $vus = [];
            foreach ($parJournal as $code => [$n, $d, $c]) {
                $id = $journaux[self::code($code)] ?? 0;
                $vus[$id] = true;
                $t = $la->get($id);
                $trouve = [(int) ($t->n ?? 0), self::decimal($t->d ?? 0), self::decimal($t->c ?? 0)];
                if ($trouve !== [(int) $n, (string) $d, (string) $c]) {
                    $ecarts[] = ['exercice' => $annee, 'journal' => (string) $code, 'sage' => [(int) $n, (string) $d, (string) $c], 'comptaflow' => $trouve];
                }
            }
            foreach ($la as $id => $t) {
                if (!isset($vus[$id])) {
                    $ecarts[] = ['exercice' => $annee, 'journal' => (string) (array_search((int) $id, $journaux, true) ?: '?'),
                        'sage' => [0, '0.00', '0.00'], 'comptaflow' => [(int) $t->n, self::decimal($t->d), self::decimal($t->c)]];
                }
            }
        }

        return $ecarts;
    }

    private static function code($brut): string
    {
        return mb_strtoupper(trim((string) $brut));
    }

    /** « 1234.50 », que la base rende un texte (MySQL) ou un nombre (SQLite). */
    private static function decimal($v): string
    {
        if (is_string($v) && preg_match('/^-?\d+\.\d{2}$/', $v)) {
            return $v === '-0.00' ? '0.00' : $v;
        }

        return number_format((float) $v, 2, '.', '');
    }
}
