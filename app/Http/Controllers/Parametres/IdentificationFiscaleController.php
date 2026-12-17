<?php

namespace App\Http\Controllers\Parametres;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\Liasse\IdentificationEntreprise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Enregistre l'identification fiscale de l'entreprise courante (formulaire
 * partagé par la liasse fiscale et les paramètres de l'entreprise).
 */
class IdentificationFiscaleController extends Controller
{
    public function enregistrer(Request $request, IdentificationEntreprise $service)
    {
        $companyId = (int) session('current_company_id', Auth::user()->company_id);
        $entreprise = Company::findOrFail($companyId);

        $request->validate([
            'email' => 'nullable|email|max:255',
            'forme_juridique' => 'nullable|in:' . implode(',', array_keys(IdentificationEntreprise::FORMES)),
            'regime_fiscal' => 'nullable|in:' . implode(',', array_keys(IdentificationEntreprise::REGIMES)),
            'capital' => 'nullable|string|max:30',
        ]);

        $cles = array_merge(array_keys(IdentificationEntreprise::CHAMPS), array_keys(IdentificationEntreprise::LISTES));
        $service->enregistrer($entreprise, $request->only($cles));

        $retour = (string) $request->input('retour', '');
        // Retour sur ce site seulement : « https://site.ci.pirate.com » ou
        // « https://site.ci@pirate.com » commencent aussi par l'adresse du site.
        $racine = rtrim(url('/'), '/');
        $url = ($retour === $racine || str_starts_with($retour, $racine . '/')) ? $retour : url()->previous();

        return redirect()->to($url)->with('success', 'Identification fiscale enregistrée.');
    }
}
