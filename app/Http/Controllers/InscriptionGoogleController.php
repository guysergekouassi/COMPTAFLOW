<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Inscription\InscriptionGoogle;
use Illuminate\Http\Request;

/**
 * Suite d'une inscription commencée par « Se connecter avec Google ».
 *
 * Même parcours que le formulaire classique : 1. le nom de l'entreprise (ou
 * du cabinet), 2. le choix du pack, 3. « inscription prise en compte, en cours
 * de validation ». Rien n'est créé et aucun courriel ne part avant l'étape 2.
 */
class InscriptionGoogleController extends Controller
{
    public function entreprise(Request $request)
    {
        $google = $request->session()->get(InscriptionGoogle::SESSION);
        if (!$google) {
            return redirect()->route('login');
        }

        return view('landing.inscription_google_entreprise', ['google' => $google]);
    }

    public function enregistrerEntreprise(Request $request)
    {
        $google = $request->session()->get(InscriptionGoogle::SESSION);
        if (!$google) {
            return redirect()->route('login');
        }

        $donnees = $request->validate([
            'entreprise' => 'required|string|max:191',
            'prenom' => 'required|string|max:255',
            'nom' => 'nullable|string|max:255',
            'juridique_form' => 'nullable|string|max:100',
            'activity' => 'nullable|string|max:255',
            'telephone' => 'nullable|string|max:50',
        ], [
            'entreprise.required' => 'Indiquez le nom de votre entreprise ou de votre cabinet.',
            'prenom.required' => 'Indiquez votre prénom.',
        ]);

        $request->session()->put(InscriptionGoogle::SESSION, array_merge($google, $donnees, ['nom' => $donnees['nom'] ?? '']));

        return redirect()->route('inscription.google.pack');
    }

    public function pack(Request $request, \App\Http\Controllers\LandingController $landing)
    {
        $google = $request->session()->get(InscriptionGoogle::SESSION);
        if (!$google) {
            return redirect()->route('login');
        }
        if (empty($google['entreprise'])) {
            return redirect()->route('inscription.google.entreprise');
        }

        // Même page que le choix du pack du formulaire classique.
        $vue = $landing->pricing();
        $vue->with('inscriptionGoogle', $google);

        return $vue;
    }

    public function choisirPack(Request $request, InscriptionGoogle $inscription)
    {
        $google = $request->session()->get(InscriptionGoogle::SESSION);
        if (!$google || empty($google['entreprise'])) {
            return redirect()->route('login');
        }

        $pack = $request->validate(['pack' => 'required|in:entreprise,cabinet'])['pack'];

        // Double envoi du formulaire, ou compte ouvert entre-temps : on ne crée rien de plus.
        if (User::where('email_adresse', $google['email'])->exists()) {
            $request->session()->forget(InscriptionGoogle::SESSION);

            return redirect()->route('login')->withErrors([
                'google' => 'Un compte existe déjà avec cette adresse : connectez-vous avec Google.',
            ]);
        }

        $inscription->ouvrir($google, $pack);

        $request->session()->forget(InscriptionGoogle::SESSION);
        $request->session()->put('inscription_google_recue', [
            'prenom' => $google['prenom'],
            'structure' => $google['entreprise'],
            'pack' => $pack,
            'email' => $google['email'],
        ]);

        return redirect()->route('inscription.google.recue');
    }

    public function recue(Request $request)
    {
        $recue = $request->session()->get('inscription_google_recue');
        if (!$recue) {
            return redirect()->route('login');
        }

        return view('landing.inscription_google_recue', ['recue' => $recue]);
    }
}
