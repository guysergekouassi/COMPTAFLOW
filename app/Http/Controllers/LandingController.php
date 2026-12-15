<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use App\Mail\WelcomeEmail;

class LandingController extends Controller
{
    /**
     * Affiche la page vitrine
     */
    public function index()
    {
        return view('landing.index', ['offres' => $this->offresActives()]);
    }

    /**
     * Affiche la page de choix du pack (pricing)
     */
    public function pricing()
    {
        return view('landing.pricing', ['offres' => $this->offresActives()]);
    }

    /**
     * Politique de confidentialité (page publique, ancre #confidentialite).
     */
    public function confidentialite()
    {
        return view('landing.politique', ['section' => 'confidentialite']);
    }

    /**
     * Conditions générales d'utilisation (même page, ouverte sur l'ancre #cgu).
     */
    public function conditions()
    {
        return view('landing.politique', ['section' => 'cgu']);
    }

    /**
     * Offres actives du catalogue du super admin, groupées par cible (entreprise, cabinet).
     */
    private function offresActives()
    {
        if (! \App\Services\Abonnements\GestionAbonnements::disponible()) {
            return collect();
        }

        try {
            return \App\Models\OffreAbonnement::actives()->orderBy('niveau')->orderBy('prix_mensuel')->get()->groupBy('cible');
        } catch (\Illuminate\Database\QueryException $e) {
            // Base pas encore migrée : la page publique reste affichable, sans grille de prix.
            return collect();
        }
    }

    /**
     * Affiche le formulaire d'inscription en fonction du type
     */
    public function registerForm($type)
    {
        // Le Pack Comptable a ete retire : les anciens liens basculent sur le Pack Entreprise.
        if ($type === 'comptable') {
            $type = 'entreprise';
        }

        if (!in_array($type, ['entreprise', 'cabinet'])) {
            return redirect()->route('landing.pricing')->with('error', 'Type de pack invalide.');
        }

        $generatedCode = null;
        if ($type !== 'cabinet') {
            // Générer un code d'accès par défaut pour l'inscription
            $prefix = 'ENT';
            do {
                $generatedCode = $prefix . '-' . strtoupper(\Illuminate\Support\Str::random(6));
                $exists = Company::where('company_code', $generatedCode)->exists();
            } while ($exists);
        }

        return view('landing.register', compact('type', 'generatedCode'));
    }

    /**
     * Traite la soumission du formulaire d'inscription
     */
    public function registerSubmit(Request $request)
    {
        $isCabinet = $request->type === 'cabinet';

        // Utiliser l'email admin comme email entreprise si non fourni ou identique
        if (!$isCabinet) {
            $companyEmail = $request->filled('company_email') ? $request->company_email : $request->admin_email;
            $request->merge(['company_email' => $companyEmail]);
        }

        $request->validate([
            'type' => 'required|in:entreprise,cabinet',
            // Le cabinet porte un nom : c'est lui qui s'affiche chez ses membres
            'cabinet_nom' => 'required_if:type,cabinet|nullable|string|max:191',
            // Infos entreprise
            'company_name' => 'required_unless:type,cabinet|nullable|string|max:255',
            'juridique_form' => 'required_unless:type,cabinet|nullable|string|max:100',
            'activity' => 'required_unless:type,cabinet|nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:50',
            'adresse' => 'nullable|string|max:255',
            'code_postal' => 'nullable|string|max:50',
            'country' => 'nullable|string|max:100',
            'company_email' => 'required_unless:type,cabinet|nullable|email|max:255|unique:companies,email_adresse',
            'company_code' => 'required_unless:type,cabinet|nullable|string|max:100|unique:companies,company_code',
            // Infos Admin
            'admin_name' => 'required|string|max:255',
            'admin_last_name' => 'required|string|max:255',
            'admin_email' => 'required|email|max:255|unique:users,email_adresse',
            'admin_password' => 'required|string|min:8|confirmed',
        ], [
            'company_email.unique' => 'Cette adresse e-mail est déjà associée à une autre entreprise. Veuillez en utiliser une différente.',
            'admin_email.unique' => 'Cette adresse e-mail de connexion est déjà utilisée. Veuillez en saisir une autre.',
            'admin_email.required' => 'L\'adresse e-mail de connexion est obligatoire.',
            'admin_password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'admin_password.confirmed' => 'Les mots de passe ne correspondent pas.',
            'cabinet_nom.required_if' => 'Le nom du cabinet est obligatoire.',
        ]);

        try {
            DB::beginTransaction();

            // 1. Déterminer le parent_company_id (0 si c'est la racine, ou via une logique spécifique)
            // Dans ce système, une entreprise principale a parent_company_id = null ou 0.
            
            // 2. Créer l'entreprise (si ce n'est pas un cabinet)
            $company = null;
            if (!$isCabinet) {
                $company = Company::create([
                    'company_name' => $request->company_name,
                    'juridique_form' => $request->juridique_form,
                    'activity' => $request->activity,
                    'social_capital' => $request->social_capital ?? 0,
                    'status' => 'Actif',
                    'is_active' => 1,
                    'city' => $request->city,
                    'adresse' => $request->adresse,
                    'code_postal' => $request->code_postal,
                    'country' => $request->country,
                    'phone_number' => $request->phone_number,
                    'email_adresse' => $request->company_email,
                    'identification_TVA' => $request->identification_TVA,
                    'parent_company_id' => null, // Racine
                    'company_code' => $request->company_code,
                    'pack' => 'entreprise',
                ]);
            }

            // 3. Déterminer les habilitations
            // Si c'est un admin, on laisse vide [] pour qu'il ait TOUT par défaut (isPrincipalAdmin)
            // Si c'est un comptable, on lui donne les accès par défaut définis dans la config
            // Le souscripteur est responsable de sa comptabilité : il recoit toutes
            // les habilitations, hors section Super Admin.
            $habilitations = [];
            foreach (config('accounting_permissions.permissions', []) as $section => $permissions) {
                if (!is_array($permissions) || str_contains($section, 'Super Admin')) {
                    continue;
                }
                foreach (array_keys($permissions) as $cle) {
                    $habilitations[$cle] = "1";
                }
            }

            // 4. Rôle : gérant (admin) dans les deux offres. Celui qui souscrit
            // crée sa comptabilité, il en est donc le premier responsable et doit
            // disposer des pages réservées à l'administrateur. Ce qui sépare les
            // deux offres n'est pas le rôle mais l'espace cabinet : le Pack
            // Entreprise n'en a pas, il tient une seule comptabilité.
            $role = 'admin';

            // 5. Créer l'utilisateur Administrateur
            $user = User::create([
                'name' => $request->admin_name,
                'last_name' => $request->admin_last_name,
                'email_adresse' => $request->admin_email,
                'password' => Hash::make($request->admin_password),
                'role' => $role,
                'company_id' => $company ? $company->id : null, // Lier à l'entreprise
                'phone_number' => $request->admin_phone ?? $request->phone_number,
                'habilitations' => $habilitations,
                'pack' => $isCabinet ? 'cabinet' : 'entreprise',
                'is_active' => 1
            ]);

            // Le cabinet devient l'entité qui regroupera collaborateurs et
            // comptabilités. Son code l'identifie, comme le code entreprise
            // identifie un dossier.
            $cabinet = null;
            if ($isCabinet) {
                $nomCabinet = $request->cabinet_nom ?: trim($request->admin_name . ' ' . $request->admin_last_name);
                $cabinet = Cabinet::create([
                    'nom'     => $nomCabinet,
                    'code'    => Cabinet::genererCode($nomCabinet),
                    'user_id' => $user->id,
                ]);
                $cabinet->membres()->syncWithoutDetaching([$user->id => ['role' => 'gerant']]);
            }

            // Le souscripteur est le premier responsable de son entreprise :
            // createur et membre admin, ce qui lui ouvre l'exercice comptable.
            if ($company) {
                $company->user_id = $user->id;
                $company->save();

                $company->associatedUsers()->syncWithoutDetaching([
                    $user->id => ['role' => 'admin'],
                ]);
            }

            // Essai gratuit de 7 jours : le cabinet (pour tous ses dossiers) ou
            // l'entreprise. À la fin, l'accès est coupé jusqu'au choix d'une offre.
            $essais = app(\App\Services\Abonnements\GestionAbonnements::class);
            if ($cabinet) {
                $essais->demarrerEssai(\App\Models\Abonnement::TITULAIRE_CABINET, (int) $cabinet->id);
            } elseif ($company) {
                $essais->demarrerEssai(\App\Models\Abonnement::TITULAIRE_ENTREPRISE, (int) $company->id);
            }

            DB::commit();

            // 6. Connecter l'utilisateur automatiquement
            Auth::login($user);

            // Pack Entreprise : on ouvre sa comptabilite unique, sans passer par
            // l'espace cabinet auquel il n'a pas acces.
            if ($company) {
                session(['current_company_id' => $company->id]);
            }

            // 7. Bienvenue par courriel, une fois la page rendue.
            // Une poignée de main SMTP prend plusieurs secondes : les faire
            // attendre à l'inscription donnait une création interminable.
            $destinataire = $user->email_adresse;
            $type = $request->type;
            $motDePasse = $request->admin_password;

            dispatch(static function () use ($user, $type, $company, $motDePasse, $destinataire) {
                try {
                    Mail::to($destinataire)->send(new WelcomeEmail($user, $type, $company, $motDePasse));
                } catch (\Throwable $e) {
                    \Log::error('Erreur envoi email bienvenue : ' . $e->getMessage());
                }
            })->afterResponse();

            return redirect()->route('app.dashboard')->with('success', 'Votre compte a été créé avec succès : votre essai gratuit de 7 jours commence aujourd\'hui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création de votre compte : ' . $e->getMessage());
        }
    }
}
