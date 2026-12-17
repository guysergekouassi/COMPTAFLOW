<?php

namespace App\Http\Controllers;

use App\Models\PlanTiers;
use App\Models\PlanComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;

class PlanTiersController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Messages de validation en français, affichés tels quels à l'utilisateur. */
    private const MESSAGES = [
        'numero_de_tiers.required' => "Le numéro du tiers est obligatoire.",
        'numero_de_tiers.max'      => "Le numéro du tiers est trop long.",
        'intitule.required'        => "Le nom du tiers est obligatoire.",
        'intitule.max'             => "Le nom du tiers ne doit pas dépasser 255 caractères.",
        'type_de_tiers.required'   => "Choisissez la catégorie du tiers.",
        'compte_general.required'  => "Choisissez le compte général auquel rattacher ce tiers.",
        'compte_general.exists'    => "Ce compte général n'existe pas dans le plan comptable de ce dossier.",
        'email.email'              => "L'adresse e-mail du tiers n'est pas valide.",
    ];

    /**
     * Refus de validation : 422 avec les messages pour un appel JSON (la saisie
     * lit `error`), retour au formulaire avec les erreurs sinon.
     */
    private function refusDeValidation(Request $request, \Illuminate\Validation\ValidationException $e)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'error'   => implode(' ', $e->validator->errors()->all()),
                'errors'  => $e->errors(),
            ], 422);
        }

        throw $e;
    }

    public function getDernierNumero($racine)
{
    try {
        $user = Auth::user();
        $currentCompanyId = session('current_company_id', $user->company_id);
        
        // Retrieve the dynamic length of tier accounts for this company
        $company = \App\Models\Company::find($currentCompanyId);
        $longueurTotal = $company && $company->tier_digits ? (int) $company->tier_digits : 8;

        $longueurSuffixe = $longueurTotal - strlen($racine);

        Log::debug("Génération numéro tiers - Racine: $racine, Company: $currentCompanyId, Longueur ciblée: $longueurTotal");

        // Récupérer tous les tiers de cette racine pour cette société
        $tiersRacine = PlanTiers::withoutGlobalScopes()
            ->where('company_id', $currentCompanyId)
            ->where('numero_de_tiers', 'like', $racine . '%')
            ->get();

        $maxSuffixe = 0;

        foreach ($tiersRacine as $t) {
            // Identifier les tiers qui ont exactement la bonne longueur pour ne pas interférer avec des numéros obsolètes
            if (strlen($t->numero_de_tiers) === $longueurTotal) {
                $suffixeBrut = substr($t->numero_de_tiers, strlen($racine));
                preg_match('/\d+/', $suffixeBrut, $matches);
                if (!empty($matches)) {
                    $val = (int) $matches[0];
                    if ($val > $maxSuffixe) {
                        $maxSuffixe = $val;
                    }
                }
            }
        }

        $suffixe = $maxSuffixe + 1;

        // Boucle pour trouver le premier numéro DISPONIBLE (évite les collisions même s'il y a des doublons ou des trous)
        do {
            $nouveauNumero = $racine . str_pad($suffixe, $longueurSuffixe, '0', STR_PAD_LEFT);
            $existe = PlanTiers::withoutGlobalScopes()
                ->where('company_id', $currentCompanyId)
                ->where('numero_de_tiers', $nouveauNumero)
                ->exists();
            if ($existe) {
                Log::debug("Collision détectée pour $nouveauNumero, incrémentation...");
                $suffixe++;
            }
        } while ($existe && $suffixe < pow(10, $longueurSuffixe));

        Log::debug("Nouveau numéro proposé: $nouveauNumero");

        return response()->json(['numero' => $nouveauNumero]);
    } catch (\Exception $e) {
        return response()->json(['error' => 'Erreur lors de la récupération du dernier numéro : ' . $e->getMessage()], 500);
    }
}


    public function store(Request $request)
    {
        try {
            $user = Auth::user();
            $currentCompanyId = session('current_company_id', $user->company_id);
            
            Log::info('Création d\'un nouveau plan tiers - User ID: ' . $user->id . ', Company ID: ' . $currentCompanyId);
            
            $request->validate([
                'numero_de_tiers' => 'required|string',
                'compte_general' => [
                    'required',
                    \Illuminate\Validation\Rule::exists('plan_comptables', 'id')->where('company_id', $currentCompanyId)
                ],
                'intitule' => 'required|string',
                'type_de_tiers' => 'required',
            ], self::MESSAGES);

            // Vérifier si le numéro de tiers existe déjà pour cette société
            $numeroExiste = PlanTiers::where('company_id', $currentCompanyId)
                ->where('numero_de_tiers', $request->numero_de_tiers)
                ->exists();

            if ($numeroExiste) {
                Log::warning('Tentative de création d\'un numéro de tiers existant: ' . $request->numero_de_tiers . ' pour la société: ' . $currentCompanyId);
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json(['success' => false, 'error' => 'Ce numéro de tiers existe déjà pour cette société.'], 422);
                }
                return redirect()->back()->with('error', 'Ce numéro de tiers existe déjà pour cette société.');
            }

            $intitule_formate = ucfirst(strtolower($request->intitule));

            Log::info('Création du plan tiers avec les données:', [
                'numero_de_tiers' => $request->numero_de_tiers,
                'compte_general' => $request->compte_general,
                'intitule' => $intitule_formate,
                'type_de_tiers' => $request->type_de_tiers,
                'user_id' => $user->id,
                'company_id' => $currentCompanyId
            ]);

            $planTiers = PlanTiers::create([
                'numero_de_tiers'     => $request->numero_de_tiers,
                'compte_general'      => $request->compte_general,
                'intitule'            => $intitule_formate,
                'type_de_tiers'       => $request->type_de_tiers,
                'user_id'             => $user->id,
                'company_id'          => $currentCompanyId,
                'ncc'                 => $request->ncc,
                'rccm'                => $request->rccm,
                'compte_contribuable' => $request->compte_contribuable,
                'regime'              => $request->regime,
                'email'               => $request->email,
                'telephone'           => $request->telephone,
                'adresse'             => $request->adresse,
            ]);

            Log::info('Plan tiers créé avec succès - ID: ' . $planTiers->id);

            // Vérifier si c'est une requête AJAX
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Plan Tiers créé avec succès',
                    'id' => $planTiers->id,
                    'numero_de_tiers' => $planTiers->numero_de_tiers,
                    'intitule' => $planTiers->intitule
                ]);
            }

            return redirect()->back()->with('success', 'Plan Tiers créé avec succès')->with('reload', true);
        } catch (\Illuminate\Validation\ValidationException $e) {
            // La vraie raison du refus, et non « Une erreur est survenue ».
            return $this->refusDeValidation($request, $e);
        } catch (\Exception $e) {
            Log::error('Échec de création du plan tiers', [
                'company_id' => $currentCompanyId ?? null,
                'user_id' => Auth::id(),
                'exception' => $e,
            ]);
            
            // Vérifier si c'est une requête AJAX
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Une erreur est survenue lors de la création du tiers. Vérifiez les informations et réessayez.'
                ], 500);
            }
            
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la création du tiers. Veuillez réessayer.');
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            $request->validate([
                'numero_de_tiers'     => 'nullable|string|max:255',
                'intitule'            => 'required|string|max:255',
                'type_de_tiers'       => 'required|string',
                'compte_general'      => [
                    'required',
                    \Illuminate\Validation\Rule::exists('plan_comptables', 'id')->where('company_id', $companyId)
                ],
                'ncc'                 => 'nullable|string|max:100',
                'rccm'                => 'nullable|string|max:100',
                'compte_contribuable' => 'nullable|string|max:100',
                'regime'              => 'nullable|string|max:100',
                'email'               => 'nullable|email|max:191',
                'telephone'           => 'nullable|string|max:50',
                'adresse'             => 'nullable|string|max:255',
            ], self::MESSAGES);

            $tiers = PlanTiers::where('company_id', $companyId)->findOrFail($id);
            
            if ($request->filled('numero_de_tiers')) {
                $tiers->numero_de_tiers = $request->numero_de_tiers;
            }
            $tiers->intitule            = $request->intitule;
            $tiers->type_de_tiers       = $request->type_de_tiers;
            $tiers->compte_general      = $request->compte_general;
            $tiers->ncc                 = $request->ncc;
            $tiers->rccm                = $request->rccm;
            $tiers->compte_contribuable = $request->compte_contribuable;
            $tiers->regime              = $request->regime;
            $tiers->email               = $request->email;
            $tiers->telephone           = $request->telephone;
            $tiers->adresse             = $request->adresse;
            $tiers->save();

            return redirect()->back()->with('success', 'Plan de tiers mis à jour avec succès.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->refusDeValidation($request, $e);
        } catch (\Exception $e) {
            Log::error('Échec de mise à jour du plan tiers', ['exception' => $e]);
            return redirect()->back()->with('error', 'Une erreur est survenue lors de la mise à jour du tiers. Veuillez réessayer.');
        }
    }

    public function show($id)
    {
        try {
            $user = Auth::user();
            $currentCompanyId = session('current_company_id', $user->company_id);
            
            $tier = PlanTiers::with(['compte', 'ecritures' => function($query) use ($currentCompanyId) {
                $query->where('company_id', $currentCompanyId)
                      ->orderBy('date', 'desc')
                      ->take(10);
            }])
            ->where('company_id', $currentCompanyId)
            ->findOrFail($id);
            
            // Statistiques pour ce tiers
            $stats = [
                'total_ecritures' => \App\Models\EcritureComptable::where('plan_tiers_id', $id)
                    ->where('company_id', $currentCompanyId)
                    ->count(),
                'total_debit' => \App\Models\EcritureComptable::where('plan_tiers_id', $id)
                    ->where('company_id', $currentCompanyId)
                    ->sum('debit'),
                'total_credit' => \App\Models\EcritureComptable::where('plan_tiers_id', $id)
                    ->where('company_id', $currentCompanyId)
                    ->sum('credit'),
                'solde' => 0
            ];
            
            $stats['solde'] = $stats['total_debit'] - $stats['total_credit'];

            // Récupérer les informations Selflow si l'entreprise est liée
            $selflowTierInfo = null;
            $company = \App\Models\Company::find($currentCompanyId);
            if ($company && $company->selflow_company_id && $company->selflow_sync_status === 'active') {
                try {
                    $selflowUrl = config('app.selflow_api_url', 'http://127.0.0.1:8003');
                    $secret     = config('external_sync.external_sync_secret');
                    // `tier-info` de Selflow exige `X-Company-Key` : sans lui, le
                    // secret partagé suffisait à lire la fiche d'un tiers de
                    // n'importe quelle entreprise. Sa tolérance de transition est
                    // tombée en même temps que les nôtres.
                    $response = \Illuminate\Support\Facades\Http::timeout(4)
                        ->withHeaders($company->enTeteDeLiaison())
                        ->post("{$selflowUrl}/api/external/tier-info", [
                            'secret'             => $secret,
                            'selflow_company_id' => $company->selflow_company_id,
                            'numero_original'    => $tier->numero_original,
                            'numero_de_tiers'    => $tier->numero_de_tiers,
                            'intitule'           => $tier->intitule,
                            'type'               => $tier->type_de_tiers,
                        ]);
                    if ($response->successful() && $response->json('success')) {
                        $selflowTierInfo = $response->json('tier');

                        // Synchroniser automatiquement vers COMPTAFLOW si vide localement
                        $updated = false;
                        foreach (['ncc', 'rccm', 'compte_contribuable', 'regime', 'email', 'telephone', 'adresse'] as $f) {
                            if (empty($tier->$f) && !empty($selflowTierInfo[$f]) && $selflowTierInfo[$f] !== '—') {
                                $tier->$f = $selflowTierInfo[$f];
                                $updated = true;
                            }
                        }
                        if ($updated) {
                            $tier->save();
                        }
                    }
                } catch (\Exception $e) {
                    Log::warning('Impossible de récupérer les infos tier Selflow: ' . $e->getMessage());
                }
            }
            
            return view('plan_tiers_show', compact('tier', 'stats', 'selflowTierInfo'));
            
        } catch (\Exception $e) {
            return redirect()->route('plan_tiers')->with('error', 'Tiers non trouvé : ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $tiers = PlanTiers::where('company_id', $companyId)->findOrFail($id);

            $utilise = \App\Models\EcritureComptable::where('plan_tiers_id', $id)->exists();

            if ($utilise) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce compte tiers car il contient des écritures. Veuillez supprimer toutes les écritures associées avant de tenter la suppression.');
            }

            $tiers->delete();

            return redirect()->back()->with('success', 'Plan de tiers supprimé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression du plan tiers : ' . $e->getMessage());
        }
    }

    public function hub()
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');

        $activeCompanyId = session('current_company_id', $user->company_id);
        $exerciceActif = \App\Support\ListeEcritures::exerciceCourant($activeCompanyId);

        $tiers = PlanTiers::with('compte')->where('company_id', $activeCompanyId)->orderBy('numero_de_tiers')->get();

        // Compteurs : même exercice et même règle de visibilité que la liste
        // des écritures, pour qu'un tiers annoncé actif ne s'ouvre pas sur une
        // liste vide.
        $counts = collect();
        if ($exerciceActif) {
            $counts = \App\Support\ListeEcritures::visibles(
                \App\Models\EcritureComptable::where('company_id', $activeCompanyId)
                    ->where('exercices_comptables_id', $exerciceActif->id)
                    ->whereNotNull('plan_tiers_id'),
                $user
            )
                ->select('plan_tiers_id', DB::raw('count(distinct n_saisie) as total_entries'))
                ->groupBy('plan_tiers_id')
                ->pluck('total_entries', 'plan_tiers_id');
        }

        // Groupement par racine de compte (40 fournisseurs, 41 clients…),
        // sinon par type de tiers : la liste filtre avec la même règle.
        $groupedTiers = $tiers->groupBy(fn ($item) => \App\Support\ListeEcritures::categorieTiers($item));

        return view('plan_tiers_hub', compact('groupedTiers', 'exerciceActif', 'counts'));
    }
}
