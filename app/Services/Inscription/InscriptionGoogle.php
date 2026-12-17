<?php

namespace App\Services\Inscription;

use App\Mail\InscriptionConfirmeeMail;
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
 * Inscription par Google.
 *
 * Le parcours suit celui du formulaire classique : le nom de l'entreprise
 * (ou du cabinet) d'abord, puis le choix du pack. Ce n'est qu'à ce moment que
 * le compte est ouvert, avec son essai gratuit, comme au formulaire classique,
 * et que part le courriel de confirmation. Aucun courriel ne part avant que le
 * client ait donné le nom de sa structure, et jamais de nom provisoire.
 */
class InscriptionGoogle
{
    public const SESSION = 'inscription_google';

    /**
     * Ouvre le compte (actif, avec son essai gratuit) et renvoie l'utilisateur créé.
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
                'is_active' => true,
                'is_online' => 1,
            ]);

            $cabinet = null;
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

            // Essai gratuit de 7 jours, comme au formulaire classique.
            $essais = app(GestionAbonnements::class);
            $essai = $cabinet
                ? $essais->demarrerEssai(Abonnement::TITULAIRE_CABINET, (int) $cabinet->id)
                : $essais->demarrerEssai(Abonnement::TITULAIRE_ENTREPRISE, (int) $company->id);
            $user->setRelation('essaiOuvert', $essai);

            return $user;
        });

        $essai = $user->getRelation('essaiOuvert');
        $finEssai = $essai?->date_echeance ? \Illuminate\Support\Carbon::parse($essai->date_echeance) : null;
        $this->envoyerApresReponse(function () use ($user, $d, $pack, $finEssai) {
            self::envoyer($user->email_adresse, new InscriptionConfirmeeMail(
                $d['prenom'],
                $d['entreprise'],
                $pack,
                $user->email_adresse,
                Abonnement::DUREE_ESSAI_JOURS,
                $finEssai,
                route('login'),
            ));
        });

        return $user;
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
