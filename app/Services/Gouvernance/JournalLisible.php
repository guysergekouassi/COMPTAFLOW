<?php

namespace App\Services\Gouvernance;

use App\Models\ArchivedRecord;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Traduit le journal d'activité en français courant, pour un lecteur qui
 * n'est pas informaticien : « Awa Koné a modifié le tiers 411SOTRA — SOTRA SA »,
 * avec la liste des champs changés (avant → après) sous leur nom métier.
 *
 * Tout ce qu'elle va chercher en base (libellés de comptes, de journaux…)
 * est limité à l'entreprise consultée.
 */
class JournalLisible
{
    /** Objets suivis : [libellé du filtre, article + nom au singulier]. */
    public const OBJETS = [
        'EcritureComptable' => ['Écritures', "l'écriture"],
        'PlanComptable'     => ['Comptes', 'le compte'],
        'PlanTiers'         => ['Tiers', 'le tiers'],
        'CodeJournal'       => ['Journaux', 'le journal'],
        'ExerciceComptable' => ['Exercices', "l'exercice"],
        'Immobilisation'    => ['Immobilisations', "l'immobilisation"],
        'ImportStaging'     => ['Imports', "l'import"],
        'User'              => ['Utilisateurs', "l'utilisateur"],
        'Company'           => ['Fiche entreprise', 'la fiche entreprise'],
    ];

    /** Types d'action : [libellé, verbe au passé composé, couleur]. */
    public const ACTIONS = [
        'CREATE'            => ['Création', 'a créé', 'vert'],
        'UPDATE'            => ['Modification', 'a modifié', 'bleu'],
        'DELETE'            => ['Suppression', 'a supprimé', 'rouge'],
        'BULK_DELETE'       => ['Suppression en lot', 'a supprimé en lot', 'rouge'],
        'REIMPUTATION'      => ['Réimputation', 'a réimputé', 'violet'],
        'IMPORT'            => ['Importation', 'a importé', 'violet'],
        'ANNULATION_IMPORT' => ["Annulation d'import", 'a annulé', 'orange'],
        'RESTORE'           => ['Restauration', 'a restauré', 'vert'],
        'EXPORT'            => ['Exportation', 'a exporté', 'gris'],
        'LOGIN'             => ['Connexion', "s'est connecté(e)", 'gris'],
        'LOGOUT'            => ['Déconnexion', "s'est déconnecté(e)", 'gris'],
        'PASSWORD_RESET_REQUEST' => ['Mot de passe oublié', 'a demandé la réinitialisation du mot de passe de', 'orange'],
        'PASSWORD_RESET'    => ['Réinitialisation du mot de passe', 'a réinitialisé le mot de passe de', 'orange'],
    ];

    /** Champs techniques jamais montrés. */
    public const CHAMPS_TECHNIQUES = [
        'id', 'created_at', 'updated_at', 'deleted_at', 'user_id', 'company_id', 'password', 'remember_token',
        'is_online', 'habilitations', 'activation_token', 'activation_token_expires_at', 'google_id', 'avatar',
        'profile_photo_path', 'cle_selflow', 'operation_selflow', 'cle_sage', 'empreinte_sage', 'import_staging_id', 'journaux_saisis_id',
        'selflow_sync_key', 'selflow_sync_key_hash', 'selflow_sync_key_chiffree', 'selflow_sync_key_hash_precedente',
        'gestionsites_sync_key_hash', 'gestionsites_sync_key_chiffree', 'raw_data', 'mapping', 'metadata',
        'supervised_companies', 'created_by_id', 'parent_company_id', 'pack_id',
    ];

    /** Noms métier des champs (complètent lang/fr/validation.php). */
    private const LIBELLES = [
        'n_saisie' => 'N° de saisie', 'n_saisie_user' => 'N° de saisie provisoire', 'plan_tiers_id' => 'tiers',
        'plan_analytique' => 'ventilation analytique', 'piece_justificatif' => 'pièce justificative',
        'compte_tresorerie_id' => 'compte de trésorerie', 'poste_tresorerie_id' => 'poste de trésorerie',
        'type_flux' => 'type de flux', 'statut' => 'statut', 'is_ran' => 'report à nouveau',
        'admin_modified' => "modifiée par l'administrateur", 'lettrage_id' => 'lettrage',
        'type_de_compte' => 'type de compte', 'classe' => 'classe', 'numero_original' => "numéro d'origine",
        'saisie_analytique' => 'saisie analytique', 'adding_strategy' => "mode d'ajout",
        'compte_general' => 'compte collectif', 'type_de_tiers' => 'type de tiers', 'telephone' => 'téléphone',
        'email' => 'adresse e-mail', 'traitement_analytique' => 'traitement analytique', 'type' => 'type',
        'compte_de_contrepartie' => 'compte de contrepartie', 'rapprochement_sur' => 'rapprochement sur',
        'compte_de_tresorerie' => 'compte de trésorerie', 'poste_tresorerie' => 'poste de trésorerie',
        'cloturer' => 'clôturé', 'is_active' => 'actif', 'resultat_passe' => 'résultat passé',
        'resultat_passe_le' => 'résultat passé le', 'nombre_journaux_saisis' => 'journaux saisis',
        'is_blocked' => 'bloqué', 'block_reason' => 'motif du blocage', 'blocked_at' => 'bloqué le',
        'blocked_by' => 'bloqué par', 'super_admin_type' => "type d'administrateur",
        'code' => 'code', 'libelle' => 'libellé', 'categorie' => 'catégorie', 'description' => 'description',
        'date_acquisition' => "date d'acquisition", 'valeur_acquisition' => "valeur d'acquisition",
        'fournisseur' => 'fournisseur', 'numero_facture' => 'n° de facture',
        'date_mise_en_service' => 'mise en service', 'duree_amortissement' => "durée d'amortissement",
        'methode_amortissement' => "méthode d'amortissement", 'taux_amortissement' => "taux d'amortissement",
        'valeur_residuelle' => 'valeur résiduelle', 'date_cession' => 'date de cession',
        'montant_cession' => 'montant de cession', 'motif_cession' => 'motif de cession',
        'exercice_id' => 'exercice', 'compte_immobilisation_id' => "compte d'immobilisation",
        'compte_amortissement_id' => "compte d'amortissement", 'compte_dotation_id' => 'compte de dotation',
        'compte_cession_id' => 'compte de cession', 'ecriture_id' => 'écriture', 'file_name' => 'fichier',
        'source' => 'source', 'account_digits' => 'chiffres des comptes', 'is_active_user' => 'actif',
        'email_adresse' => 'adresse e-mail',
    ];

    private const BOOLEENS = [
        'cloturer', 'is_active', 'is_blocked', 'traitement_analytique', 'saisie_analytique', 'plan_analytique',
        'is_ran', 'admin_modified', 'resultat_passe',
    ];

    private const MONTANTS = [
        'debit', 'credit', 'valeur_acquisition', 'valeur_residuelle', 'montant_cession', 'social_capital',
    ];

    private const VALEURS = [
        'statut' => ['approved' => 'Validée', 'pending' => 'En attente de validation', 'rejected' => 'Rejetée', 'draft' => 'Brouillon'],
        'role' => ['admin' => 'Administrateur', 'comptable' => 'Comptable', 'super_admin' => 'Super administrateur', 'user' => 'Utilisateur'],
    ];

    /** Clés étrangères traduites en libellé : champ => [table, colonnes du libellé]. */
    private const RENVOIS = [
        'plan_comptable_id'        => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'compte_immobilisation_id' => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'compte_amortissement_id'  => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'compte_dotation_id'       => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'compte_cession_id'        => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'compte_general'           => ['plan_comptables', ['numero_de_compte', 'intitule']],
        'plan_tiers_id'            => ['plan_tiers', ['numero_de_tiers', 'intitule']],
        'code_journal_id'          => ['code_journals', ['code_journal', 'intitule']],
        'exercices_comptables_id'  => ['exercices_comptables', ['intitule']],
        'exercice_id'              => ['exercices_comptables', ['intitule']],
    ];

    /** @var array<string, string|null> */
    private array $memo = [];

    /** @var array<string, Model|null> objets encore présents, chargés par lot */
    private array $objets = [];

    public function __construct(private ?int $companyId)
    {
    }

    public static function libelleAction(?string $action): string
    {
        $code = strtoupper((string) $action);
        return self::ACTIONS[$code][0] ?? ucfirst(mb_strtolower(str_replace('_', ' ', $code)));
    }

    public static function couleurAction(?string $action): string
    {
        return self::ACTIONS[strtoupper((string) $action)][2] ?? 'gris';
    }

    public static function libelleObjet(?string $modelType): string
    {
        $base = class_basename((string) $modelType);
        return self::OBJETS[$base][0] ?? (AuditLog::MODULES[$base] ?? $base);
    }

    public function libelleChamp(string $champ): string
    {
        if (isset(self::LIBELLES[$champ])) {
            return ucfirst(self::LIBELLES[$champ]);
        }
        $traduction = trans('validation.attributes.' . $champ);
        if ($traduction !== 'validation.attributes.' . $champ) {
            return ucfirst($traduction);
        }
        return ucfirst(str_replace(['_id', '_'], ['', ' '], $champ));
    }

    /**
     * Charge d'un coup les objets encore présents des lignes affichées, pour
     * nommer « le tiers 411SOTRA — SOTRA SA » plutôt que « PlanTiers #12 ».
     */
    public function precharger(iterable $logs): void
    {
        $parType = [];
        foreach ($logs as $log) {
            if ($log->model_type && $log->model_id && class_exists($log->model_type)) {
                $parType[$log->model_type][] = (int) $log->model_id;
            }
        }

        foreach ($parType as $classe => $ids) {
            try {
                $requete = $classe::query()->whereIn((new $classe)->getKeyName(), array_unique($ids));
                $table = (new $classe)->getTable();
                if ($this->companyId && Schema::hasColumn($table, 'company_id') && class_basename($classe) !== 'User') {
                    $requete->where('company_id', $this->companyId);
                }
                foreach ($requete->get() as $objet) {
                    $this->objets[$classe . '#' . $objet->getKey()] = $objet;
                }
            } catch (\Throwable $e) {
                // Objet inconnu : on se rabat sur le contenu du journal.
            }
        }
    }

    /**
     * Ligne prête à afficher.
     *
     * @return array{auteur:string, initiales:string, phrase:string, decrit:bool, action:string, couleur:string, type:string, changements:array, contenu:array, heure:?string, date:?Carbon}
     */
    public function lire(AuditLog $log): array
    {
        $action = strtoupper((string) $log->action);
        $base = class_basename((string) $log->model_type);
        $payload = is_array($log->payload) ? $log->payload : [];

        // Écriture envoyée par une application (RH Flow, SellFlow…) : elle est
        // nommée, et non confondue avec « Le système » ou un utilisateur.
        $application = ($payload['acteur']['type'] ?? null) === 'application'
            ? trim((string) ($payload['acteur']['nom'] ?? ''))
            : '';

        $auteur = $log->user
            ? trim(($log->user->name ?? '') . ' ' . ($log->user->last_name ?? ''))
            : ($application !== '' ? $application : 'Le système');

        $crud = in_array($action, ['CREATE', 'UPDATE', 'DELETE', 'RESTORE'], true);
        $objet = $this->nommerObjet($log, $payload);

        if ($crud && $objet !== null) {
            $article = self::OBJETS[$base][1] ?? 'l\'élément';
            $phrase = (self::ACTIONS[$action][1] ?? 'a modifié') . ' ' . $article . ' ' . $objet;
        } else {
            // Évènements décrits au moment où ils ont eu lieu (réimputation,
            // import…) : la description est déjà une phrase complète.
            $phrase = $log->description
                ?: (self::ACTIONS[$action][1] ?? 'a agi sur') . ' ' . (self::OBJETS[$base][1] ?? 'un élément');
        }

        return [
            'auteur'      => $auteur !== '' ? $auteur : 'Utilisateur supprimé',
            'initiales'   => $this->initiales($auteur),
            'phrase'      => $phrase,
            'decrit'      => !($crud && $objet !== null),
            'action'      => self::libelleAction($action),
            'couleur'     => self::couleurAction($action),
            'type'        => self::libelleObjet($log->model_type),
            'changements' => $action === 'UPDATE' ? $this->changements($payload) : [],
            'contenu'     => $action === 'DELETE' ? $this->contenu($payload['supprime'] ?? [])
                           : ($action === 'CREATE' ? $this->contenu($payload['cree'] ?? []) : []),
            'heure'       => $log->created_at?->format('H:i'),
            'date'        => $log->created_at,
        ];
    }

    /** Champs modifiés : [['champ', 'avant', 'apres'], …], techniques exclus. */
    public function changements(array $payload): array
    {
        $nouveaux = is_array($payload['new'] ?? null) ? $payload['new'] : [];
        $anciens = is_array($payload['old'] ?? null) ? $payload['old'] : [];
        $lignes = [];

        foreach ($nouveaux as $champ => $apres) {
            if (in_array($champ, self::CHAMPS_TECHNIQUES, true)) {
                continue;
            }
            $lignes[] = [
                'champ' => $this->libelleChamp((string) $champ),
                'avant' => $this->valeur((string) $champ, $anciens[$champ] ?? null),
                'apres' => $this->valeur((string) $champ, $apres),
            ];
        }

        return $lignes;
    }

    /** Contenu d'un objet (créé ou supprimé) : [['champ', 'valeur'], …]. */
    public function contenu($donnees): array
    {
        if (!is_array($donnees)) {
            return [];
        }
        $lignes = [];
        foreach ($donnees as $champ => $valeur) {
            if (in_array($champ, self::CHAMPS_TECHNIQUES, true) || $valeur === null || $valeur === '') {
                continue;
            }
            $lignes[] = ['champ' => $this->libelleChamp((string) $champ), 'valeur' => $this->valeur((string) $champ, $valeur)];
        }
        return $lignes;
    }

    /** Valeur lisible : montants, dates, oui/non, renvois vers un compte… */
    public function valeur(string $champ, $valeur): string
    {
        if ($valeur === null || $valeur === '') {
            return '—';
        }
        if (isset(self::RENVOIS[$champ]) && is_numeric($valeur)) {
            return $this->renvoi($champ, (int) $valeur) ?? 'n° ' . $valeur;
        }
        if (isset(self::VALEURS[$champ][$valeur])) {
            return self::VALEURS[$champ][$valeur];
        }
        if (in_array($champ, self::BOOLEENS, true)) {
            return in_array($valeur, [1, '1', true, 'true'], true) ? 'Oui' : 'Non';
        }
        if (is_bool($valeur)) {
            return $valeur ? 'Oui' : 'Non';
        }
        if (in_array($champ, self::MONTANTS, true) && is_numeric($valeur)) {
            return number_format((float) $valeur, 0, ',', ' ');
        }
        if (is_array($valeur)) {
            return collect($valeur)->flatten()->filter(fn ($v) => is_scalar($v))->take(6)->implode(', ') ?: '—';
        }
        if (is_string($valeur) && preg_match('/^\d{4}-\d{2}-\d{2}([ T]\d{2}:\d{2}(:\d{2})?)?/', $valeur)) {
            try {
                $date = Carbon::parse($valeur);
                return strlen($valeur) > 10 && $date->format('H:i') !== '00:00' ? $date->format('d/m/Y H:i') : $date->format('d/m/Y');
            } catch (\Throwable $e) {
            }
        }

        $texte = (string) $valeur;
        return mb_strlen($texte) > 90 ? mb_substr($texte, 0, 90) . '…' : $texte;
    }

    private function renvoi(string $champ, int $id): ?string
    {
        [$table, $colonnes] = self::RENVOIS[$champ];
        $cle = $table . '#' . $id;
        if (array_key_exists($cle, $this->memo)) {
            return $this->memo[$cle];
        }

        $libelle = null;
        try {
            $requete = DB::table($table)->where('id', $id);
            if ($this->companyId) {
                $requete->where('company_id', $this->companyId);
            }
            $ligne = $requete->first($colonnes);
            if ($ligne) {
                $libelle = collect($colonnes)->map(fn ($c) => $ligne->{$c} ?? null)->filter()->implode(' — ');
            }
        } catch (\Throwable $e) {
        }

        return $this->memo[$cle] = $libelle ?: null;
    }

    /** « 411SOTRA — SOTRA SA », « n° 125 du 03/02/2026 — Achat… », etc. */
    private function nommerObjet(AuditLog $log, array $payload): ?string
    {
        $classe = (string) $log->model_type;
        // Une création se nomme comme elle était ce jour-là, pas comme aujourd'hui.
        $objet = strtoupper((string) $log->action) === 'CREATE' && !empty($payload['cree'])
            ? null
            : ($this->objets[$classe . '#' . $log->model_id] ?? null);

        if (!$objet && class_exists($classe)) {
            $attributs = $payload['supprime'] ?? $payload['cree'] ?? null;
            if (is_array($attributs) && $attributs) {
                try {
                    $objet = (new $classe)->forceFill($attributs);
                } catch (\Throwable $e) {
                    $objet = null;
                }
            }
        }

        if (!$objet) {
            return $log->model_id ? 'n° ' . $log->model_id : null;
        }

        $libelle = ArchivedRecord::libelle($objet);
        // « Tiers 411SOTRA — SOTRA SA » : le type est déjà dit par l'article.
        $libelle = preg_replace('/^(Écriture|Compte|Tiers|Journal|Exercice|Entreprise|Utilisateur|Immobilisation)\s+/u', '', $libelle);

        return trim($libelle) !== '' ? trim($libelle) : null;
    }

    private function initiales(string $nom): string
    {
        $mots = preg_split('/\s+/', trim($nom)) ?: [];
        $init = collect($mots)->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
        return $init !== '' ? $init : '?';
    }

    /** Liste des jours affichés comme « Aujourd'hui », « Hier », « lundi 7 décembre 2026 ». */
    public static function jour(?Carbon $date): string
    {
        if (!$date) {
            return '';
        }
        if ($date->isToday()) {
            return "Aujourd'hui";
        }
        if ($date->isYesterday()) {
            return 'Hier';
        }
        return ucfirst($date->locale('fr')->translatedFormat('l j F Y'));
    }

    /** Pour les filtres : objets réellement présents dans le journal de l'entreprise. */
    public static function objetsPresents(?int $companyId): Collection
    {
        return AuditLog::where('company_id', $companyId)
            ->distinct()->pluck('model_type')->filter()
            ->map(fn ($t) => class_basename($t))->unique()
            ->mapWithKeys(fn ($b) => [$b => self::OBJETS[$b][0] ?? (AuditLog::MODULES[$b] ?? $b)])
            ->sort();
    }
}
