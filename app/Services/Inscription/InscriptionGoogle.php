<?php

namespace App\Services\Inscription;

use App\Mail\InscriptionAccesOuvertMail;
use App\Mail\InscriptionANouvelleDemandeMail;
use App\Mail\InscriptionRecueMail;
use App\Models\Abonnement;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\User;
use App\Services\Abonnements\AvisAbonnement;
use App\Services\Abonnements\GestionAbonnements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Inscription par Google, validée à la main par le super administrateur.
 *
 * Le parcours suit celui du formulaire classique : le nom de l'entreprise
 * (ou du cabinet) d'abord, puis le choix du pack. Ce n'est qu'à ce moment que
 * le compte est ouvert, inactif, et que partent les deux courriels : « votre
 * inscription est prise en compte » au client, « nouvelle inscription à
 * valider » aux super administrateurs. Aucun courriel ne part avant que le
 * client ait donné le nom de sa structure.
 *
 * Tant que la clé de paiement n'est pas branchée, l'essai gratuit ne démarre
 * qu'à la validation : les jours d'attente ne sont pas décomptés.
 */
class InscriptionGoogle
{
    public const SESSION = 'inscription_google';

    /**
     * Ouvre le compte en attente et renvoie l'utilisateur créé.
     *
     * @param array{google_id: string, email: string, avatar: ?string, prenom: string, nom: string,
     *              entreprise: string, juridique_form: ?string, activity: ?string, telephone: ?string} $d
     */
    public function ouvrir(array $d, string $pack): User
    {
        $estCabinet = $pack === 'cabinet';

        $user = DB::transaction(function () use ($d, $estCabinet) {
            $company = null;
            if (!$estCabinet) {
                $company = Company::create([
                    'company_name' => $d['entreprise'],
                    'juridique_form' => $d['juridique_form'] ?? '',
                    'activity' => $d['activity'] ?? '',
                    'social_capital' => 0,
                    'status' => 'Actif',
                    'is_active' => 1,
                    'phone_number' => $d['telephone'] ?? null,
                    // Le courriel d'une société est unique : on ne le reprend
                    // que s'il est libre (il reste facultatif).
                    'email_adresse' => Company::where('email_adresse', $d['email'])->exists() ? null : $d['email'],
                    'parent_company_id' => null,
                    'company_code' => self::nouveauCodeEntreprise(),
                    'pack' => 'entreprise',
                ]);
            }

            $user = User::create([
                'name' => $d['prenom'],
                'last_name' => $d['nom'],
                'email_adresse' => $d['email'],
                'google_id' => $d['google_id'],
                'avatar' => $d['avatar'] ?? null,
                'password' => bcrypt(Str::random(40)),
                'role' => 'admin',
                'company_id' => $company?->id,
                'phone_number' => $d['telephone'] ?? null,
                'habilitations' => self::habilitationsDuSouscripteur(),
                'pack' => $estCabinet ? 'cabinet' : 'entreprise',
                'is_active' => false,
                'is_online' => 0,
                'inscription_en_attente_at' => now(),
            ]);

            if ($estCabinet) {
                $cabinet = Cabinet::create([
                    'nom' => $d['entreprise'],
                    'code' => Cabinet::genererCode($d['entreprise']),
                    'user_id' => $user->id,
                ]);
                $cabinet->membres()->syncWithoutDetaching([$user->id => ['role' => 'gerant']]);
            }

            if ($company) {
                $company->user_id = $user->id;
                $company->save();
                $company->associatedUsers()->syncWithoutDetaching([$user->id => ['role' => 'admin']]);
            }

            return $user;
        });

        $this->envoyerApresReponse(function () use ($user, $d, $pack) {
            self::envoyer($user->email_adresse, new InscriptionRecueMail($d['prenom'], $d['entreprise'], $pack, $user->email_adresse));
            foreach (self::adressesSuperAdmins() as $adresse) {
                self::envoyer($adresse, new InscriptionANouvelleDemandeMail(
                    trim($d['prenom'] . ' ' . $d['nom']),
                    $user->email_adresse,
                    $d['entreprise'],
                    $pack,
                    $d['telephone'] ?? null,
                    now(),
                    route('superadmin.access'),
                ));
            }
        });

        return $user;
    }

    /**
     * Le super administrateur active le compte : fin de l'attente, essai
     * gratuit, courriel « accès ouvert ». Sans effet hors inscription en attente.
     */
    public function valider(User $user): bool
    {
        if (!$user->inscription_en_attente_at) {
            return false;
        }

        $user->forceFill(['inscription_en_attente_at' => null])->save();

        $essais = app(GestionAbonnements::class);
        $cabinet = Cabinet::where('user_id', $user->id)->first();
        if ($cabinet) {
            $essais->demarrerEssai(Abonnement::TITULAIRE_CABINET, (int) $cabinet->id);
            $structure = $cabinet->nom;
        } else {
            if ($user->company_id) {
                $essais->demarrerEssai(Abonnement::TITULAIRE_ENTREPRISE, (int) $user->company_id);
            }
            $structure = optional(Company::find($user->company_id))->company_name;
        }

        $this->envoyerApresReponse(function () use ($user, $structure) {
            self::envoyer($user->email_adresse, new InscriptionAccesOuvertMail(
                (string) $user->name,
                (string) $structure,
                Abonnement::DUREE_ESSAI_JOURS,
                route('login'),
            ));
        });

        return true;
    }

    /** @return array<int, string> */
    public static function adressesSuperAdmins(): array
    {
        return User::where('role', 'super_admin')
            ->where('is_active', true)
            ->pluck('email_adresse')->filter()->unique()->values()->all();
    }

    /** Toutes les habilitations, hors section Super Admin (comme le formulaire classique). */
    public static function habilitationsDuSouscripteur(): array
    {
        $habilitations = [];
        foreach (config('accounting_permissions.permissions', []) as $section => $permissions) {
            if (!is_array($permissions) || str_contains($section, 'Super Admin')) {
                continue;
            }
            foreach (array_keys($permissions) as $cle) {
                $habilitations[$cle] = '1';
            }
        }

        return $habilitations;
    }

    private static function nouveauCodeEntreprise(): string
    {
        do {
            $code = 'ENT-' . strtoupper(Str::random(6));
        } while (Company::where('company_code', $code)->exists());

        return $code;
    }

    private static function envoyer(string $adresse, $mail): void
    {
        if (!AvisAbonnement::mailsConfigures()) {
            return;
        }
        try {
            Mail::to($adresse)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Inscription Google : courriel non envoyé à ' . $adresse . ' (' . $e->getMessage() . ')');
        }
    }

    /** Une poignée de main SMTP prend plusieurs secondes : on n'y fait pas attendre la page. */
    private function envoyerApresReponse(\Closure $envoi): void
    {
        if (app()->runningUnitTests()) {
            $envoi();

            return;
        }
        dispatch($envoi)->afterResponse();
    }
}
