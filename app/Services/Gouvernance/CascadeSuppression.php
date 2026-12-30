<?php

namespace App\Services\Gouvernance;

use App\Models\Cabinet;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Ce qu'une suppression emporte, lu dans la base elle-même.
 *
 * Les clés étrangères décident de la cascade : supprimer un utilisateur
 * supprime les écritures qu'il a saisies (`ecriture_comptables.user_id …
 * ON DELETE CASCADE`), supprimer un exercice supprime ses journaux de saisie
 * et ses écritures, etc. Plutôt que d'en recopier la liste — qui vieillirait
 * à la première migration —, on interroge le schéma et on compte, table par
 * table, ce qui partirait. Le résultat est une CHAÎNE : « supprimer X
 * supprimera A, puis B… », affichée avant la moindre suppression.
 */
class CascadeSuppression
{
    /** Libellés des tables (au pluriel « (s) »). */
    private const LIBELLES = [
        'users' => 'compte(s) utilisateur',
        'companies' => 'entreprise(s)',
        'company_user' => 'affectation(s) à des comptabilités',
        'cabinet_user' => 'rattachement(s) à des cabinets',
        'ecriture_comptables' => 'écriture(s) comptable(s)',
        'exercices_comptables' => 'exercice(s) comptable(s)',
        'exercices_actifs' => "choix d'année enregistré(s)",
        'journaux_saisis' => 'journal(aux) de saisie',
        'code_journals' => 'code(s) journal',
        'plan_comptables' => 'compte(s) du plan comptable',
        'plan_tiers' => 'compte(s) de tiers',
        'sage_correspondances' => 'correspondance(s) avec un dossier Sage',
        'balances' => 'balance(s) enregistrée(s)',
        'balances_tiers' => 'balance(s) des tiers enregistrée(s)',
        'grand_livres' => 'grand(s) livre(s) enregistré(s)',
        'grand_livres_tiers' => 'grand(s) livre(s) des tiers enregistré(s)',
        'tresorerie' => 'poste(s) de trésorerie',
        'treasury_categories' => 'catégorie(s) de trésorerie',
        'lettrages' => 'lettrage(s)',
        'rapprochements_bancaires' => 'rapprochement(s) bancaire(s)',
        'rapprochement_mappings' => 'correspondance(s) de rapprochement',
        'pointages_rapprochement' => 'pointage(s) de rapprochement',
        'chat_messages' => 'message(s) de la messagerie',
        'admin_tasks' => 'tâche(s) administrative(s)',
        'ia_conversations' => "conversation(s) avec l'assistant IA",
        'ia_messages' => "message(s) de l'assistant IA",
        'ia_propositions' => "proposition(s) de l'assistant IA",
        'excel_ia_projets' => 'projet(s) Excel IA',
        'excel_ia_analyses' => 'analyse(s) Excel IA',
        'axes_analytiques' => 'axe(s) analytique(s)',
        'sections_analytiques' => 'section(s) analytique(s)',
        'regles_ventilation' => 'règle(s) de ventilation',
        'rapports_balance_analytiques' => 'rapport(s) de balance analytique',
        'rapports_grand_livre_analytiques' => 'rapport(s) de grand livre analytique',
        'abonnements' => 'abonnement(s) ComptaFlow',
        'integration_api_tokens' => "jeton(s) d'API d'intégration",
        'integration_application_companies' => "liaison(s) avec des applications",
        'integration_api_events' => "événement(s) d'intégration",
        'super_admin_page_rules' => 'règle(s) de visibilité de pages',
        'ecriture_modeles' => "modèle(s) d'écriture",
        'immobilisations' => 'immobilisation(s)',
        'ventilations_analytiques' => 'ventilation(s) analytique(s)',
        'personal_access_tokens' => "jeton(s) d'accès API",
    ];

    /** Index des clés étrangères : table référencée => [[table, colonne, mode], …]. */
    private static ?array $index = null;

    /** Remet l'index à zéro (tests, migrations). */
    public static function oublier(): void
    {
        self::$index = null;
    }

    public static function libelle(string $table): string
    {
        return self::LIBELLES[$table] ?? str_replace('_', ' ', Str::snake($table)) . '(s)';
    }

    private static function index(): array
    {
        if (self::$index !== null) {
            return self::$index;
        }

        $index = [];
        foreach (Schema::getTableListing(null, false) as $table) {
            $table = Str::afterLast($table, '.');
            foreach (Schema::getForeignKeys($table) as $fk) {
                $mode = strtolower((string) ($fk['on_delete'] ?? ''));
                if (!in_array($mode, ['cascade', 'set null'], true) || count($fk['columns']) !== 1) {
                    continue;
                }
                $cible = Str::afterLast((string) $fk['foreign_table'], '.');
                $index[$cible][] = [$table, $fk['columns'][0], $mode === 'cascade' ? 'supprime' : 'detache'];
            }
        }

        return self::$index = $index;
    }

    /**
     * L'arbre de ce que supprimer les lignes de $table désignées par $ensemble emporte.
     *
     * @param  Builder  $ensemble  requête qui sélectionne la colonne `id` des lignes supprimées
     * @return array<int, array{table:string, libelle:string, nombre:int, mode:string, enfants:array}>
     */
    public static function arbre(string $table, Builder $ensemble, int $profondeur = 2, array $exclure = [], array $chemin = []): array
    {
        $noeuds = [];
        $chemin[] = $table;

        foreach (self::index()[$table] ?? [] as [$enfant, $colonne, $mode]) {
            if (in_array($enfant, $exclure, true) || in_array($enfant, $chemin, true)) {
                continue;
            }
            $requete = DB::table($enfant)->whereIn($colonne, (clone $ensemble));
            $nombre = (clone $requete)->count();
            if ($nombre === 0) {
                continue;
            }

            $sousArbre = [];
            if ($mode === 'supprime' && $profondeur > 1 && isset(self::index()[$enfant]) && Schema::hasColumn($enfant, 'id')) {
                $sousArbre = self::arbre($enfant, (clone $requete)->select("$enfant.id"), $profondeur - 1, $exclure, $chemin);
            }

            $noeuds[] = [
                'table' => $enfant,
                'libelle' => self::libelle($enfant),
                'nombre' => $nombre,
                'mode' => $mode,
                'enfants' => $sousArbre,
            ];
        }

        // Le plus lourd d'abord : c'est ce qu'il faut lire en premier.
        usort($noeuds, fn ($a, $b) => [$a['mode'] === 'detache', -$a['nombre']] <=> [$b['mode'] === 'detache', -$b['nombre']]);

        return $noeuds;
    }

    /**
     * Retire des sous-niveaux ce qui figure déjà au premier niveau : la base
     * supprime une écriture une seule fois, qu'on y arrive par l'exercice ou
     * par le journal. On ne garde en second niveau que ce qui n'est dit nulle part ailleurs.
     */
    public static function elaguer(array $arbre): array
    {
        $dits = array_column($arbre, 'table');
        foreach ($arbre as &$n) {
            $n['enfants'] = array_values(array_filter($n['enfants'], function ($e) use (&$dits) {
                if (in_array($e['table'], $dits, true)) {
                    return false;
                }
                $dits[] = $e['table'];

                return true;
            }));
            foreach ($n['enfants'] as &$e) {
                $e['enfants'] = [];
            }
            unset($e);
        }
        unset($n);

        return $arbre;
    }

    /** Somme des lignes supprimées dans un arbre, toutes profondeurs. */
    public static function total(array $arbre, ?array $tables = null): int
    {
        $total = 0;
        foreach ($arbre as $n) {
            if ($n['mode'] === 'supprime' && ($tables === null || in_array($n['table'], $tables, true))) {
                $total += $n['nombre'];
            }
            $total += self::total($n['enfants'], $tables);
        }

        return $total;
    }

    /** Tables dont la perte touche la comptabilité : elles imposent une confirmation saisie. */
    public const TABLES_COMPTABLES = [
        'ecriture_comptables', 'exercices_comptables', 'journaux_saisis', 'plan_comptables', 'plan_tiers', 'code_journals',
    ];

    /**
     * Chaîne de conséquences de la suppression d'un compte utilisateur.
     */
    public static function pourUtilisateur(User $user): array
    {
        $ensemble = DB::table('users')->where('id', $user->id)->select('id');
        $arbre = self::arbre('users', $ensemble);
        $nom = trim($user->name . ' ' . $user->last_name) ?: $user->email_adresse;

        $etapes = [];
        $etapes[] = [
            'niveau' => 'danger',
            'texte' => "Le compte « {$nom} » ({$user->email_adresse}) est supprimé définitivement : il ne pourra plus se connecter.",
        ];

        // Ce que fait le modèle avant la suppression (User::booted).
        $cabinets = Cabinet::where('user_id', $user->id)->count();
        if ($cabinets > 0) {
            $etapes[] = [
                'niveau' => 'info',
                'texte' => "{$cabinets} cabinet(s) qu'il gère passe(nt) au plus ancien de ses membres.",
            ];
        }
        $dossiers = Company::where('user_id', $user->id)->get(['id', 'cabinet_id']);
        if ($dossiers->isNotEmpty()) {
            $repris = $dossiers->filter(fn ($d) => $d->cabinet_id
                && (int) Cabinet::where('id', $d->cabinet_id)->value('user_id') !== (int) $user->id)->count();
            $etapes[] = [
                'niveau' => $repris === $dossiers->count() ? 'info' : 'attention',
                'texte' => sprintf(
                    "%d entreprise(s) qu'il a créée(s) : %d reviennent au gérant de leur cabinet, %d resteront sans responsable.",
                    $dossiers->count(), $repris, $dossiers->count() - $repris
                ),
            ];
        }

        // Les saisies sont conservées : leurs clés vers users sont « mises à nul ».
        $conserves = array_values(array_filter($arbre, fn ($n) => $n['mode'] === 'detache'));
        $supprimes = array_values(array_filter($arbre, fn ($n) => $n['mode'] === 'supprime'));

        if ($conserves !== []) {
            $etapes[] = [
                'niveau' => 'info',
                'texte' => 'Ses saisies sont conservées et ne sont plus attribuées à personne (auteur affiché « Utilisateur supprimé ») : '
                    . implode(', ', array_map(fn ($n) => number_format($n['nombre'], 0, ',', ' ') . ' ' . $n['libelle'], $conserves)) . '.',
            ];
        }
        if ($supprimes !== []) {
            $etapes[] = ['niveau' => 'danger', 'texte' => "Puis la base de données supprime ce qui n'a pas de sens sans lui :"];
        }

        return [
            'titre' => "Supprimer l'utilisateur « {$nom} »",
            'objet' => $nom,
            'etapes' => $etapes,
            'arbre' => self::elaguer($supprimes),
            'conserves' => $conserves,
            'reversible' => false,
            'note' => "La suppression du compte est définitive. Pour lui retirer seulement l'accès, préférez « Révoquer » dans le contrôle d'accès.",
            'saisie' => $user->email_adresse,
        ];
    }

    /**
     * Chaîne de conséquences de la suppression d'une entreprise (et de ses filiales).
     *
     * L'entreprise passe d'abord en corbeille ; la suppression définitive
     * vient ensuite, à l'échéance ou à la demande.
     */
    public static function pourEntreprise(Company $company): array
    {
        $ids = Company::where('id', $company->id)->orWhere('parent_company_id', $company->id)->pluck('id');
        $filiales = max(0, $ids->count() - 1);

        $detaches = User::whereIn('company_id', $ids)->count();
        $affectations = DB::table('company_user')->whereIn('company_id', $ids)->count();

        $ensemble = DB::table('companies')->whereIn('id', $ids)->select('id');
        // Les comptes et leurs affectations sont traités à la mise en corbeille.
        $arbre = self::arbre('companies', $ensemble, 2, ['users', 'company_user', 'companies']);

        $etapes = [[
            'niveau' => 'attention',
            'texte' => sprintf(
                "« %s »%s passe en corbeille : elle disparaît de toutes les listes, mais reste récupérable %d jours avec toute sa comptabilité.",
                $company->company_name,
                $filiales ? " et ses {$filiales} filiale(s)" : '',
                Company::CORBEILLE_JOURS
            ),
        ]];
        if ($detaches > 0) {
            $etapes[] = ['niveau' => 'info', 'texte' => "{$detaches} compte(s) utilisateur sont détachés de l'entreprise. Les comptes eux-mêmes sont conservés."];
        }
        if ($affectations > 0) {
            $etapes[] = ['niveau' => 'info', 'texte' => "{$affectations} affectation(s) à cette comptabilité sont retirées (à redonner en cas de restauration)."];
        }
        $etapes[] = [
            'niveau' => 'danger',
            'texte' => 'Au bout de ' . Company::CORBEILLE_JOURS . ' jours, ou en la supprimant de la corbeille, tout ce qui suit est effacé (les écritures passent par l\'archive des suppressions) :',
        ];

        return [
            'titre' => "Supprimer l'entreprise « {$company->company_name} »",
            'objet' => $company->company_name,
            'etapes' => $etapes,
            'arbre' => self::elaguer($arbre),
            'reversible' => true,
            'note' => null,
            'saisie' => null,
        ];
    }

    /**
     * Chaîne de conséquences de la suppression d'un exercice comptable.
     */
    public static function pourExercice(ExerciceComptable $exercice): array
    {
        $ensemble = DB::table('exercices_comptables')->where('id', $exercice->id)->select('id');
        $arbre = self::arbre('exercices_comptables', $ensemble);
        $entreprise = optional($exercice->company)->company_name ?? 'entreprise inconnue';
        $nom = $exercice->intitule ?: ('Exercice ' . optional($exercice->date_debut)->format('Y'));

        $ecritures = EcritureComptable::withoutGlobalScopes()->where('exercices_comptables_id', $exercice->id)->count();

        return [
            'titre' => "Supprimer l'exercice « {$nom} »",
            'objet' => $nom,
            'etapes' => [[
                'niveau' => 'danger',
                'texte' => "L'exercice « {$nom} » de « {$entreprise} » est supprimé définitivement"
                    . ($ecritures ? " ; ses {$ecritures} écriture(s) sont copiées dans l'archive des suppressions (récupérables 30 jours)." : '.'),
            ], ...($arbre !== [] ? [['niveau' => 'danger', 'texte' => 'Puis la base de données supprime en cascade :']] : [])],
            'arbre' => self::elaguer($arbre),
            'reversible' => false,
            'note' => $exercice->cloturer ? 'Cet exercice est clôturé : sa suppression change les à-nouveaux de l\'exercice suivant.' : null,
            'saisie' => $ecritures > 0 ? $nom : null,
        ];
    }
}
