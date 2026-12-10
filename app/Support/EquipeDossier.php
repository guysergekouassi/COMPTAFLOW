<?php

namespace App\Support;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * L'équipe de la comptabilité ouverte, et elle seule.
 *
 * Toutes les pages « Équipe & accès » et « Contrôle d'accès » passent par
 * cette classe : la liste des membres, la lecture de leurs droits et le
 * contrôle qu'un identifiant reçu dans une requête désigne bien un membre de
 * l'entreprise courante. Un utilisateur d'une autre entreprise n'y apparaît
 * jamais, et toute action le visant est refusée (404).
 */
class EquipeDossier
{
    /** Types de comptes proposés à la création (valeur => libellé). */
    public const TYPES = [
        'administrateur' => 'Administrateur',
        'admin_secondaire' => 'Admin secondaire',
        'collaborateur' => 'Comptable / collaborateur',
    ];

    public function __construct(public readonly Company $entreprise)
    {
    }

    /** Équipe de l'entreprise ouverte (session), ou null sans entreprise. */
    public static function courante(): ?self
    {
        $user = Auth::user();
        $id = session('current_company_id', $user?->company_id);
        $entreprise = $id ? Company::find($id) : null;

        return $entreprise ? new self($entreprise) : null;
    }

    /** Membres de l'entreprise (rattachés, affectés ou propriétaire), hors super admins. */
    public function membres(): Collection
    {
        return $this->entreprise->membres()
            ->filter(fn (User $u) => $u->role !== 'super_admin')
            ->values();
    }

    /** Le membre désigné par $id, ou 404 s'il n'appartient pas à cette entreprise. */
    public function membreOuEchec($id): User
    {
        $membre = $this->membres()->firstWhere('id', (int) $id);
        abort_if(!$membre, 404, "Cet utilisateur n'appartient pas à votre entreprise.");

        return $membre;
    }

    /** Le compte qui a ouvert la comptabilité : jamais modifiable ici. */
    public function estProprietaire(User $u): bool
    {
        return (int) $this->entreprise->user_id === (int) $u->id;
    }

    /** Le compte est-il « chez » cette entreprise (et non prêté par une autre) ? */
    public function compteRattache(User $u): bool
    {
        return (int) $u->company_id === (int) $this->entreprise->id;
    }

    public function pivot(User $u): ?object
    {
        return DB::table('company_user')
            ->where('company_id', $this->entreprise->id)
            ->where('user_id', $u->id)
            ->first();
    }

    /**
     * Droits de $u sur cette entreprise : ['total' => bool, 'cles' => [...]].
     * Même lecture que User::hasPermission, mais pour l'entreprise de l'équipe.
     */
    public function droits(User $u): array
    {
        $pivot = $this->pivot($u);

        if ($this->estProprietaire($u) || ($pivot && $pivot->role === 'admin')) {
            return ['total' => true, 'cles' => array_keys(self::catalogue())];
        }

        $surDossier = $pivot ? self::normaliser($pivot->habilitations) : [];
        if ($surDossier !== []) {
            return ['total' => false, 'cles' => array_values(array_intersect(array_keys($surDossier), array_keys(self::catalogue())))];
        }

        if ($u->role === 'admin') {
            return ['total' => true, 'cles' => array_keys(self::catalogue())];
        }

        $compte = self::normaliser($u->getRawOriginal('habilitations'));

        return ['total' => false, 'cles' => array_values(array_intersect(array_keys($compte), array_keys(self::catalogue())))];
    }

    /** Type de compte affiché : Propriétaire, Administrateur, Admin secondaire ou Collaborateur. */
    public function type(User $u): string
    {
        if ($this->estProprietaire($u)) {
            return 'proprietaire';
        }
        $droits = $this->droits($u);
        if ($droits['total']) {
            return 'administrateur';
        }

        return $u->role === 'admin' ? 'admin_secondaire' : 'collaborateur';
    }

    public static function libelleType(string $type): string
    {
        return $type === 'proprietaire' ? 'Propriétaire' : (self::TYPES[$type] ?? 'Collaborateur');
    }

    /** Statut du compte : actif, suspendu, désactivé. */
    public static function statut(User $u): string
    {
        if ($u->is_blocked) {
            return 'suspendu';
        }

        return $u->is_active ? 'actif' : 'desactive';
    }

    /** Dernière action tracée du membre dans cette entreprise. */
    public function dernieresActivites(Collection $membres): array
    {
        if (!Schema::hasTable('audit_logs') || $membres->isEmpty()) {
            return [];
        }

        return DB::table('audit_logs')
            ->where('company_id', $this->entreprise->id)
            ->whereIn('user_id', $membres->pluck('id'))
            ->groupBy('user_id')
            ->selectRaw('user_id, max(created_at) as derniere')
            ->pluck('derniere', 'user_id')
            ->all();
    }

    /**
     * Enregistre les droits de $u sur cette entreprise.
     * $cles = null : accès total ; sinon la liste des habilitations accordées.
     */
    public function enregistrerDroits(User $u, ?array $cles): void
    {
        $retenues = $cles === null ? null : self::filtrer($cles);

        DB::table('company_user')->updateOrInsert(
            ['company_id' => $this->entreprise->id, 'user_id' => $u->id],
            [
                'role' => $retenues === null ? 'admin' : 'comptable',
                'habilitations' => $retenues === null ? null : json_encode($retenues),
                'updated_at' => now(),
            ]
        );

        // Le compte rattaché à cette entreprise garde les mêmes cases : c'est
        // ce qu'on relit quand aucune affectation n'est trouvée.
        if ($this->compteRattache($u) && $u->role !== 'admin') {
            $u->habilitations = $retenues ?? User::catalogueMetier();
            $u->save();
        }
    }

    /** Catalogue des habilitations d'une comptabilité (clé => libellé), hors Super Admin. */
    public static function catalogue(): array
    {
        $cles = [];
        foreach (self::sections() as $permissions) {
            $cles += $permissions;
        }

        return $cles;
    }

    /** Sections du catalogue (rubrique du menu => [clé => libellé]), hors Super Admin. */
    public static function sections(): array
    {
        return collect(config('accounting_permissions.permissions', []))
            ->filter(fn ($p, $section) => is_array($p) && !str_contains($section, 'Super Admin'))
            ->all();
    }

    /** Ne garde que les clés du catalogue, au format [clé => "1"]. */
    public static function filtrer(array $cles): array
    {
        $catalogue = self::catalogue();
        $retenues = [];
        foreach ($cles as $k => $v) {
            $cle = is_int($k) ? $v : $k;
            $actif = is_int($k) ? true : in_array($v, ['1', 1, true, 'on'], true);
            if (is_string($cle) && $actif && array_key_exists($cle, $catalogue)) {
                $retenues[$cle] = '1';
            }
        }

        return $retenues;
    }

    /**
     * Lit des habilitations quel que soit leur format historique : tableau
     * associatif, liste de clés, JSON, JSON encodé deux fois.
     */
    public static function normaliser($brut): array
    {
        for ($i = 0; $i < 3 && is_string($brut); $i++) {
            $brut = json_decode($brut, true);
        }
        if (!is_array($brut)) {
            return [];
        }

        $res = [];
        foreach ($brut as $k => $v) {
            if (is_int($k) && is_string($v)) {
                $res[$v] = '1';
            } elseif (is_string($k) && in_array($v, ['1', 1, true], true)) {
                $res[$k] = '1';
            }
        }

        return $res;
    }
}
