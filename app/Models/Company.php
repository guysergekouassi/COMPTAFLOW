<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\LogsActivity;

class Company extends Model
{
    // Une entreprise supprimee part en corbeille : elle disparait de toutes
    // les listes, sa comptabilite reste intacte, et trente jours durant on
    // peut la remettre en place. Voir CORBEILLE_JOURS.
    use HasFactory, LogsActivity, SoftDeletes;

    /** Duree pendant laquelle une entreprise supprimee reste recuperable. */
    public const CORBEILLE_JOURS = 30;

    protected $fillable = [
        'company_name', 'company_code', 'pack', 'cabinet_id', 'activity', 'juridique_form', 'social_capital',
        'adresse', 'code_postal', 'city', 'commune', 'quartier', 'country', 'phone_number',
        'email_adresse', 'identification_TVA', 'is_active', 'user_id', 'parent_company_id',
        'is_blocked', 'block_reason', 'blocked_at', 'blocked_by',
        'account_digits', 'tier_digits', 'tier_id_type', 'accounting_system',
        'journal_code_digits', 'journal_code_type',
        // Champs DGI de base
        'ncc', 'idu', 'rccm', 'cnps', 'siege_social', 'rattachement_dgi',
        'proprietaire_local', 'reference_cadastrale', 'logo_path', 'sticker_solde_alerte',
        'expert_comptable_nom', 'expert_comptable_ncc',
        'compte_contribuable', 'regime',
        'selflow_company_id', 'selflow_sync_key', 'selflow_sync_status',
        'selflow_sync_key_hash', 'selflow_sync_key_chiffree', 'selflow_sync_key_revoked_at',
        'selflow_linked_at', 'selflow_last_deposit_at',
        'selflow_sync_key_hash_precedente', 'selflow_sync_key_precedente_expire_at',
        'selflow_sync_key_rotated_at',
        'gestionsites_company_id', 'gestionsites_sync_key_hash', 'gestionsites_sync_key_chiffree',
        'gestionsites_sync_key_revoked_at', 'gestionsites_linked_at', 'gestionsites_last_deposit_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_blocked' => 'boolean',
        'blocked_at' => 'datetime',
        // Sans ces trois-là, `selflow_sync_key_revoked_at` revient en chaîne et
        // le message « clé révoquée le … » ne peut pas la formater.
        'selflow_sync_key_revoked_at' => 'datetime',
        'selflow_linked_at'           => 'datetime',
        'selflow_last_deposit_at'     => 'datetime',
        'selflow_sync_key_precedente_expire_at' => 'datetime',
        'selflow_sync_key_rotated_at'           => 'datetime',
        'gestionsites_sync_key_revoked_at' => 'datetime',
        'gestionsites_linked_at' => 'datetime',
        'gestionsites_last_deposit_at' => 'datetime',
    ];

    /**
     * `selflow_sync_key_chiffree` ne sort jamais d'ici par accident.
     *
     * La colonne porte de quoi écrire dans les livres de l'entreprise. Elle est
     * cachée de toute sérialisation — un `toArray()` distrait dans une réponse
     * d'API la publierait. `companies/provision` la déchiffre explicitement, et
     * c'est le seul endroit qui en a besoin.
     */
    protected $hidden = [
        'selflow_sync_key', 'selflow_sync_key_hash', 'selflow_sync_key_chiffree',
        'selflow_sync_key_hash_precedente', 'gestionsites_sync_key_hash', 'gestionsites_sync_key_chiffree',
    ];

    /**
     * Le préfixe des clés de liaison.
     *
     * Il n'a pas d'usage technique : il permet de reconnaître un secret quand il
     * traîne — dans un journal, dans un presse-papiers, dans une capture d'écran
     * de support — et donc de savoir qu'il faut le révoquer.
     */
    public const PREFIXE_CLE_LIAISON = 'cptf_live_';

    /**
     * Combien de temps l'ancienne clé survit à son remplacement.
     *
     * Assez pour qu'un déversement **déjà parti** au moment du renouvellement se
     * pose — sans quoi cet appel-là échouerait une fois par mois, au hasard, et
     * pour une raison introuvable dans les journaux. Assez peu pour que la
     * rotation garde son sens : passé ce délai, la clé remplacée ne vaut plus
     * rien et ses colonnes sont vidées.
     */
    public const MINUTES_DE_GRACE = 5;

    /**
     * Génère la clé de liaison du dossier, la range, et rend sa valeur en clair.
     *
     * **Un seul endroit produit ces clés**, parce qu'il y a trois chemins qui en
     * ont besoin — `companies/provision`, et les deux écrans du
     * superadministrateur qui créent une entreprise Selflow depuis ici. Ces deux
     * derniers tiraient chacun leur propre `Str::random()` et l'écrivaient **en
     * clair** dans `selflow_sync_key` : depuis que la reconnaissance se fait par
     * haché, une clé posée ainsi n'aurait plus été reconnue par personne.
     *
     * La clé n'existe en clair que le temps de la remettre à l'appelant ; elle
     * se relit ensuite par `cleDeLiaisonEnClair()`, et par lui seul.
     */
    public function poserUneCleDeLiaison(): string
    {
        $cle = self::PREFIXE_CLE_LIAISON . \Illuminate\Support\Str::random(40);

        $this->forceFill([
            // La colonne en clair reste vide : c'est tout l'objet du changement.
            'selflow_sync_key'            => null,
            'selflow_sync_key_hash'       => hash('sha256', $cle),
            // La copie chiffrée existe pour deux raisons, et deux seulement :
            // l'idempotence de `provision` — rappelé pour une entreprise déjà
            // provisionnée, il doit rendre *la même* clé, et un haché ne se
            // retourne pas — et les appels **sortants** vers Selflow, qui
            // présentent cette même clé en en-tête `X-Company-Key`.
            'selflow_sync_key_chiffree'   => \Illuminate\Support\Facades\Crypt::encryptString($cle),
            'selflow_sync_key_revoked_at' => null,
            'selflow_sync_status'         => 'active',
            'selflow_linked_at'           => now(),
            // Poser une clé neuve efface la grâce d'un renouvellement antérieur.
            // Sans cette remise à zéro, une clé révoquée puis reprovisionnée
            // redeviendrait valide **par l'arrière** : le dossier retrouve une
            // clé courante, la révocation tombe, et l'ancienne clé encore rangée
            // en `précédente` recommencerait à ouvrir la porte.
            'selflow_sync_key_hash_precedente'      => null,
            'selflow_sync_key_precedente_expire_at' => null,
            // Depuis quand *cette* clé-ci est en place — c'est l'âge que la
            // tâche mensuelle de Selflow interroge pour décider laquelle
            // renouveler. Une clé posée au provisionnement vieillit comme les
            // autres : sans cette date, elle resterait éternelle faute d'avoir
            // jamais été renouvelée une première fois.
            'selflow_sync_key_rotated_at'           => now(),
        ])->save();

        return $cle;
    }

    /**
     * Renouvelle la clé du dossier, en laissant l'ancienne vivre cinq minutes.
     *
     * `rotate-key` l'appelle, et rien d'autre. La clé courante devient la clé
     * précédente le temps de la grâce : ce que le filtre `cle.entreprise`
     * accepte **en second**, jamais en premier.
     *
     * Un dossier sans clé courante n'ouvre pas de grâce — il n'y a rien à
     * laisser vivre, et écrire `null` en clé précédente ferait accepter les
     * appels dont l'en-tête ne se hache sur rien.
     */
    public function renouvelerLaCleDeLiaison(): string
    {
        $ancienHache = $this->selflow_sync_key_hash;

        $cle = $this->poserUneCleDeLiaison();

        $this->forceFill([
            'selflow_sync_key_hash_precedente'      => $ancienHache,
            'selflow_sync_key_precedente_expire_at' => $ancienHache
                ? now()->addMinutes(self::MINUTES_DE_GRACE)
                : null,
        ])->save();

        return $cle;
    }

    /**
     * Vide la clé précédente — grâce expirée, liaison coupée, clé remplacée.
     *
     * Un haché dont plus personne ne veut n'a aucune raison de rester en base :
     * il ne sert plus à reconnaître, il ne sert plus qu'à fuiter.
     */
    public function oublierLaCleDeGrace(): void
    {
        if ($this->selflow_sync_key_hash_precedente === null
            && $this->selflow_sync_key_precedente_expire_at === null) {
            return;
        }

        $this->forceFill([
            'selflow_sync_key_hash_precedente'      => null,
            'selflow_sync_key_precedente_expire_at' => null,
        ])->save();
    }

    /** La grâce ouverte par le dernier renouvellement court-elle encore ? */
    public function graceEncoreOuverte(): bool
    {
        return $this->selflow_sync_key_hash_precedente !== null
            && $this->selflow_sync_key_precedente_expire_at !== null
            && $this->selflow_sync_key_precedente_expire_at->isFuture();
    }

    /**
     * La clé de liaison en clair, pour la présenter à Selflow.
     *
     * Les points d'entrée entrants de Selflow — `company-info`, `tier-info`,
     * `list-companies` — honorent désormais `X-Company-Key` avec la même
     * distinction que notre filtre : 403 si la clé désigne un autre dossier,
     * 401 si elle est inconnue ou révoquée. C'est la **même** clé des deux
     * côtés : elle nomme la paire (entreprise Selflow ↔ dossier Comptaflow).
     *
     * Une clé révoquée ne ressort pas : la présenter ferait un 401 côté Selflow
     * là où l'appelant peut simplement s'abstenir.
     *
     * @return string|null `null` s'il n'y a pas de clé, ou si elle est révoquée
     */
    public function cleDeLiaisonEnClair(): ?string
    {
        if (empty($this->selflow_sync_key_chiffree) || $this->selflow_sync_key_revoked_at) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->selflow_sync_key_chiffree);
        } catch (\Throwable $e) {
            // `APP_KEY` a changé depuis : la clé rangée est illisible. On
            // n'échoue pas pour autant — l'appel partira sans en-tête, et la
            // tolérance de transition de Selflow le laissera passer le temps
            // qu'un reprovisionnement repose une clé lisible.
            \Illuminate\Support\Facades\Log::warning(
                'Liaison Selflow : clé de liaison illisible, appel sortant sans X-Company-Key',
                ['company_id' => $this->id]
            );

            return null;
        }
    }

    /**
     * L'en-tête `X-Company-Key`, ou un tableau vide s'il n'y a pas de clé.
     *
     * À passer tel quel à `Http::withHeaders(...)` : un en-tête vide vaudrait
     * « clé inconnue » côté Selflow, donc un 401, là où l'absence d'en-tête
     * passe encore par sa tolérance de transition.
     */
    public function enTeteDeLiaison(): array
    {
        $cle = $this->cleDeLiaisonEnClair();

        return $cle ? ['X-Company-Key' => $cle] : [];
    }

    /** Génère une clé distincte de la liaison Selflow. */
    public function poserUneCleGestionSites(): string
    {
        $cle = 'gds_live_' . \Illuminate\Support\Str::random(48);
        $this->forceFill([
            'gestionsites_sync_key_hash' => hash('sha256', $cle),
            'gestionsites_sync_key_chiffree' => \Illuminate\Support\Facades\Crypt::encryptString($cle),
            'gestionsites_sync_key_revoked_at' => null,
            'gestionsites_linked_at' => now(),
        ])->save();

        return $cle;
    }

    public function cleGestionSitesEnClair(): ?string
    {
        if (!$this->gestionsites_sync_key_chiffree || $this->gestionsites_sync_key_revoked_at) {
            return null;
        }

        try {
            return \Illuminate\Support\Facades\Crypt::decryptString($this->gestionsites_sync_key_chiffree);
        } catch (\Throwable) {
            return null;
        }
    }

    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function associatedUsers()
    {
        return $this->belongsToMany(User::class, 'company_user', 'company_id', 'user_id')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getAdminUserAttribute()
    {
        if ($this->relationLoaded('admin') && $this->admin) {
            return $this->admin;
        }
        if ($this->user_id) {
            $owner = User::find($this->user_id);
            if ($owner) {
                return $owner;
            }
        }
        $userAdmin = User::where('company_id', $this->id)->where('role', 'admin')->first();
        if ($userAdmin) {
            return $userAdmin;
        }
        $pivotAdmin = $this->associatedUsers()->wherePivot('role', 'admin')->first();
        if ($pivotAdmin) {
            return $pivotAdmin;
        }
        return User::where('company_id', $this->id)->first() ?? $this->associatedUsers()->first();
    }

    /**
     * Toutes les personnes rattachées à l'entreprise, quel que soit le mode de rattachement :
     *  - users.company_id : l'entreprise principale de la personne ;
     *  - table pivot company_user : les personnes affectées à plusieurs comptabilités ;
     *  - companies.user_id : le créateur, premier responsable de l'entreprise.
     *
     * Compter uniquement users.company_id fait apparaître à tort des entreprises
     * « sans utilisateur », alors qu'une entreprise a toujours au moins son créateur.
     *
     * Penser à charger with(['users', 'associatedUsers', 'admin']) pour éviter le N+1.
     */
    /**
     * Cette personne est-elle responsable de l'entreprise ?
     * C'est le cas de son créateur, de l'admin dont c'est l'entreprise principale
     * et de toute personne affectée avec le rôle admin.
     * Un responsable gère la comptabilité de bout en bout : exercices compris.
     */
    public function estResponsable($user): bool
    {
        if (!$user) {
            return false;
        }

        if ((int) $this->user_id === (int) $user->id) {
            return true;
        }

        if ((int) $user->company_id === (int) $this->id && method_exists($user, 'isAdmin') && $user->isAdmin()) {
            return true;
        }

        // Le gérant du cabinet répond de tous ses dossiers, y compris ceux
        // qu'un collaborateur a ouverts, et ceux dont le créateur a disparu.
        if ($this->cabinet_id
            && \App\Models\Cabinet::where('id', $this->cabinet_id)->where('user_id', $user->id)->exists()) {
            return true;
        }

        return $this->associatedUsers()
            ->where('users.id', $user->id)
            ->wherePivot('role', 'admin')
            ->exists();
    }

    /** Le cabinet qui porte ce dossier, s'il y en a un. */
    public function cabinet()
    {
        return $this->belongsTo(\App\Models\Cabinet::class, 'cabinet_id');
    }

    public function membres()
    {
        return collect()
            ->merge($this->users)
            ->merge($this->associatedUsers)
            ->push($this->admin)
            ->filter()
            ->unique('id')
            ->sortBy(function ($user) {
                // Les administrateurs en premier, puis par nom
                return ($user->role === 'admin' ? '0' : '1') . ' ' . mb_strtolower($user->name ?? '');
            })
            ->values();
    }
      public function children()
    {
        return $this->hasMany(Company::class, 'parent_company_id');
    }

    // Ajout d'une relation pour le parent (compagnie mère)
    public function parent()
    {
        return $this->belongsTo(Company::class, 'parent_company_id');
    }

    public function childCompanies()
    {
        return $this->hasMany(Company::class, 'parent_company_id');
    }

    /**
     * Get all of the plans comptables for the company.
     */
    public function plansComptables()
    {
        return $this->hasMany(PlanComptable::class, 'company_id');
    }
    public function ecritures()
    {
        return $this->hasMany(EcritureComptable::class, 'company_id');
    }

    /** Son propre abonnement, quand elle est indépendante (sans cabinet). */
    public function abonnement()
    {
        return $this->hasOne(\App\Models\Abonnement::class, 'company_id')
            ->where('titulaire_type', \App\Models\Abonnement::TITULAIRE_ENTREPRISE);
    }
}
