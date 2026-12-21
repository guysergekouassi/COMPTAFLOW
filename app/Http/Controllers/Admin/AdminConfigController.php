<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\ImportStaging;
use App\Services\PlanSyscohada;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AdminConfigController extends Controller
{
    /**
     * Formats proposés dans « Importation de données » et extensions acceptées.
     * L'ancienne valeur « sage » désigne le format Texte (.txt).
     */
    public const FORMATS_IMPORT = [
        'txt' => ['libelle' => 'Texte (.txt)', 'extensions' => ['txt', 'csv', 'prn']],
        'excel' => ['libelle' => 'Excel/CSV', 'extensions' => ['xlsx', 'xls', 'xlsm', 'ods', 'csv']],
        'xml' => ['libelle' => 'XML', 'extensions' => ['xml']],
        'html' => ['libelle' => 'HTML', 'extensions' => ['html', 'htm']],
    ];

    /** Un import de l'entreprise courante, jamais celui d'une autre (404 sinon). */
    private function importDeLEntreprise($id): ImportStaging
    {
        return ImportStaging::where('company_id', session('current_company_id', Auth::user()->company_id))->findOrFail($id);
    }

    /**
     * Le fichier d'un import déjà validé ou annulé n'est plus conservé
     * (raw_data vidé) : ses écrans de correspondance et d'aperçu n'ont plus
     * rien à montrer. On revient au centre d'import avec un message, au lieu
     * d'une erreur serveur.
     */
    private function importSansFichier(ImportStaging $import): ?\Illuminate\Http\RedirectResponse
    {
        if (is_array($import->raw_data) && $import->raw_data !== []) {
            return null;
        }

        return redirect()->route('admin.import.hub')->with('error',
            "Le fichier de cet import n'est plus disponible (import validé, annulé ou expiré). Relancez un nouvel import si nécessaire.");
    }

    /**
     * Mise à jour des paramètres globaux de l'entreprise
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'accounting_system' => 'required|string|in:SYSCOHADA,PCG,CUSTOM',
            'account_digits' => 'required|integer|min:4|max:12',
            'journal_code_digits' => 'nullable|integer|min:4|max:10',
            'journal_code_type' => 'nullable|string|in:alphanumeric',
            'tier_digits' => 'nullable|integer|min:4|max:15',
            'tier_id_type' => 'nullable|string|in:numeric,alphanumeric',
        ]);

        $user = Auth::user();
        $company = Company::findOrFail(session('current_company_id', $user->company_id));

        $company->update([
            'accounting_system' => $request->accounting_system,
            'account_digits' => $request->account_digits,
            'journal_code_digits' => $request->journal_code_digits ?? $company->journal_code_digits,
            'journal_code_type' => $request->journal_code_type ?? $company->journal_code_type,
            'tier_digits' => $request->tier_digits ?? $company->tier_digits,
            'tier_id_type' => $request->tier_id_type ?? $company->tier_id_type,
        ]);

        return redirect()->back()->with('success', 'Paramètres mis à jour avec succès.');
    }

    /**
     * Gestion du Modèle de Plan Comptable
     */
    public function planComptable()
    {
        $user = Auth::user();
        $mainCompany = Company::findOrFail(session('current_company_id', $user->company_id));
        $plansComptables = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
            ->orderBy('numero_de_compte')
            ->get();

        $hasAccounts = $plansComptables->count() > 0;

        return view('admin.config.plan_comptable', compact('plansComptables', 'hasAccounts', 'mainCompany'));
    }

    /**
     * Gestion du Modèle de Plan Tiers
     */
    public function planTiers()
    {
        $user = Auth::user();
        $planTiers = PlanTiers::where('company_id', session('current_company_id', $user->company_id))
            ->orderBy('numero_de_tiers')
            ->get();

        $plansComptables = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
            ->orderBy('numero_de_compte')
            ->get();

        $mainCompany = Company::findOrFail(session('current_company_id', $user->company_id));

        return view('admin.config.plan_tiers', compact('planTiers', 'plansComptables', 'mainCompany'));
    }

    /**
     * Gestion de la Structure des Journaux
     */
    public function journals()
    {
        $user = Auth::user();
        $mainCompany = Company::findOrFail(session('current_company_id', $user->company_id));
        $journals = CodeJournal::with('account')
            ->where('company_id', session('current_company_id', $user->company_id))
            ->orderBy('code_journal')
            ->get();

        // On récupère aussi le plan comptable pour les comptes de trésorerie
        $plansComptables = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
            ->orderBy('numero_de_compte')
            ->get();

        return view('admin.config.journals', compact('journals', 'mainCompany', 'plansComptables'));
    }

    /**
     * Importation externe, etc.)
     */
    public function externalImport()
    {
        return view('admin.config.external_import');
    }

    /**
     * Charger les écritures importées (Passage de 'imported' à 'approved')
     */
    public function chargeImports()
    {
        $user = Auth::user();

        $importedCount = EcritureComptable::where('company_id', session('current_company_id', $user->company_id))
            ->where('statut', 'imported')
            ->count();

        if ($importedCount === 0) {
            return redirect()->route('admin.config.external_import')
                ->with('info', 'Aucune écriture importée en attente. Veuillez d\'abord importer un fichier.');
        }

        // Passage au statut approved pour toutes les écritures importées de la compagnie
        EcritureComptable::where('company_id', session('current_company_id', $user->company_id))
            ->where('statut', 'imported')
            ->update(['statut' => 'approved']);

        return redirect()->route('accounting_entry_list')
            ->with('success', "$importedCount écritures ont été chargées avec succès dans la liste principale.");
    }

    /**
     * Charger le Plan Comptable SYSCOHADA (4 chiffres)
     */
    /**
     * Charger le Plan Comptable SYSCOHADA (2-4 chiffres)
     */
    public function loadSyscohada4()
    {
        return $this->loadSyscohadaPlan('syscohada_24');
    }

    /**
     * Charger le Plan Comptable SAGE (6 chiffres)
     */
    public function loadSyscohada6()
    {
        return $this->loadSyscohadaPlan('sage_6');
    }

    /**
     * Charger le Plan Comptable DC-KNOWING (8 chiffres)
     */
    public function loadSyscohada8()
    {
        return $this->loadSyscohadaPlan('dc_knowing_8');
    }

    /**
     * Charger le Plan Comptable SYSCOHADA Standard (Interne)
     */
    private function loadSyscohadaPlan($mode = 'syscohada_24')
    {
        try {
            $user = Auth::user();
            $companyId = (int) session('current_company_id', $user->company_id);
            $company = Company::find($companyId);

            // Source unique : config/syscohada_complet.php (voir PlanSyscohada).
            if (empty(PlanSyscohada::referentiel())) {
                return redirect()->back()->with('error', 'Erreur: Le fichier SYSCOHADA complet est introuvable ou vide.');
            }

            $longueurs = ['sage_6' => 6, 'dc_knowing_8' => 8];
            $longueur = $longueurs[$mode] ?? null; // SYSCOHADA (2-4) : numéros tels quels

            // Le dossier a une longueur de compte : on ne mélange pas deux longueurs.
            if ($longueur !== null && !empty($company?->account_digits) && (int) $company->account_digits !== $longueur) {
                return redirect()->back()->with('error', "Ce dossier est configuré avec des comptes à {$company->account_digits} chiffres : chargez le modèle à {$company->account_digits} chiffres ou changez d'abord la longueur.");
            }

            $dejaPresents = PlanComptable::where('company_id', $companyId)->count();

            DB::beginTransaction();
            // Complète le plan : les comptes déjà présents ne sont ni écrasés ni dupliqués.
            $count = PlanSyscohada::completer($companyId, (int) $user->id, $longueur);
            DB::commit();

            $modeNames = [
                'syscohada_24' => 'SYSCOHADA (2-4)',
                'sage_6' => 'COMPTES SAGE (6)',
                'dc_knowing_8' => 'COMPTES DC-KNOWING (8)'
            ];
            $modeName = $modeNames[$mode] ?? 'SYSCOHADA';

            $message = $dejaPresents > 0
                ? "Plan complété : $count comptes ajoutés au format $modeName, les $dejaPresents comptes existants sont conservés."
                : "$count comptes chargés avec succès dans le format $modeName.";

            return redirect()->back()->with('success', $message);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Erreur lors du chargement : ' . $e->getMessage());
        }
    }

    /**
     * Génération de Plan Comptable Personnalisé
     */
    public function generateCustomPlan(Request $request)
    {
        $request->validate([
            'digits' => 'required|integer|min:4|max:12',
            'system' => 'required|string|in:SYSCOHADA,PCG,CUSTOM',
            'sequential' => 'required|string|in:oui,non',
            'seq_prefix' => 'nullable|string',
            'seq_start' => 'nullable|integer|min:0|max:9',
            'seq_end' => 'nullable|integer|min:0|max:9',
        ]);

        try {
            $user = Auth::user();
            $digits = $request->digits;

            // On utilise les libellés SYSCOHADA par défaut (même pour CUSTOM comme demandé)
            $templates = [
                '1' => 'Comptes de capitaux propres',
                '2' => 'Comptes d\'immobilisations',
                '3' => 'Comptes de stocks',
                '4' => 'Comptes de tiers',
                '5' => 'Comptes de trésorerie',
                '6' => 'Comptes de charges des activités ordinaires',
                '7' => 'Comptes de produits des activités ordinaires',
                '8' => 'Comptes des autres charges et produits',
                '9' => 'Comptes des engagements hors bilan'
            ];

            DB::beginTransaction();
            $count = 0;

            foreach ($templates as $classPrefix => $intitule) {
                // Génération de base pour la classe
                $numeroBase = str_pad($classPrefix, $digits, '0', STR_PAD_RIGHT);

                if (!PlanComptable::where('company_id', session('current_company_id', $user->company_id))->where('numero_de_compte', $numeroBase)->exists()) {
                    PlanComptable::create([
                        'numero_de_compte' => $numeroBase,
                        'intitule' => "CLASSE $classPrefix - $intitule",
                        'user_id' => $user->id,
                        'company_id' => session('current_company_id', $user->company_id),
                        'adding_strategy' => 'auto'
                    ]);
                    $count++;
                }

                // Si séquentiel, on génère une série
                if ($request->sequential === 'oui') {
                    $prefix = $classPrefix . ($request->seq_prefix ?? '');
                    for ($i = $request->seq_start; $i <= $request->seq_end; $i++) {
                        $numero = str_pad($prefix . $i, $digits, '0', STR_PAD_RIGHT);

                        if (strlen($numero) <= $digits && !PlanComptable::where('company_id', session('current_company_id', $user->company_id))->where('numero_de_compte', $numero)->exists()) {
                            PlanComptable::create([
                                'numero_de_compte' => $numero,
                                'intitule' => "Compte $numero (Généré)",
                                'user_id' => $user->id,
                                'company_id' => session('current_company_id', $user->company_id),
                                'adding_strategy' => 'auto'
                            ]);
                            $count++;
                        }
                    }
                }
            }

            DB::commit();
            return redirect()->back()->with('success', "$count comptes générés avec succès.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Erreur de génération : ' . $e->getMessage());
        }
    }

    /**
     * Réinitialiser / Annuler le Plan Comptable
     */
    public function resetPlanComptable()
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            // Récupérer les identifiants uniques des comptes liés à des écritures
            $linkedIds = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->whereNotNull('plan_comptable_id')
                ->pluck('plan_comptable_id')
                ->unique()
                ->toArray();

            // Supprimer uniquement les comptes non liés
            $deletedCount = \App\Services\SuppressionTracee::supprimer(
                PlanComptable::where('company_id', $companyId)->whereNotIn('id', $linkedIds)
            );

            $remainingCount = PlanComptable::where('company_id', $companyId)->count();

            if ($remainingCount > 0) {
                return redirect()->back()->with('warning', "$deletedCount comptes ont été supprimés. Cependant, $remainingCount comptes n'ont pas pu être supprimés car ils sont liés à des écritures.");
            }

            return redirect()->back()->with('success', 'Plan comptable réinitialisé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la réinitialisation : ' . $e->getMessage());
        }
    }

    /**
     * Réinitialiser / Annuler le Plan Tiers
     */
    public function resetPlanTiers()
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            // Récupérer les identifiants uniques des tiers liés à des écritures
            $linkedIds = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->whereNotNull('plan_tiers_id')
                ->pluck('plan_tiers_id')
                ->unique()
                ->toArray();

            // Supprimer uniquement les tiers non liés
            $deletedCount = \App\Services\SuppressionTracee::supprimer(
                PlanTiers::where('company_id', $companyId)->whereNotIn('id', $linkedIds)
            );

            $remainingCount = PlanTiers::where('company_id', $companyId)->count();

            if ($remainingCount > 0) {
                return redirect()->back()->with('warning', "$deletedCount tiers ont été supprimés. Cependant, $remainingCount tiers n'ont pas pu être supprimés car ils sont liés à des écritures.");
            }

            return redirect()->back()->with('success', 'Plan tiers réinitialisé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la réinitialisation : ' . $e->getMessage());
        }
    }

    /**
     * Réinitialiser / Annuler les Journaux
     */
    public function resetJournals()
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            // Récupérer les identifiants uniques des journaux liés à des écritures
            $linkedIds = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->whereNotNull('code_journal_id')
                ->pluck('code_journal_id')
                ->unique()
                ->toArray();

            // Supprimer uniquement les journaux non liés
            $deletedCount = \App\Services\SuppressionTracee::supprimer(
                CodeJournal::where('company_id', $companyId)->whereNotIn('id', $linkedIds)
            );

            $remainingCount = CodeJournal::where('company_id', $companyId)->count();

            if ($remainingCount > 0) {
                return redirect()->back()->with('warning', "$deletedCount journaux ont été supprimés. Cependant, $remainingCount journaux n'ont pas pu être supprimés car ils sont liés à des écritures.");
            }

            return redirect()->back()->with('success', 'Modèle de journaux réinitialisé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la réinitialisation : ' . $e->getMessage());
        }
    }

    /**
     * Enregistrer un nouveau compte Master
     */
    public function storeAccount(Request $request)
    {
        $request->validate([
            'numero_de_compte' => 'required|string',
            'intitule' => 'required|string|max:255',
        ]);

        $user = Auth::user();
        $company = Company::findOrFail(session('current_company_id', $user->company_id));
        $digits = $company->account_digits ?? 8;

        // Validation stricte de la longueur
        if (strlen($request->numero_de_compte) != $digits) {
            return redirect()->back()->with('error', "Le numéro de compte doit comporter exactement $digits chiffres.");
        }

        $numero = $request->numero_de_compte;

        $exists = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
            ->where('numero_de_compte', $numero)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Le compte $numero existe déjà dans votre modèle.");
        }

        PlanComptable::create([
            'numero_de_compte' => $numero,
            'intitule' => $request->intitule,
            'user_id' => $user->id,
            'company_id' => session('current_company_id', $user->company_id),
            'adding_strategy' => 'manuel'
        ]);

        return redirect()->back()->with('success', 'Compte ajouté au modèle avec succès.');
    }

    /**
     * Importation des comptes via Excel/CSV
     */
    public function importAccounts(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            // Le chemin du fichier est indispensable : sans lui,
            // `detectDelimiter()` retombe toujours sur « ; » et un CSV séparé
            // par des virgules est lu comme une colonne unique. Les imports
            // des tiers et des journaux le passaient déjà.
            $file = $request->file('file');
            Excel::import(new \App\Imports\MasterPlanImport($file->getRealPath()), $file);
            return redirect()->back()->with('success', 'Importation terminée avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de l\'importation : ' . $e->getMessage());
        }
    }

    /**
     * Importation des tiers via Excel/CSV
     */
    public function importTiers(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            $file = $request->file('file');
            Excel::import(new \App\Imports\MasterTiersImport($file->getRealPath()), $file);
            return redirect()->back()->with('success', 'Importation des tiers terminée avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de l\'importation des tiers : ' . $e->getMessage());
        }
    }

    /**
     * Importation des journaux via Excel/CSV
     */
    public function importJournals(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv,txt',
        ]);

        try {
            $file = $request->file('file');
            Excel::import(new \App\Imports\MasterJournalImport($file->getRealPath()), $file);
            return redirect()->back()->with('success', 'Importation des journaux terminée avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de l\'importation des journaux : ' . $e->getMessage());
        }
    }

    /**
     * Charger les Journaux Standards
     */
    public function loadStandardJournals()
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $company = Company::findOrFail($companyId);
            $digits = $company->journal_code_digits ?? 4;

            $templates = [
                ['prefix' => 'ACH', 'intitule' => 'ACHAT', 'type' => 'Achats', 'base_compte' => null],
                ['prefix' => 'VEN', 'intitule' => 'VENTE', 'type' => 'Ventes', 'base_compte' => null],
                ['prefix' => 'BQ',  'intitule' => 'BANQUE', 'type' => 'Tresorerie', 'base_compte' => '521'],
                ['prefix' => 'CAI', 'intitule' => 'CAISSE', 'type' => 'Tresorerie', 'base_compte' => '571'],
                ['prefix' => 'OD',  'intitule' => 'OPERATION DIVERSE', 'type' => 'Opérations Diverses', 'base_compte' => null],
                ['prefix' => 'RAN', 'intitule' => 'REPORT A NOUVEAU', 'type' => 'REPORT A NOUVEAU', 'base_compte' => null],
            ];

            DB::beginTransaction();
            $count = 0;
            foreach ($templates as $tpl) {
                // Formater le code journal en fonction de la longueur configurée
                $prefix = $tpl['prefix'];
                $nextNum = 1;
                $numStr = (string)$nextNum;
                $numLen = strlen($numStr);
                
                if ($numLen >= $digits) {
                    $code = substr($numStr, -$digits);
                } else {
                    $maxPrefixLen = $digits - $numLen;
                    $actualPrefix = substr($prefix, 0, $maxPrefixLen);
                    $code = $actualPrefix . str_pad($numStr, $digits - strlen($actualPrefix), '0', STR_PAD_LEFT);
                }

                $exists = CodeJournal::where('company_id', $companyId)
                    ->where('code_journal', $code)
                    ->exists();

                if (!$exists) {
                    // Trouver le compte de trésorerie si applicable
                    $compteId = null;
                    $compteNumero = null;
                    if (!empty($tpl['base_compte'])) {
                        $targetNumero = str_pad($tpl['base_compte'], $company->account_digits ?? 8, '0', STR_PAD_RIGHT);
                        $compte = PlanComptable::where('company_id', $companyId)
                            ->where('numero_de_compte', $targetNumero)
                            ->first();

                        if (!$compte) {
                            $compte = PlanComptable::where('company_id', $companyId)
                                ->where('numero_de_compte', 'LIKE', $tpl['base_compte'] . '%')
                                ->orderBy('numero_de_compte')
                                ->first();
                        }

                        if ($compte) {
                            $compteId = $compte->id;
                            $compteNumero = $compte->numero_de_compte;
                        }
                    }

                    CodeJournal::create([
                        'code_journal' => $code,
                        'intitule' => $tpl['intitule'],
                        'type' => $tpl['type'],
                        'compte_de_tresorerie' => $compteId,
                        'compte_de_contrepartie' => $compteNumero,
                        'traitement_analytique' => 0,
                        'user_id' => $user->id,
                        'company_id' => $companyId,
                    ]);

                    if ($tpl['type'] === 'Tresorerie') {
                        \App\Models\tresoreries\Tresoreries::updateOrCreate([
                            'code_journal' => $code,
                            'company_id' => $companyId,
                        ], [
                            'intitule' => $tpl['intitule'],
                            'compte_de_contrepartie' => $compteId,
                            'user_id' => $user->id,
                        ]);
                    }

                    $count++;
                }
            }
            DB::commit();

            return redirect()->back()->with('success', "$count journaux standards chargés avec succès.");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Erreur lors du chargement : ' . $e->getMessage());
        }
    }
    /**
     * Obtenir le prochain numéro de tiers disponible
     */
    public function getNextTierNumber(Request $request)
    {
        try {
            $user = Auth::user();
            $company = Company::findOrFail(session('current_company_id', $user->company_id));
            $digits = (int)($company->tier_digits ?? 8);

            $prefix = $request->input('prefix'); // Préfixe de catégorie (ex: 40, 41)
            $planComptableId = $request->input('plan_comptable_id');
            $intitule = $request->input('intitule', '');

            // Si pas de préfixe fourni, on essaie de l'extraire du compte général
            if (!$prefix && $planComptableId) {
                $planAccount = PlanComptable::find($planComptableId);
                if ($planAccount) {
                    $prefix = substr($planAccount->numero_de_compte, 0, 2);
                }
            }

            if (!$prefix) {
                return response()->json(['success' => false, 'message' => 'Préfixe ou compte collectif requis.'], 400);
            }

        // CORRECTION ANTIGRAVITY : Logique Hybride (Numérique ou Alphanumérique)
        $tierIdType = $company->tier_id_type ?? 'numeric';
        $base = $prefix;

        if ($tierIdType === 'alphanumeric' && !empty($intitule)) {
            // Logique: Racine (Prefix) + Nom (3 car.) + Séquence
            // Nettoyage du nom : majuscules, seulement lettres, max 3
            $cleanName = strtoupper(preg_replace('/[^a-zA-Z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $intitule)));
            $namePart = substr($cleanName, 0, 3);

            // Si le nom est trop court, on complete avec des X ou on prend ce qu'il y a
            if (strlen($namePart) < 1) $namePart = 'XXX';

            $base = $prefix . $namePart;
        }

        // --- Logique commune de recherche de séquence ---
        // On cherche le max séquentiel pour la base déterminée (soit Prefix simple, soit Prefix+Nom)
        // La base peut être "411" (numeric) ou "411DUP" (alphanumeric)

        $availableSpace = max(0, $digits - strlen($base));

        // Si plus de place pour la séquence, on retourne la base tronquée (cas extrême)
        if ($availableSpace === 0) {
            return response()->json([
                'success' => true,
                'next_id' => substr($base, 0, $digits)
            ]);
        }

        $existingTiers = PlanTiers::where('company_id', session('current_company_id', $user->company_id))
            ->where('numero_de_tiers', 'like', $base . '%')
            ->get();

        $maxSeq = 0;
        foreach ($existingTiers as $tier) {
            // On extrait la fin de la chaîne après la base
            $suffix = substr($tier->numero_de_tiers, strlen($base));
            // On vérifie si le suffixe est numérique (la séquence)
            if (is_numeric($suffix)) {
                $maxSeq = max($maxSeq, (int)$suffix);
            }
        }

        $seq = $maxSeq + 1;

        // Construction finale avec padding strict sur l'espace disponible
        $nextId = $base . str_pad($seq, $availableSpace, '0', STR_PAD_LEFT);

        if (strlen($nextId) > $digits) {
            $nextId = substr($nextId, 0, $digits);
        }

            return response()->json([
                'success' => true,
                'next_id' => $nextId,
                'debug' => [
                    'digits' => $digits,
                    'prefix' => $prefix
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Erreur getNextTierNumber: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
    /** Messages de validation des tiers, en français et compréhensibles. */
    private const MESSAGES_TIERS = [
        'numero_de_tiers.required' => "Le numéro du tiers est obligatoire.",
        'numero_de_tiers.max'      => "Le numéro du tiers est trop long.",
        'intitule.required'        => "Le nom du tiers est obligatoire.",
        'intitule.max'             => "Le nom du tiers ne doit pas dépasser 255 caractères.",
        'type_de_tiers.required'   => "Choisissez la catégorie du tiers.",
        'compte_general.required'  => "Choisissez le compte général auquel rattacher ce tiers.",
        'compte_general.exists'    => "Ce compte général n'existe pas dans le plan comptable de ce dossier.",
    ];

    /**
     * Enregistrer un nouveau Tiers Master
     */
    public function storeTier(Request $request)
    {
        // Le compte collectif est demandé ici : un tiers saisi à la main sans
        // compte de rattachement ne sert à rien, et la base le refuse.
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        // Le compte de rattachement doit appartenir au plan de CE dossier : un
        // identifiant d'une autre société était accepté.
        $request->validate([
            'numero_de_tiers' => 'required|string|max:20',
            'intitule' => 'required|string|max:255',
            'type_de_tiers' => 'required|string', // On laisse plus souple pour les nouvelles catégories
            'compte_general' => ['required', \App\Support\ReferentielSociete::compte($companyId)],
        ], self::MESSAGES_TIERS);

        $company = Company::findOrFail($companyId);
        $digits = $company->tier_digits ?? 8;

        $num = strtoupper($request->numero_de_tiers);

        // Sécurité de longueur
        if (strlen($num) != $digits) {
             $prefix = substr($num, 0, 2); // On essaie de garder le préfixe si possible
             $resp = $this->getNextTierNumber(new Request([
                'prefix' => $prefix,
                'intitule' => $request->intitule
             ]));
             $data = $resp->getData();
             if ($data->success) {
                 $num = $data->next_id;
             }
        }

        $exists = PlanTiers::where('company_id', session('current_company_id', $user->company_id))
            ->where('numero_de_tiers', $num)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Le numéro de tiers {$num} existe déjà.");
        }

        PlanTiers::create([
            'numero_de_tiers' => $num,
            'intitule' => mb_strtoupper($request->intitule),
            'type_de_tiers' => $request->type_de_tiers,
            'compte_general' => $request->compte_general,
            'user_id' => $user->id,
            'company_id' => session('current_company_id', $user->company_id),
        ]);

        return redirect()->route('admin.config.plan_tiers')->with('success', 'Tiers ajouté au modèle avec succès.');
    }

    /**
     * Enregistrer un nouveau Journal Master
     */
    public function storeJournal(Request $request)
    {
        $user = Auth::user();
        $company = Company::findOrFail(session('current_company_id', $user->company_id));
            $digits = $company->journal_code_digits ?? 4;
        $codeType = $company->journal_code_type ?? 'alphanumeric';

        $request->validate([
            'code_journal' => 'required|string',
            'intitule' => 'required|string|max:255',
            'type' => 'required|string',
            'compte_de_tresorerie' => 'nullable|string',
            'poste_tresorerie' => 'nullable|string',
            'traitement_analytique' => 'nullable|string|in:oui,non',
            'rapprochement_sur' => 'nullable|string|in:Manuel,Automatique',
        ]);

        $code = strtoupper($request->code_journal);

        // Validation de la longueur
        if (strlen($code) != $digits) {
            return redirect()->back()->with('error', "Le code journal doit comporter exactement $digits caractères.");
        }

        // Validation du type de code (Tous les codes journaux sont toujours de type alphanumérique)
        if (!preg_match('/^[A-Z0-9]+$/', $code)) {
            return redirect()->back()->with('error', "Le code journal doit être uniquement alphanumérique (lettres et chiffres en majuscules).");
        }

        $exists = CodeJournal::where('company_id', session('current_company_id', $user->company_id))
            ->where('code_journal', $code)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Le code journal {$code} existe déjà.");
        }

        $compteId = null;
        if ($request->compte_de_tresorerie) {
            $compteId = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
                ->where('numero_de_compte', $request->compte_de_tresorerie)
                ->value('id');
        }

        $posteTresorerie = $request->poste_tresorerie_autre ?: $request->poste_tresorerie;

        CodeJournal::create([
            'code_journal' => $code,
            'intitule' => mb_strtoupper($request->intitule),
            'type' => $request->type,
            'compte_de_tresorerie' => $compteId,
            'compte_de_contrepartie' => $request->compte_de_contrepartie,
            'poste_tresorerie' => $posteTresorerie,
            'traitement_analytique' => ($request->traitement_analytique === 'oui'),
            'rapprochement_sur' => $request->rapprochement_sur,
            'user_id' => $user->id,
            'company_id' => session('current_company_id', $user->company_id),
        ]);

        return redirect()->back()->with('success', 'Journal ajouté au modèle avec succès.');
    }

    /**
     * Synchronisation du Plan Comptable (Charger depuis l'Admin)
     */
    public function syncPlanComptable(Request $request)
    {
        try {
            $user = Auth::user();
            $currentCompanyId = session('current_company_id');

            if (!$currentCompanyId) {
                return response()->json(['success' => false, 'message' => 'Aucune entité active sélectionnée.'], 400);
            }

            $currentCompany = Company::find($currentCompanyId);
            $parentCompanyId = $currentCompany->parent_company_id ?? $user->company_id;

            if ($currentCompanyId == $parentCompanyId) {
                return response()->json(['success' => false, 'message' => 'Vous êtes déjà sur l\'entité parente.'], 400);
            }

            // Récupérer le plan de l'admin
            $adminPlans = PlanComptable::where('company_id', $parentCompanyId)->get();

            DB::beginTransaction();
            $count = 0;
            foreach ($adminPlans as $plan) {
                $exists = PlanComptable::where('company_id', $currentCompanyId)
                    ->where('numero_de_compte', $plan->numero_de_compte)
                    ->exists();

                if (!$exists) {
                    $newPlan = $plan->replicate();
                    $newPlan->company_id = $currentCompanyId;
                    $newPlan->user_id = $user->id;
                    $newPlan->save();
                    $count++;
                }
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "$count comptes ont été synchronisés avec succès."
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Synchronisation des Tiers
     */
    public function syncPlanTiers(Request $request)
    {
        try {
            $user = Auth::user();
            $currentCompanyId = session('current_company_id');

            $currentCompany = Company::find($currentCompanyId);
            $parentCompanyId = $currentCompany->parent_company_id ?? $user->company_id;

            $adminTiers = PlanTiers::where('company_id', $parentCompanyId)->get();

            DB::beginTransaction();
            $count = 0;
            foreach ($adminTiers as $tier) {
                $exists = PlanTiers::where('company_id', $currentCompanyId)
                    ->where('numero_de_tiers', $tier->numero_de_tiers)
                    ->exists();

                if (!$exists) {
                    $newTier = $tier->replicate();
                    $newTier->company_id = $currentCompanyId;
                    $newTier->save();
                    $count++;
                }
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "$count fiches tiers synchronisées."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Synchronisation des Journaux
     */
    public function syncJournals(Request $request)
    {
        try {
            $user = Auth::user();
            $currentCompanyId = session('current_company_id');

            $currentCompany = Company::find($currentCompanyId);
            $parentCompanyId = $currentCompany->parent_company_id ?? $user->company_id;

            $adminJournals = CodeJournal::where('company_id', $parentCompanyId)->get();

            DB::beginTransaction();
            $count = 0;
            foreach ($adminJournals as $journal) {
                $exists = CodeJournal::where('company_id', $currentCompanyId)
                    ->where('code_journal', $journal->code_journal)
                    ->exists();

                if (!$exists) {
                    $newJournal = $journal->replicate();
                    $newJournal->company_id = $currentCompanyId;
                    $newJournal->save();
                    $count++;
                }
            }
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "$count journaux synchronisés."
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Suppression d'un compte du modèle
     */
    public function deleteAccount($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $account = PlanComptable::where('company_id', $companyId)->findOrFail($id);
            
            $utilise = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->where('plan_comptable_id', $id)
                ->exists();
                
            if ($utilise) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce compte car il est lié à une écriture.');
            }
            
            $account->delete();
            return redirect()->back()->with('success', 'Compte supprimé du modèle avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }

    /**
     * Suppression d'un tiers du modèle
     */
    public function deleteTier($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $tier = PlanTiers::where('company_id', $companyId)->findOrFail($id);
            
            $utilise = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->where('plan_tiers_id', $id)
                ->exists();
                
            if ($utilise) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce plan tiers car il est lié à une écriture.');
            }
            
            $tier->delete();
            return redirect()->back()->with('success', 'Tiers supprimé du modèle avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }

    /**
     * Suppression d'un journal du modèle
     */
    public function deleteJournal($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $journal = CodeJournal::where('company_id', $companyId)->findOrFail($id);
            
            $utilise = \App\Models\EcritureComptable::where('company_id', $companyId)
                ->where('code_journal_id', $id)
                ->exists();
                
            if ($utilise) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce code journal car il est lié à une écriture.');
            }
            
            $journal->delete();
            return redirect()->back()->with('success', 'Journal supprimé du modèle avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }

    /**
     * Mise à jour d'un compte du modèle
     */
    public function updateAccount(Request $request, $id)
    {
        $request->validate([
            'numero_de_compte' => 'required|string',
            'intitule' => 'required|string',
        ]);

        try {
            $user = Auth::user();
            $company = Company::findOrFail(session('current_company_id', $user->company_id));
            $digits = $company->account_digits ?? 8;

            if (strlen($request->numero_de_compte) != $digits) {
                return redirect()->back()->with('error', "Le numéro de compte doit comporter exactement $digits chiffres.");
            }

            $account = PlanComptable::where('company_id', session('current_company_id', $user->company_id))->findOrFail($id);
            $maj = [
                'numero_de_compte' => $request->numero_de_compte,
                'intitule' => mb_strtoupper($request->intitule),
            ];
            $account->update($maj);
            if ($request->has('saisie_analytique') && \App\Services\Analytique\ComptesAnalytiques::colonnePresente()) {
                \Illuminate\Support\Facades\DB::table('plan_comptables')->where('id', $account->id)
                    ->update(['saisie_analytique' => $request->input('saisie_analytique') === 'oui']);
            }
            return redirect()->back()->with('success', 'Compte mis à jour avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la mise à jour : ' . $e->getMessage());
        }
    }

    /**
     * Mise à jour d'un tiers du modèle
     */
    public function updateTier(Request $request, $id)
    {
        $user = Auth::user();
        $request->validate([
            'numero_de_tiers' => 'required|string',
            'intitule' => 'required|string',
            'type_de_tiers' => 'required|string',
            // Compte collectif de la société consultée uniquement.
            'compte_general' => ['required', \App\Support\ReferentielSociete::compte(\App\Support\ReferentielSociete::courante())],
        ], self::MESSAGES_TIERS);

        try {
            $tier = PlanTiers::where('company_id', session('current_company_id', $user->company_id))->findOrFail($id);
            $tier->update([
                'numero_de_tiers' => $request->numero_de_tiers,
                'intitule' => mb_strtoupper($request->intitule),
                'type_de_tiers' => $request->type_de_tiers,
                'compte_general' => $request->compte_general,
            ]);
            return redirect()->back()->with('success', 'Tiers mis à jour avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la mise à jour : ' . $e->getMessage());
        }
    }

    /**
     * Mise à jour d'un journal du modèle
     */
    public function updateJournal(Request $request, $id)
    {
        $user = Auth::user();
        $company = Company::findOrFail(session('current_company_id', $user->company_id));
        $digits = $company->journal_code_digits ?? 4;
        $codeType = $company->journal_code_type ?? 'alphanumeric';

        $request->validate([
            'code_journal' => 'required|string',
            'intitule' => 'required|string',
            'type' => 'required|string',
            'compte_de_tresorerie' => 'nullable|string',
            'compte_de_contrepartie' => 'nullable|string',
            'poste_tresorerie' => 'nullable|string',
            'traitement_analytique' => 'nullable|string|in:oui,non',
            'rapprochement_sur' => 'nullable|string|in:Manuel,Automatique',
        ]);

        $code = strtoupper($request->code_journal);

        // Validation de la longueur
        if (strlen($code) != $digits) {
            return redirect()->back()->with('error', "Le code journal doit comporter exactement $digits caractères.");
        }

        // Validation du type de code (Tous les codes journaux sont toujours de type alphanumérique)
        if (!preg_match('/^[A-Z0-9]+$/', $code)) {
            return redirect()->back()->with('error', "Le code journal doit être uniquement alphanumérique (lettres et chiffres en majuscules).");
        }

        // Unicité
        $exists = CodeJournal::where('company_id', session('current_company_id', $user->company_id))
            ->where('code_journal', $code)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Le code journal {$code} existe déjà.");
        }

        try {
            $journal = CodeJournal::where('company_id', session('current_company_id', $user->company_id))->findOrFail($id);

            $posteTresorerie = $request->poste_tresorerie_autre ?: $request->poste_tresorerie;

            $compteId = null;
            if ($request->compte_de_tresorerie) {
                $compteId = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
                    ->where('numero_de_compte', $request->compte_de_tresorerie)
                    ->value('id');
            }

            $journal->update([
                'code_journal' => $code,
                'intitule' => trim($request->intitule),
                'type' => $request->type,
                'compte_de_tresorerie' => $compteId,
                'compte_de_contrepartie' => $request->compte_de_contrepartie,
                'poste_tresorerie' => $posteTresorerie,
                'traitement_analytique' => ($request->traitement_analytique === 'oui'),
                'rapprochement_sur' => $request->rapprochement_sur,
            ]);
            return redirect()->back()->with('success', 'Journal mis à jour avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la mise à jour : ' . $e->getMessage());
        }
    }

    /**
     * Tunnel d'Importation - Hub
     */
    public function importHub()
    {
        $user = Auth::user();
        $imports = ImportStaging::where('company_id', session('current_company_id', $user->company_id))
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.config.import_hub', compact('imports', 'user'));
    }

    /**
     * Tunnel d'Importation - Upload & Analyse Initiale
     */
    public function importUpload(Request $request)
    {

        try {
            $user = Auth::user();
            $file = $request->file('file');

            if (!$file) {
                return redirect()->back()->with('error', "Aucun fichier n'a été reçu.");
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $type = $request->type;

            $targetCompanyId = session('current_company_id', $user->company_id);

            // Le format choisi dans la liste doit être celui du fichier : un
            // .xlsx chargé en « XML » est refusé avec un message clair au lieu
            // d'un aperçu vide.
            $formats = self::FORMATS_IMPORT;
            $demande = $request->source === 'sage' ? 'txt' : (string) $request->source;
            $source = array_key_exists($demande, $formats) ? $demande : null;
            if ($request->source === 'auto') {
                // Formulaires des pages Plan comptable / Tiers / Journaux : le format suit l'extension.
                foreach ($formats as $cle => $format) {
                    if (in_array($extension, $format['extensions'], true)) {
                        $source = $cle;
                        break;
                    }
                }
                $source ??= 'excel';
            }
            if ($source === null) {
                return redirect()->back()->with('error', 'Choisissez le format du fichier : Texte (.txt), Excel/CSV, XML ou HTML.');
            }
            if (!in_array($extension, $formats[$source]['extensions'], true)) {
                return redirect()->back()->with('error', sprintf(
                    'Le fichier « %s » ne correspond pas au format choisi (%s). Extensions acceptées pour ce format : %s.',
                    $file->getClientOriginalName(),
                    $formats[$source]['libelle'],
                    '.' . implode(', .', $formats[$source]['extensions'])
                ));
            }
            // Certains logiciels exportent en « .xls » une simple page HTML.
            if ($extension === 'xls' && str_starts_with(ltrim((string) @file_get_contents($file->getRealPath(), false, null, 0, 512)), '<')) {
                $extension = 'html';
            }

            // L'exercice cible doit appartenir à l'entreprise courante et être ouvert.
            if ($type === 'courant') {
                $exerciceOk = \App\Models\ExerciceComptable::where('company_id', $targetCompanyId)
                    ->where('id', $request->exercice)->where('cloturer', 0)->exists();
                if (!$exerciceOk) {
                    return redirect()->back()->with('error', "Choisissez un exercice ouvert de l'entreprise pour recevoir les écritures.");
                }
            }


            ImportStaging::where('user_id', $user->id)
                ->where('company_id', $targetCompanyId)
                ->where('type', $request->type)
                ->whereIn('status', ['upload', 'staging'])
                ->delete();

            $sheetData = [];


            if ($extension === 'xml') {
                // --- PARSEUR XML INTELLIGENT & RECURSIF ---
                $xmlString = @file_get_contents($file->getRealPath());
                $xml = @simplexml_load_string($xmlString);
                if (!$xml) return redirect()->back()->with('error', "Format XML illisible.");

                // Fonction de détection du bloc de données répétitif (Recherche de la collection la plus dense)
                $findDataNode = function($node) use (&$findDataNode) {
                    $counts = [];
                    foreach($node->children() as $child) {
                        $n = $child->getName();
                        $counts[$n] = ($counts[$n] ?? 0) + 1;
                    }
                    foreach($counts as $n => $c) if ($c >= 2) return $node->{$n};
                    foreach($node->children() as $child) { $res = $findDataNode($child); if ($res) return $res; }
                    return null;
                };

                $records = $findDataNode($xml);
                if ($records) {
                    $headers = [];
                    $rows = [];
                    foreach($records as $rec) {
                        $rowMap = [];
                        foreach($rec->children() as $f) {
                            $h = strtoupper($f->getName());
                            if (!in_array($h, $headers)) $headers[] = $h;
                            $rowMap[$h] = (string)$f;
                        }
                        // Support des attributs si les enfants sont vides
                        if (empty($rowMap) && count($rec->attributes()) > 0) {
                            foreach($rec->attributes() as $aName => $aVal) {
                                $h = strtoupper($aName);
                                if (!in_array($h, $headers)) $headers[] = $h;
                                $rowMap[$h] = (string)$aVal;
                            }
                        }
                        if (!empty($rowMap)) $rows[] = $rowMap;
                    }
                    $sheetData[] = $headers;
                    foreach($rows as $rm) {
                        $line = [];
                        foreach($headers as $h) $line[] = $rm[$h] ?? '';
                        $sheetData[] = $line;
                    }
                }
            } elseif ($extension === 'html' || $extension === 'htm') {
                // --- EXTRACTEUR HTML (TABLES) ---
                $html = file_get_contents($file->getRealPath());
                $dom = new \DOMDocument();
                @$dom->loadHTML($html);
                $tables = $dom->getElementsByTagName('table');

                if ($tables->length > 0) {
                    // On prend la table qui a le plus de lignes (souvent la table de données)
                    $bestTable = null;
                    $maxRows = 0;
                    foreach ($tables as $t) {
                        if ($t->getElementsByTagName('tr')->length > $maxRows) {
                            $maxRows = $t->getElementsByTagName('tr')->length;
                            $bestTable = $t;
                        }
                    }

                    if ($bestTable) {
                        foreach ($bestTable->getElementsByTagName('tr') as $tr) {
                            $rowData = [];
                            foreach ($tr->getElementsByTagName('td') as $td) $rowData[] = trim($td->nodeValue);
                            if (empty($rowData)) foreach ($tr->getElementsByTagName('th') as $th) $rowData[] = trim($th->nodeValue);
                            if (!empty(array_filter($rowData))) $sheetData[] = $rowData;
                        }
                    }
                }
            } elseif ($extension === 'txt' || $extension === 'csv') {
                // --- ANALYSEUR TXT ULTRA-ROBUSTE (ENCODING + FIXED/DELIM) ---
                $rawContent = file_get_contents($file->getRealPath());
                // Marque d'ordre des octets (BOM) des CSV Excel : sinon le 1er en-tête devient « \u{FEFF}Date ».
                if (str_starts_with($rawContent, "\xEF\xBB\xBF")) {
                    $rawContent = substr($rawContent, 3);
                }

                // 1. DÉTECTION & CONVERSION ENCODING (Export souvent ANSI/ISO)
                $enc = mb_detect_encoding($rawContent, ['UTF-8', 'ISO-8859-1', 'Windows-1252', 'ASCII']);
                if ($enc && $enc !== 'UTF-8') {
                    $rawContent = mb_convert_encoding($rawContent, 'UTF-8', $enc);
                }

                $content = explode("\n", str_replace("\r", "", $rawContent));
                $content = array_filter($content, fn($l) => trim($l) !== '');
                $sample = array_slice($content, 0, 50); // Scan plus large

                // 2. ESSAI DÉLIMITÉ - ordre: \t prioritaire car rarement dans les données
                $delimiters = ["\t", ";", "|", ","];
                $bestDelim  = null;
                $bestScore  = 0;
                $content    = array_values($content);
                $sample     = array_slice($content, 0, 50);

                foreach ($delimiters as $d) {
                    $counts = array_map(fn($l) => substr_count($l, $d), $sample);
                    // Score = minimum des occurrences sur l'échantillon (garantit consistance)
                    $minCount = count($counts) > 0 ? min($counts) : 0;
                    // Avg comme critère secondaire pour départager
                    $avgCols  = count($counts) > 0 ? array_sum($counts) / count($counts) : 0;
                    if ($minCount > 0 && $avgCols > $bestScore) {
                        $bestScore = $avgCols;
                        $bestDelim = $d;
                    }
                }

                if ($bestDelim) {
                    // explode pour \t, | et ; (plus fiable), str_getcsv pour virgule CSV
                    foreach ($content as $l) {
                        if (in_array($bestDelim, ["\t", "|", ";"])) {
                            $sheetData[] = array_map('trim', explode($bestDelim, $l));
                        } else {
                            $sheetData[] = str_getcsv($l, $bestDelim);
                        }
                    }
                } else {
                    // 3. ESSAI LARGEUR FIXE (MAINFRAME / EXPORT ANCIEN)
                    // On cherche les "caniveaux" (colonnes de vides verticaux)
                    $maxL = max(array_map('mb_strlen', $sample) ?: [0]);
                    $density = array_fill(0, $maxL, 0);
                    foreach($sample as $l) {
                        for($i=0; $i<mb_strlen($l); $i++) if (mb_substr($l, $i, 1) !== ' ') $density[$i]++;
                    }

                    $offsets = [0];
                    $inSilence = false;
                    for($i=1; $i<$maxL - 1; $i++) {
                        // Un silence est une zone où la densité est nulle sur TOUT l'échantillon
                        $isVoid = ($density[$i] == 0);
                        if ($isVoid && !$inSilence) {
                            $inSilence = true;
                        } elseif (!$isVoid && $inSilence) {
                            // Fin du silence = nouveau début de colonne
                            $offsets[] = $i;
                            $inSilence = false;
                        }
                    }

                    foreach($content as $l) {
                        $row = [];
                        for($i=0; $i<count($offsets); $i++) {
                            $start = $offsets[$i];
                            $len = isset($offsets[$i+1]) ? ($offsets[$i+1] - $start) : null;
                            $val = $len ? mb_substr($l, $start, $len) : mb_substr($l, $start);
                            $row[] = trim($val);
                        }
                        // Garder seulement les lignes qui ont au moins une donnée utile
                        if (count(array_filter($row)) > 0) $sheetData[] = $row;
                    }
                }
            } else {
                // --- EXCEL STANDARD ---
                // On force l'extraction formatée (formatData=true) pour obtenir les dates telles qu'affichées dans Excel
                // (ex: 21/10/2025 au lieu de 45672)
                $inputFileType = IOFactory::identify($file->getRealPath());
                $reader = IOFactory::createReader($inputFileType);
                $spreadsheet = $reader->load($file->getRealPath());
                $sheet = $spreadsheet->getActiveSheet();
                // On désactive formatData (3ème param) pour obtenir les valeurs brutes (N° série Excel)
                $sheetData = $sheet->toArray(null, true, false, false);
            }

            if (empty($sheetData) || count($sheetData) < 1) {
                return redirect()->back()->with('error', "Aucune donnée n'a pu être extraite.");
            }


            Log::info("IMPORT UPLOAD: Data extracted", [
                'rows_count' => count($sheetData),
                'first_row_cells' => count($sheetData[0] ?? [])
            ]);

            // AUTO-ADAPTATION : On autorise TOUT, c'est le Mapping qui fera le tri.
            // On ne bloque plus par validation rigide.
            $import = ImportStaging::create([
                'company_id' => session('current_company_id', $user->company_id),
                'user_id' => $user->id,
                'exercice_id' => ($request->type === 'courant') ? $request->exercice : null,
                'source' => $source,
                'type' => $request->type,
                'file_name' => $file->getClientOriginalName(),
                'raw_data' => $sheetData,
                'status' => 'upload'
            ]);

            Log::info("IMPORT UPLOAD: Redirecting to mapping", ['import_id' => $import->id]);
            return redirect()->route('admin.import.mapping', $import->id);

        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur critique : ' . $e->getMessage());
        }
    }

    /**
     * Tunnel d'Importation - Interface de Mapping
     */
    public function importMapping($id)
    {
        Log::info("IMPORT MAPPING START", ['import_id' => $id]);
        $import = $this->importDeLEntreprise($id);
        if ($retour = $this->importSansFichier($import)) {
            return $retour;
        }
        // Définition exhaustive des champs et de leurs synonymes pour le mappage intelligent
        $fieldsDictionary = [
            'initial' => [
                'numero_de_compte' => [
                    'label' => 'Numéro de compte',
                    'required' => true,
                    'icon' => 'fa-hashtag',
                    'auto_generate' => true,
                    'match' => ['compte', 'num', 'code', 'acc', 'no', 'numero', 'ncompte', 'noaccount', 'comptenumber', 'comptegeneral', 'cptgen', 'cpt', 'compte_numero', 'compte_num'],
                    'pattern' => '/^\d{3,12}$/',
                    'info' => 'Ce champ sera automatiquement standardisé (longueur fixe) lors de l\'importation.'
                ],
                'intitule' => [
                    'label' => 'Intitulé du compte',
                    'required' => true,
                    'icon' => 'fa-font',
                    'match' => ['intitule', 'libelle', 'nom', 'desc', 'label', 'designation', 'intitule_compte', 'label_compte', 'accountname', 'libelledelasaisie', 'description', 'nomcompte', 'compte_intitule'],
                    'pattern' => '/^[a-zA-Z]/i'
                ],
                'saisie_analytique' => [
                    'label' => 'Saisie analytique (Oui / Non)',
                    'required' => false,
                    'icon' => 'fa-chart-pie',
                    'match' => ['saisie_analytique', 'saisieanalytique', 'saisie_analytiq', 'compte_analytique', 'gestion_analytique', 'analytique_oui_non'],
                    'info' => 'Oui : la ventilation analytique sera proposée d\'office quand ce compte est saisi. Les comptes ventilés dans les écritures importées sont aussi marqués.'
                ],
                // Export Sage « Comptes généraux/analytiques » : une ligne qui porte
                // un N° de plan est une section analytique de cet axe.
                'plan_analytique' => [
                    'label' => 'N° Plan Analytique (sections)',
                    'required' => false,
                    'icon' => 'fa-chart-pie',
                    'match' => ['plan_analytique', 'n_plan_analytique', 'plananalytique', 'no_plan_analytique', 'num_plan_analytique'],
                    'info' => 'Rempli : la ligne est une section analytique de l\'axe portant ce code (N° compte = N° de la section). Vide : compte général.'
                ],
                'abrege' => [
                    'label' => 'Abrégé (sections analytiques)',
                    'required' => false,
                    'icon' => 'fa-tag',
                    'match' => ['abrege', 'abr', 'abreviation', 'intitule_abrege']
                ]
            ],
            'tiers' => [
                'numero_de_tiers' => [
                    'label' => 'Numéro de Tiers',
                    'required' => false,
                    'icon' => 'fa-hashtag',
                    'auto_generate' => true,
                    'match' => ['identifiant', 'id', 'numtiers', 'notiers', 'numerotiers', 'codetiers', 'idtiers', 'comptetiers', 'auxiliaire', 'tiers', 'code_tiers', 'num_tiers', 'tier_num', 'tiers_numero', 'ctiers_numero'],
                    'pattern' => '/^[A-Z0-9]{2,15}$/i',
                    'info' => 'Ce champ sera automatiquement généré. Tout numéro importé sera remplacé par un nouveau numéro conforme à votre configuration.'
                ],
                'intitule' => [
                    'label' => 'Nom / Intitulé',
                    'required' => true,
                    'icon' => 'fa-font',
                    'match' => ['intituledutiers', 'nomdutiers', 'raisondutiers', 'societe', 'intitule', 'nomtiers', 'client', 'fournisseur', 'nom', 'raison', 'raisonsociale', 'denomination', 'libelle', 'name', 'tiers_nom', 'nom_client', 'nom_fournisseur', 'tiers_intitule', 'ctiers_intitule'],
                    'pattern' => '/^[a-zA-Z]/i'
                ],
                'type_de_tiers' => [
                    'label' => 'Catégorie / Type',
                    'required' => false,
                    'icon' => 'fa-tags',
                    'auto_generate' => true,
                    'match' => ['type', 'categorie', 'cat', 'nature', 'naturetiers', 'typetiers', 'qualite', 'classification', 'cat_tiers', 'role', 'statut'],
                    'pattern' => '/^(cl|fo|cli|fou|0|1|2|3)$/i',
                    'info' => 'La catégorie sera automatiquement déterminée à partir du préfixe du numéro de tiers importé.'
                ],
                'compte_general' => [
                    'label' => 'Compte général',
                    'required' => true,
                    'icon' => 'fa-link',
                    'auto_generate' => true,
                    'match' => ['rattachement', 'collectif', 'comptegeneral', 'cptgeneral', 'nocptcollectif', 'compte_collectif', 'compte_general', 'general', 'compte', 'comptecollectif', 'cptcollectif', 'numerocompte', 'numcompte', 'comptetiers', 'collectif_num', 'cpt_collectif', 'compte_numero'],
                    'pattern' => '/^(401|411|4)\d*/'
                ]
            ],
            'journals' => [
                'code_journal' => [
                    'label' => 'Code Journal',
                    'required' => true,
                    'icon' => 'fa-tag',
                    'auto_generate' => true,
                    'match' => ['code', 'jnl', 'abr', 'codejournal', 'journalcode', 'jrn', 'abreviation', 'code_jnl', 'journal_code'], // Removed 'journal' to avoid confusion with Label
                    'pattern' => '/^[A-Z0-9]{2,5}$/i',
                    'info' => 'Le code journal importé sera standardisé.'
                ],
                'intitule' => [
                    'label' => 'Intitulé du Journal',
                    'required' => true,
                    'icon' => 'fa-font',
                    'match' => ['intitule', 'libelle', 'nom', 'label', 'designation', 'intitulejnl', 'nomdujournal', 'jnlname', 'libelle_journal', 'nom_journal', 'journal_intitule', 'journal', 'description'], // 'Journal' is often the name in headers
                    'pattern' => '/^[a-zA-Z]/i'
                ],
                'type' => [
                    'label' => 'Type (Achats, Ventes, etc.)',
                    'required' => true,
                    'icon' => 'fa-layer-group',
                    'auto_generate' => true,
                    'match' => ['type', 'nature', 'cat', 'flux', 'categorie', 'journaltype', 'type_journal', 'classement'],
                    'pattern' => '/^(ach|ven|bq|ca|od|0|1|2|3)$/i'
                ],
                'compte_de_tresorerie' => [
                    'label' => 'Compte Trésorerie',
                    'required' => false,
                    'icon' => 'fa-university',
                    'match' => ['compte_tresorerie', 'treso', 'banque', 'caisse', 'comptetresorerie', 'ncomptetresorerie', 'ctres', 'cpte_treso', 'nocountetresorerie', 'compte_banque', 'num_compte_treso', 'compte_caisse', 'compte_numero'],
                    'pattern' => '/^5\d+/'
                ],
                'traitement_analytique' => ['label' => 'Traitement Analytique', 'required' => false, 'icon' => 'fa-chart-pie', 'match' => ['analytique', 'traitementanalytique', 'sectionana', 'analyt', 'ana', 'analytique_actif', 'trtana', 'gestion_analytique']],
                'rapprochement_sur' => ['label' => 'État Rapprochement', 'required' => false, 'icon' => 'fa-check-double', 'match' => ['rapprochement', 'etatrap', 'rap', 'rappro', 'rapprochement_bancaire', 'rapprochement_manuel', 'bnqrap', 'gestion_rapprochement']]
            ],
            'courant' => [
                'jour' => [
                    'label' => 'Date / Jour',
                    'required' => true,
                    'icon' => 'fa-calendar',
                    'match' => ['date', 'jour', 'period', 'quantieme', 'mvt', 'dateecrit', 'ecrituredate', 'date_operation', 'date_ecriture', 'quantieme', 'ecriture_date', 'dateecr'],
                    'pattern' => '/^\d{1,4}/'
                ],
                'n_saisie' => [
                    'label' => 'N° Saisie / Écriture',
                    'required' => false,
                    'icon' => 'fa-hashtag',
                    'match' => ['n_saisie', 'nsaisie', 'no_saisie', 'num_saisie', 'numero_saisie', 'numero_de_saisie', 'ecriture', 'ecriture_num', 'num_ecriture', 'piece', 'num_piece', 'numero_piece'],
                    'pattern' => '/^.{1,50}$/'
                ],
                'journal' => [
                    'label' => 'Code Journal',
                    'required' => true,
                    'icon' => 'fa-book',
                    'match' => ['journal', 'code', 'jnl', 'jrn', 'codejnl', 'idjnl', 'code_journal', 'jnl_code', 'identifiant_journal', 'ecriture_journal'],
                    'pattern' => '/^[A-Z0-9]{2,5}$/i'
                ],
                'reference' => ['label' => 'Référence Pièce', 'required' => false, 'icon' => 'fa-receipt', 'match' => ['ref', 'piece', 'facture', 'num', 'doc', 'numpiece', 'refpiece', 'ndoc', 'n_piece', 'reference_piece', 'n_facture', 'ecriture_piece', 'ecriture_reference']],
                'compte' => [
                    'label' => 'Numéro Compte',
                    'required' => true,
                    'icon' => 'fa-hashtag',
                    'match' => ['compte', 'num', 'general', 'acc', 'ncompte', 'numaccount', 'compte_general', 'cpt_gen', 'numero_compte', 'ecriture_compte', 'compte_numero'],
                    'pattern' => '/^(?!401|411)\d{3,12}$/' // Ignore les comptes commençant par 401/411 pour favoriser le mapping Tiers
                ],
                'libelle' => ['label' => 'Libellé Opération', 'required' => true, 'icon' => 'fa-font', 'match' => ['libelle', 'desc', 'nom', 'intitule', 'comm', 'objet', 'libelleecrit', 'description', 'intitule_operation', 'commentaire', 'designation_operation', 'ecriture_libelle', 'libelle_operation']],
                'debit' => [
                    'label' => 'Montant Débit',
                    'required' => true,
                    'icon' => 'fa-plus-circle',
                    'match' => ['debit', 'montant', 'flux_d', 'entree', 'amount_d', 'midebit', 'debits', 'montant_debit', 'somme_debit', 'ecriture_debit', 'montant_d', 'ecrc_montant', 'debit_montant'],
                    'is_numeric' => true
                ],
                'credit' => [
                    'label' => 'Montant Crédit',
                    'required' => true,
                    'icon' => 'fa-minus-circle',
                    'match' => ['credit', 'montant_c', 'flux_c', 'sortie', 'amount_c', 'micredit', 'credits', 'montant_credit', 'somme_credit', 'ecriture_credit', 'montant_c', 'ecrc_montant', 'credit_montant'],
                    'is_numeric' => true
                ],
                'tiers' => [
                    'label' => 'Compte Tiers',
                    'required' => false,
                    'icon' => 'fa-user',
                    'match' => ['tier', 'auxiliaire', 'client', 'fourn', 'compte_t', 'aux', 'tiersaux', 'compte_auxiliaire', 'auxiliaire_num', 'tiers_id', 'ecriture_tiers', 'tiers_numero'],
                    'pattern' => '/^(401|411)\d*/' // Priorité absolue aux comptes commençant par 401/411
                ],
                // Ventilation analytique portée directement par la ligne générale (format Sage réel :
                // "N° plan analytique" + "N° section"). Plusieurs paires possibles si la même ligne doit
                // être ventilée sur plusieurs axes en parallèle (ex: Point de vente + Projet en même temps),
                // chaque axe étant ventilé indépendamment à 100% du montant de la ligne.
                'axe_analytique' => [
                    'label' => 'N° Plan Analytique',
                    'required' => false,
                    'icon' => 'fa-sitemap',
                    'match' => ['plan_analytique', 'axe', 'n_plan_analytique', 'plananalytique'],
                    'info' => 'Optionnel : code de l\'axe, utile seulement si plusieurs axes existent en base.'
                ],
                'section_analytique' => [
                    'label' => 'N° Section',
                    'required' => false,
                    'icon' => 'fa-chart-pie',
                    'match' => ['section', 'n_section', 'nsection', 'section_analytique', 'centre_cout', 'pdv', 'point_vente'],
                    'info' => 'Code de la section (doit exister dans Analytique > Sections). Fichier avec un « N° section » par plan : choisir la première de ces colonnes ; les suivantes sont lues d\'elles-mêmes, quel que soit le nombre de plans.'
                ],
                'axe_analytique_2' => [
                    'label' => 'N° Plan Analytique — 2e axe sur la même ligne (facultatif)',
                    'required' => false,
                    'icon' => 'fa-sitemap',
                    'match' => ['plan_analytique_2', 'axe_2', 'axe2'],
                    'info' => 'Optionnel : uniquement si un 2ème axe doit être ventilé en parallèle sur la même ligne.'
                ],
                'section_analytique_2' => [
                    'label' => 'N° Section — 2e axe sur la même ligne (facultatif)',
                    'required' => false,
                    'icon' => 'fa-chart-pie',
                    'match' => ['section_2', 'n_section_2', 'section2'],
                    'info' => 'Code de section pour le 2ème axe. Crée une ventilation supplémentaire, indépendante de l\'Axe 1.'
                ],
                'axe_analytique_3' => [
                    'label' => 'N° Plan Analytique — 3e axe sur la même ligne (facultatif)',
                    'required' => false,
                    'icon' => 'fa-sitemap',
                    'match' => ['plan_analytique_3', 'axe_3', 'axe3'],
                    'info' => 'Optionnel : uniquement si un 3ème axe doit être ventilé en parallèle sur la même ligne.'
                ],
                'section_analytique_3' => [
                    'label' => 'N° Section — 3e axe sur la même ligne (facultatif)',
                    'required' => false,
                    'icon' => 'fa-chart-pie',
                    'match' => ['section_3', 'n_section_3', 'section3'],
                    'info' => 'Code de section pour le 3ème axe. Crée une ventilation supplémentaire, indépendante des Axes 1 et 2.'
                ]
            ]
        ];

        $typeKey = $import->type == 'initial' ? 'initial' : ($import->type == 'journals' ? 'journals' : ($import->type == 'tiers' ? 'tiers' : 'courant'));
        $fields = $fieldsDictionary[$typeKey];

        // LOGIQUE D'INTELLIGENCE AVANCÉE : Détection En-tête vs Données vs Titre (Junk)
        $headers = [];
        $headerIndex = -1;
        $dataStartIndex = 0;
        $maxHeaderMatches = 0;
        $scanLimit = min(count($import->raw_data), 20);

        for ($i = 0; $i < $scanLimit; $i++) {
            $row = $import->raw_data[$i];
            if (empty(array_filter($row))) continue;

            $headerMatches = 0;
            $dataMatches = 0;

            foreach ($row as $cell) {
                $cell = trim((string)$cell);
                if ($cell === '') continue;

                // 1. Détection de patterns de DONNÉES (Dates, Comptes, Montants)
                if (preg_match('/^\d{1,2}[\/\-\.]\d{1,2}[\/\-\.]\d{2,4}$/', $cell) ||
                    preg_match('/^\d{4}[\/\-\.]\d{1,2}[\/\-\.]\d{1,2}$/', $cell)) {
                    $dataMatches += 2;
                }
                // Compte ou Numéro : numérique 4+ chiffres
                if (is_numeric($cell) && strlen($cell) >= 4 && strlen($cell) <= 12) {
                    $dataMatches++;
                }

                // 2. Détection de MOTS-CLÉS d'en-tête
                try {
                    $cleanCell = preg_replace('/[^a-z]/', '', strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $cell)));
                } catch (\Exception $e) { $cleanCell = ''; }

                if (empty($cleanCell) || strlen($cleanCell) < 3) continue;

                foreach ($fields as $field) {
                    foreach ($field['match'] as $m) {
                        try {
                            $cleanM = preg_replace('/[^a-z]/', '', strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $m)));
                        } catch (\Exception $e) { $cleanM = ''; }

                        if ($cleanCell === $cleanM || (strlen($cleanCell) > 3 && str_contains($cleanCell, $cleanM))) {
                            $headerMatches++;
                            break 2;
                        }
                    }
                }
            }

            // DÉCISION : Si la ligne contient des patterns de données, c'est le début des informations utiles.
            if ($dataMatches >= 2) {
                // Si on a déjà trouvé un en-tête avant, on s'arrête là (données après en-tête).
                // Si on n'en a pas trouvé, c'est un fichier SANS en-tête.
                $dataStartIndex = ($headerIndex === -1) ? $i : ($headerIndex + 1);
                break;
            }

            // Si c'est un en-tête probable (3+ matches) sans patterns de données
            if ($headerMatches >= 3 && $dataMatches == 0) {
                if ($headerMatches > $maxHeaderMatches) {
                    $maxHeaderMatches = $headerMatches;
                    $headerIndex = $i;
                }
            }
        }

        // Si on a trouvé un en-tête, on le définit
        if ($headerIndex !== -1) {
            $headers = $import->raw_data[$headerIndex];
        } else {
            // Sinon, on génère des en-têtes fictifs "Colonne X"
            $maxCols = 0;
            foreach(array_slice($import->raw_data, 0, 10) as $r) $maxCols = max($maxCols, count($r));
            for($i=0; $i<$maxCols; $i++) $headers[] = "Colonne " . chr(65 + ($i % 26)) . ($i > 25 ? floor($i/26) : '');
        }

        // MOTEUR DE CORRESPONDANCE "INFAILLIBLE" : Multicritère
        // 1. Dictionnaire étendu, 2. Regex Pattern, 3. Analyse statistique
        $dataSamples = array_slice($import->raw_data, $dataStartIndex, 20);
        $scoresParChamp = [];

        foreach ($fields as $fieldKey => &$field) {
            $field['suggested_col'] = null;

            foreach ($headers as $colIdx => $header) {
                $score = 0;

                // --- CRITÈRE 1 : CORRESPONDANCE SÉMANTIQUE (NOM DE COLONNE) ---
                if ($header) {
                    $cleanHeader = preg_replace('/[^a-z0-9]/', '', strtolower((string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', (string) $header)));
                    foreach ($field['match'] as $m) {
                        $cleanM = preg_replace('/[^a-z0-9]/', '', strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT', $m)));
                        if ($cleanHeader === $cleanM) { $score += 120; break; }
                        elseif (str_contains($cleanHeader, $cleanM)) { $score += 60; }
                    }
                }

                // --- CRITÈRE 2 : ANALYSE DU CONTENU (DATA-FIRST) ---
                $formatMatches = 0;
                $totalPopulated = 0;
                $sampleValues = [];

                foreach ($dataSamples as $sampleRow) {
                    $cell = trim((string)($sampleRow[$colIdx] ?? ''));
                    if ($cell === '') continue;
                    $totalPopulated++;
                    $sampleValues[] = $cell;

                    // Test Regex Pattern
                    if (isset($field['pattern']) && preg_match($field['pattern'], $cell)) {
                        $formatMatches += 3; // Poids encore plus fort pour le pattern de contenu
                    }
                    // Test Numérique Spécifique
                    if (isset($field['is_numeric']) && is_numeric(str_replace([' ', ',', '€'], ['', '.', ''], $cell))) {
                        $formatMatches++;
                    }
                }

                if ($totalPopulated > 0) {
                    $dataScore = ($formatMatches / ($totalPopulated * 2)) * 100;
                    $score += $dataScore;
                }

                // --- CRITÈRE 3 : RÈGLES MÉTIERS (NATURE DES DONNÉES) ---
                if (count($sampleValues) > 0) {
                    // Si la colonne ressemble à un compte général (ex: 601)
                    if (($fieldKey == 'compte' || $fieldKey == 'numero_de_compte') && collect($sampleValues)->every(fn($v) => is_numeric($v) && strlen($v) >= 3)) $score += 50;

                    // Si la colonne ressemble à un tiers (commence par 401 ou 411)
                    if ($fieldKey == 'compte_general' && collect($sampleValues)->every(fn($v) => str_starts_with($v, '401') || str_starts_with($v, '411'))) $score += 80;

                    // Une colonne de dates (020126, 02/01/2026, 2026-01-02) est la date de l'écriture.
                    $estDate = fn ($v) => (bool) preg_match('/^(\d{6}|\d{8}|\d{1,2}[\/\-.]\d{1,2}[\/\-.]\d{2,4}|\d{4}-\d{2}-\d{2}.*)$/', $v);
                    if ($fieldKey === 'jour' && collect($sampleValues)->every($estDate)) $score += 90;
                    // Un libellé : du texte avec des espaces, pas un code.
                    if (in_array($fieldKey, ['libelle', 'intitule'], true)
                        && collect($sampleValues)->filter(fn ($v) => preg_match('/[a-zA-Z]{2,}/', $v) && mb_strlen($v) > 6)->count() >= count($sampleValues) * 0.8
                        && collect($sampleValues)->filter(fn ($v) => str_contains($v, ' '))->count() >= count($sampleValues) * 0.4) $score += 70;

                    // Si la colonne contient des montants avec décimales
                    if (($fieldKey == 'debit' || $fieldKey == 'credit') && collect($sampleValues)->contains(fn($v) => str_contains($v, ',') || str_contains($v, '.'))) $score += 40;

                    // --- RÈGLES ANTI-CONFUSION TIERS / MONTANTS ---
                    if ($fieldKey === 'tiers') {
                        // Pénalité forte si la colonne est entièrement numérique avec des valeurs > 100
                        // (= montants financiers, pas des codes tiers)
                        $allNumericLarge = collect($sampleValues)->filter(fn($v) => $v !== '')->every(
                            fn($v) => is_numeric(str_replace([' ', ','], ['', '.'], $v)) && (float)str_replace([' ', ','], ['', '.'], $v) > 100
                        );
                        if ($allNumericLarge) {
                            $score -= 200; // Disqualifie cette colonne pour le champ tiers
                        }

                        // Bonus si la colonne contient des codes alphanumériques courts (2-15 car, avec au moins une lettre)
                        // Ex: "CGE", "401ANGHOURA", "CLIDURAND"
                        $hasAlphanumericCodes = collect($sampleValues)->filter(fn($v) => $v !== '')->contains(
                            fn($v) => preg_match('/^[A-Z0-9]{2,15}$/i', $v) && preg_match('/[A-Za-z]/', $v)
                        );
                        if ($hasAlphanumericCodes) {
                            $score += 60;
                        }
                    }

                    // --- RÈGLES ANTI-CONFUSION DÉBIT/CRÉDIT / CODES ---
                    if ($fieldKey === 'debit' || $fieldKey === 'credit') {
                        // Pénalité si la colonne contient principalement des codes non-numériques
                        $hasNonNumeric = collect($sampleValues)->filter(fn($v) => $v !== '')->contains(
                            fn($v) => !is_numeric(str_replace([' ', ',', '.'], ['', '.', ''], $v))
                        );
                        if ($hasNonNumeric) {
                            $score -= 150;
                        }
                    }
                } // end if (count($sampleValues) > 0)

                if ($score > 35) {
                    $scoresParChamp[] = [$score, $fieldKey, $colIdx];
                }
            } // end foreach headers
        } // end foreach fields
        unset($field);

        // Attribution une colonne = un champ : les meilleurs scores d'abord
        // (« Journal » prend la colonne Journal, « Tiers » ne peut plus la
        // reprendre faute de mieux).
        usort($scoresParChamp, fn ($a, $b) => $b[0] <=> $a[0]);
        $colonnesPrises = [];
        foreach ($scoresParChamp as [$score, $fieldKey, $colIdx]) {
            if ($fields[$fieldKey]['suggested_col'] !== null || isset($colonnesPrises[$colIdx])) {
                continue;
            }
            $fields[$fieldKey]['suggested_col'] = $colIdx;
            $colonnesPrises[$colIdx] = true;
        }


        // Enregistrer l'index de l'en-tête SANS écraser le mapping existant
        $currentMapping = $import->mapping ?? [];
        $currentMapping['_header_index'] = $headerIndex;

        // Mapping proposé d'office (écritures, premier passage) : celui du
        // dernier import de l'entreprise, ou le format standard dans l'ordre
        // A, B, C… Chaque liste reste modifiable.
        $mappingPropose = null;
        $dejaMappe = count(array_diff(array_keys($currentMapping), ['_header_index'])) > 0;
        if ($typeKey === 'courant' && !$dejaMappe) {
            $mappingPropose = \App\Services\Import\MappingEcritures::proposer($import, $headerIndex);
            if ($mappingPropose) {
                foreach (array_keys($fields) as $champ) {
                    $c = $mappingPropose['mapping'][$champ] ?? '';
                    $currentMapping[$champ] = is_numeric($c) ? (string) $c : $c;
                }
            }
        }
        $import->update([
            'mapping' => $currentMapping
        ]);

        $typeLabels = [
            'initial' => 'Plan Comptable Master',
            'tiers' => 'Modèle de Tiers',
            'journals' => 'Modèle des Journaux',
            'courant' => 'Écritures Comptables'
        ];
        $importTitle = $typeLabels[$import->type] ?? 'Importation';

        $viewName = 'admin.config.import_mapper';
        if ($import->type == 'initial') $viewName = 'admin.config.import_mapper_plan';
        elseif ($import->type == 'tiers') $viewName = 'admin.config.import_mapper_tiers';
        elseif ($import->type == 'journals') $viewName = 'admin.config.import_mapper_journals';

        $user = Auth::user();

        // --- CALCUL DES DOUBLONS POTENTIELS (POUR AFFICHAGE MAPPAGE) ---
        $potentialDuplicates = 0;
        $targetCompanyId = $import->company_id ?: session('current_company_id', $user->company_id);

        if ($import->type == 'tiers') {
            $tiersField = $fields['numero_de_tiers'] ?? null;
            if ($tiersField && $tiersField['suggested_col'] !== null) {
                $colIdx = $tiersField['suggested_col'];
                $existingTiers = PlanTiers::where('company_id', $targetCompanyId)->pluck('numero_de_tiers')->toArray();
                $existingOriginals = PlanTiers::where('company_id', $targetCompanyId)->whereNotNull('numero_original')->pluck('numero_original')->toArray();
                $allExisting = array_flip(array_unique(array_merge(
                    array_map('strtoupper', $existingTiers),
                    array_map('strtoupper', $existingOriginals)
                )));

                foreach ($import->raw_data as $i => $row) {
                    if ($i <= $headerIndex) continue;
                    $val = strtoupper(trim($row[$colIdx] ?? ''));
                    if (!empty($val) && isset($allExisting[$val])) $potentialDuplicates++;
                }
            }
        } elseif ($import->type == 'journals') {
            // Fix: clé correcte 'code_journal' (et non 'code') dans le dictionnaire
            $codeField = $fields['code_journal'] ?? null;
            if ($codeField && $codeField['suggested_col'] !== null) {
                $colIdx = $codeField['suggested_col'];
                $existingCodes = CodeJournal::where('company_id', $targetCompanyId)->pluck('code_journal')->toArray();
                $existingOriginals = CodeJournal::where('company_id', $targetCompanyId)->whereNotNull('numero_original')->pluck('numero_original')->toArray();

                $allExisting = array_flip(array_unique(array_merge(
                    array_map('strtoupper', $existingCodes),
                    array_map('strtoupper', $existingOriginals)
                )));

                foreach ($import->raw_data as $i => $row) {
                    if ($i <= $headerIndex) continue;
                    $val = strtoupper(trim($row[$colIdx] ?? ''));
                    if (!empty($val) && isset($allExisting[$val])) $potentialDuplicates++;
                }
            }
        }

        $import->refresh();

        return view($viewName, compact('import', 'headers', 'fields', 'importTitle', 'user', 'potentialDuplicates', 'mappingPropose'));
    }

    /**
     * Tunnel d'Importation - Traitement du Mapping & Staging
     */
    public function processMapping(Request $request, $id)
    {
        $import = $this->importDeLEntreprise($id);
        $mapping = $request->input('mapping'); // Array: ['date' => 0, 'compte' => 2, ...]
        $fixedValues = $request->input('fixed_value', []);

        // Nettoyer le mapping des valeurs FIXED pour stocker les vraies colonnes ou les valeurs fixes
        $cleanMapping = [];
        foreach($mapping as $field => $col) {
            if ($col === 'FIXED') {
                $cleanMapping[$field] = 'FIXED:' . ($fixedValues[$field] ?? '');
            } else {
                $cleanMapping[$field] = $col;
            }
        }

        // Préserver le _header_index s'il existe
        $existingMapping = $import->mapping ?? [];
        $headerIndex = $existingMapping['_header_index'] ?? 0;
        $cleanMapping['_header_index'] = $headerIndex;

        // Contrôle du contenu des colonnes choisies : un message clair plutôt
        // que des centaines d'erreurs à l'aperçu. « Continuer quand même » passe outre.
        if ($import->type === 'courant' && !$request->boolean('forcer')) {
            $problemes = \App\Services\Import\MappingEcritures::controler($cleanMapping, $import->raw_data ?? [], (int) $headerIndex);
            if ($problemes) {
                $import->update(['mapping' => $cleanMapping]);

                return redirect()->route('admin.import.mapping', $import->id)->with('erreurs_mapping', $problemes);
            }
        }

        $import->update([
            'mapping' => $cleanMapping,
            'status' => 'staging'
        ]);

        return redirect()->route('admin.import.staging', $import->id);
    }

    /**
     * Tunnel d'Importation - Revue & Correction (Staging)
     */
    public function importStaging($id, $returnData = false)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $import = $this->importDeLEntreprise($id);
        if (!is_array($import->raw_data) || $import->raw_data === [] || !is_array($import->mapping)) {
            if ($returnData) {
                return ['rowsWithStatus' => []];
            }

            return $this->importSansFichier($import)
                ?? redirect()->route('admin.import.mapping', $import->id)->with('error', 'Indiquez d\'abord la correspondance des colonnes.');
        }
        $user = Auth::user();
        $targetCompanyId = $import->company_id ?: session('current_company_id', $user->company_id);

        $targetCompany = Company::find($targetCompanyId);
        $accountDigits = $targetCompany->account_digits ?? 8;
        $tierDigits = $targetCompany->tier_digits ?? 8;
        $journalDigits = $targetCompany->journal_code_digits ?? 4;

        $mapping = $import->mapping;

        $headerIndex = $mapping['_header_index'] ?? 0;

        // Nettoyage des données : Ignorer les lignes avant les titres et les lignes totalement vides basées sur les colonnes mappées
        $rawRows = array_slice($import->raw_data, $headerIndex + 1, null, true);
        $data = array_filter($rawRows, function($row) use ($mapping) {
            $hasData = false;
            foreach ($mapping as $field => $index) {
                if ($field !== '_header_index' && $index !== null && $index !== "" && !empty(trim($row[$index] ?? ''))) {
                    $hasData = true;
                    break;
                }
            }
            return $hasData;
        });

        $ignoredEmptyLines = count($rawRows) - count($data);

        // Plan comptable Sage « Comptes généraux/analytiques » : les lignes qui
        // portent un N° de plan sont des sections analytiques, mises de côté.
        $sectionsDuPlan = [];
        $sectionsDuPlanApercu = null;
        $colonnePlan = $mapping['plan_analytique'] ?? null;
        if ($import->type === 'initial' && $colonnePlan !== null && $colonnePlan !== '' && $colonnePlan !== 'AUTO' && !str_starts_with((string) $colonnePlan, 'FIXED:')) {
            $valeur = function ($ligne, $champ) use ($mapping) {
                $c = $mapping[$champ] ?? null;
                if (array_key_exists($champ, $ligne)) return trim((string) $ligne[$champ]);
                return ($c === null || $c === '' || $c === 'AUTO' || str_starts_with((string) $c, 'FIXED:')) ? '' : trim((string) ($ligne[(int) $c] ?? ''));
            };
            foreach ($data as $cle => $ligne) {
                $plan = $valeur($ligne, 'plan_analytique');
                if ($plan === '') continue;
                $sectionsDuPlan[] = [$plan, $valeur($ligne, 'abrege'), $valeur($ligne, 'intitule'), $valeur($ligne, 'numero_de_compte')];
                unset($data[$cle]);
            }
            if ($sectionsDuPlan) {
                $codesAxes = \App\Models\AxeAnalytique::where('company_id', $targetCompanyId)->get(['code', 'libelle'])
                    ->mapWithKeys(fn ($a) => [\App\Models\SectionAnalytique::cleDeCorrespondance($a->code) => $a->libelle]);
                $parPlan = collect($sectionsDuPlan)->countBy(fn ($l) => $l[0]);
                $sectionsDuPlanApercu = [
                    'total' => count($sectionsDuPlan),
                    'plans' => $parPlan->map(fn ($n, $plan) => [
                        'plan' => $plan, 'nombre' => $n,
                        'axe' => $codesAxes[\App\Models\SectionAnalytique::cleDeCorrespondance($plan)] ?? null,
                    ])->values()->all(),
                ];
            }
        }

        // Écritures : les lignes analytiques d'un export Sage rejoignent leur ligne générale.
        $lignesAnalytiquesRattachees = 0;
        $lignesAnalytiquesSansSection = [];
        if ($import->type === 'courant') {
            $data = \App\Services\Analytique\LignesAnalytiquesSage::regrouper($data, $mapping);
            $lignesAnalytiquesRattachees = \App\Services\Analytique\LignesAnalytiquesSage::compter($data);
            $lignesAnalytiquesSansSection = \App\Services\Analytique\LignesAnalytiquesSage::sansSection($data);
        }

        $allAccounts = PlanComptable::where('company_id', $targetCompanyId)
            ->select('id', 'numero_de_compte', 'intitule', 'numero_original')
            ->get();

        $existingAccounts = $allAccounts->pluck('numero_de_compte')
            ->map(fn($v) => strtoupper(trim($v)))
            ->toArray();

        $allJournals = CodeJournal::where('company_id', $targetCompanyId)
            ->select('id', 'code_journal', 'intitule', 'numero_original')
            ->get();

        $existingJournalsArr = $allJournals->pluck('code_journal')
            ->map(fn($v) => strtoupper(trim($v)))
            ->toArray();

        $allTiers = PlanTiers::where('company_id', $targetCompanyId)
            ->select('id', 'numero_de_tiers', 'intitule', 'numero_original')
            ->get();

        $existingTiers = $allTiers->pluck('numero_de_tiers')
            ->map(fn($v) => strtoupper(trim($v)))
            ->toArray();

        // --- HIGH-PERFORMANCE HASH LOOKUPS FOR O(1) COMPLEXITY ---
        $accountsByOrigOrNum = [];
        $accountsByNum = [];
        foreach ($allAccounts as $acc) {
            $num = strtoupper(trim($acc->numero_de_compte));
            $orig = strtoupper(trim($acc->numero_original ?? ''));
            if ($num !== '') {
                $accountsByOrigOrNum[$num] = $acc;
                $accountsByNum[$num] = $acc;
            }
            if ($orig !== '') {
                $accountsByOrigOrNum[$orig] = $acc;
            }
        }
        $allAccountsSorted = $allAccounts->sortBy('numero_de_compte')->values();
        // Comptes collectifs des tiers : même recherche qu'à l'enregistrement.
        $collectifsTiers = $import->type === 'tiers'
            ? new \App\Services\Import\CompteCollectifTiers($allAccounts, $accountDigits)
            : null;

        $journalsByOrigOrCode = [];
        $journalsByCode = [];
        foreach ($allJournals as $j) {
            $code = strtoupper(trim($j->code_journal));
            $orig = strtoupper(trim($j->numero_original ?? ''));
            if ($code !== '') {
                $journalsByOrigOrCode[$code] = $j;
                $journalsByCode[$code] = $j;
            }
            if ($orig !== '') {
                $journalsByOrigOrCode[$orig] = $j;
            }
        }

        $tiersByOrigOrNum = [];
        $tiersByNum = [];
        foreach ($allTiers as $t) {
            $num = strtoupper(trim($t->numero_de_tiers));
            $orig = strtoupper(trim($t->numero_original ?? ''));
            if ($num !== '') {
                $tiersByOrigOrNum[$num] = $t;
                $tiersByNum[$num] = $t;
            }
            if ($orig !== '') {
                $tiersByOrigOrNum[$orig] = $t;
            }
        }

        // --- SECTIONS ANALYTIQUES (pour la ventilation portée directement sur la ligne générale) ---
        $correspondanceSections = new \App\Services\Analytique\CorrespondanceSections($targetCompanyId);

        // --- DICTIONNAIRES DE CORRESPONDANCE (AUTO-LOOKUP) ---
        $accountMapping = [];
        PlanComptable::where('company_id', $targetCompanyId)
            ->whereNotNull('numero_original')
            ->where('numero_original', '!=', '')
            ->select('numero_de_compte', 'numero_original')
            ->chunk(100, function($accounts) use (&$accountMapping) {
                foreach($accounts as $acc) {
                    $accountMapping[strtoupper(trim($acc->numero_original))] = trim($acc->numero_de_compte);
                }
            });

        $journalMapping = [];
        CodeJournal::where('company_id', $targetCompanyId)
            ->whereNotNull('numero_original')
            ->where('numero_original', '!=', '')
            ->select('code_journal', 'numero_original')
            ->chunk(100, function($journals) use (&$journalMapping) {
                foreach($journals as $jnl) {
                    $journalMapping[strtoupper(trim($jnl->numero_original))] = trim($jnl->code_journal);
                }
            });

        $tierMapping = [];
        PlanTiers::where('company_id', $targetCompanyId)
            ->whereNotNull('numero_original')
            ->where('numero_original', '!=', '')
            ->select('numero_de_tiers', 'numero_original')
            ->chunk(100, function($tiers) use (&$tierMapping) {
                foreach($tiers as $t) {
                    $tierMapping[strtoupper(trim($t->numero_original))] = trim($t->numero_de_tiers);
                }
            });

        // Pour la génération des tiers et journaux, on garde une trace des max par préfixe pour éviter les collisions en mémoire
        $localMaxTiers = [];
        $localMaxJournals = [];
        $localMaxAccounts = [];

        // Mappage de lot pour assurer la cohérence (Ex: CAI -> CAIS001 pour toutes les lignes identiques)
        $batchJournalMap = [];
        $batchTierMap = [];
        $batchTakenJournalCodes = [];
        $batchTakenTiers = [];

        $maxMappingIndex = 0;
        foreach ($mapping as $mIdx) {
            if (is_numeric($mIdx)) {
                $maxMappingIndex = max($maxMappingIndex, (int)$mIdx);
            }
        }

        $exercice = ExerciceComptable::find($import->exercice_id);

        $computeStats = function($rowsWithStatus, $type, $errorCount) use ($accountDigits) {
            $viewStats = [
                'general' => [
                    'totalDebit' => 0.0,
                    'totalCredit' => 0.0,
                    'balance' => 0.0,
                ],
                'plan' => [
                    'existingAccountsErrors' => 0,
                    'lengthErrors' => 0,
                    'missingErrors' => 0,
                    'otherErrors' => 0,
                    'uniqueOtherErrors' => [],
                ],
                'journals' => [
                    'existingAccountsErrors' => 0,
                    'existingJournalsErrors' => 0,
                    'lengthErrors' => 0,
                    'formatErrors' => 0,
                    'missingTresoErrors' => 0,
                    'missingErrors' => 0,
                    'otherErrors' => 0,
                    'missingTresoNumbers' => [],
                    'uniqueOtherErrors' => [],
                ],
                'tiers' => [
                    'missingAccountErrors' => 0,
                    'missingPrefixErrors' => 0,
                    'missingIdErrors' => 0,
                    'otherErrors' => 0,
                    'missingAccountNumbers' => [],
                    'uniqueOtherErrors' => [],
                ]
            ];

            if ($type === 'courant') {
                $totalDebit = 0.0;
                $totalCredit = 0.0;
                foreach ($rowsWithStatus as $r) {
                    if (($r['status'] ?? null) !== 'ignored') {
                        $totalDebit += (float)($r['debit'] ?? 0.0);
                        $totalCredit += (float)($r['credit'] ?? 0.0);
                    }
                }
                $viewStats['general']['totalDebit'] = $totalDebit;
                $viewStats['general']['totalCredit'] = $totalCredit;
                $viewStats['general']['balance'] = abs($totalDebit - $totalCredit);
            }

            if ($type === 'initial' && $errorCount > 0) {
                $otherErrsList = [];
                foreach ($rowsWithStatus as $r) {
                    if (($r['status'] ?? null) === 'error' && !empty($r['errors'])) {
                        $errStr = implode(' ', $r['errors']);
                        $isExisting = str_contains($errStr, 'déjà présent');
                        $isLength = str_contains($errStr, 'Longueur incorrecte');
                        $isMissing = str_contains($errStr, 'manquant');

                        if ($isExisting) $viewStats['plan']['existingAccountsErrors']++;
                        if ($isLength) $viewStats['plan']['lengthErrors']++;
                        if ($isMissing) $viewStats['plan']['missingErrors']++;

                        if (!$isExisting && !$isLength && !$isMissing) {
                            $viewStats['plan']['otherErrors']++;
                            foreach ($r['errors'] as $e) {
                                $otherErrsList[] = $e;
                            }
                        }
                    }
                }
                $viewStats['plan']['uniqueOtherErrors'] = array_slice(array_unique($otherErrsList), 0, 3);
            }

            if ($type === 'journals' && $errorCount > 0) {
                $otherErrsList = [];
                $missingTresoNumbers = [];
                foreach ($rowsWithStatus as $r) {
                    if (($r['status'] ?? null) === 'error' && !empty($r['errors'])) {
                        $errStr = implode(' ', $r['errors']);
                        $isAccEx = str_contains($errStr, 'déjà présent') || str_contains($errStr, 'existe déjà');
                        $isJrnEx = str_contains($errStr, 'déjà existant') || str_contains($errStr, 'existe déjà') || str_contains($errStr, 'Doublon');
                        $isLen = str_contains($errStr, 'ne respecte pas la configuration') || str_contains($errStr, 'invalide') || str_contains($errStr, 'Max') || str_contains($errStr, 'Erreur de formatage');
                        $isFmt = str_contains($errStr, 'Longueur incorrecte') || str_contains($errStr, 'inconnu');
                        $isMissTreso = str_contains($errStr, 'Compte Inconnu : Le compte');
                        $isMiss = str_contains($errStr, 'manquant') || str_contains($errStr, 'Configuration');

                        if ($isAccEx) $viewStats['journals']['existingAccountsErrors']++;
                        if ($isJrnEx) $viewStats['journals']['existingJournalsErrors']++;
                        if ($isLen) $viewStats['journals']['lengthErrors']++;
                        if ($isFmt) $viewStats['journals']['formatErrors']++;
                        if ($isMissTreso) $viewStats['journals']['missingTresoErrors']++;
                        if ($isMiss) $viewStats['journals']['missingErrors']++;

                        if (!$isAccEx && !$isJrnEx && !$isLen && !$isFmt && !$isMissTreso && !$isMiss) {
                            $viewStats['journals']['otherErrors']++;
                            foreach ($r['errors'] as $e) {
                                $otherErrsList[] = $e;
                            }
                        }

                        foreach ($r['errors'] as $e) {
                            if (str_contains($e, "n'existe pas. Veuillez le créer au préalable.")) {
                                preg_match('/compte ([0-9]+) n\'existe pas/', $e, $matches);
                                if (!empty($matches[1])) {
                                    $missingTresoNumbers[] = $matches[1];
                                }
                            }
                        }
                    }
                }
                $viewStats['journals']['missingTresoNumbers'] = array_values(array_unique($missingTresoNumbers));
                $viewStats['journals']['uniqueOtherErrors'] = array_slice(array_unique($otherErrsList), 0, 3);
            }

            if ($type === 'tiers' && $errorCount > 0) {
                $otherErrsList = [];
                $missingAccountNumbers = [];
                foreach ($rowsWithStatus as $r) {
                    if (($r['status'] ?? null) === 'error' && !empty($r['errors'])) {
                        $errStr = implode(' ', $r['errors']);
                        $isMissAcc = str_contains($errStr, 'Générale absente');
                        $isMissPref = str_contains($errStr, 'compte collectif');
                        $isMissId = str_contains($errStr, 'Numéro de tiers manquant');

                        if ($isMissAcc) $viewStats['tiers']['missingAccountErrors']++;
                        if ($isMissPref) $viewStats['tiers']['missingPrefixErrors']++;
                        if ($isMissId) $viewStats['tiers']['missingIdErrors']++;

                        if (!$isMissAcc && !$isMissPref && !$isMissId) {
                            $viewStats['tiers']['otherErrors']++;
                            foreach ($r['errors'] as $e) {
                                $otherErrsList[] = $e;
                            }
                        }

                        foreach ($r['errors'] as $e) {
                            if (str_contains($e, "n'existe pas. Veuillez le créer au préalable.")) {
                                preg_match('/compte collectif ([0-9]+) n\'existe pas/', $e, $matches);
                                if (!empty($matches[1])) {
                                    $missingAccountNumbers[] = $matches[1];
                                }
                            }
                        }
                    }
                }
                $viewStats['tiers']['missingAccountNumbers'] = array_values(array_unique($missingAccountNumbers));
                $viewStats['tiers']['uniqueOtherErrors'] = array_slice(array_unique($otherErrsList), 0, 3);
            }

            return $viewStats;
        };

        $cacheKey = 'import_staging_v6_' . $import->id . '_' . $import->updated_at->timestamp;
        $cachedData = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if ($cachedData) {
            $rowsWithStatus = $cachedData['rowsWithStatus'];
            $errorCount = $cachedData['errorCount'];
            $validCount = $cachedData['validCount'];
            $duplicateCount = $cachedData['duplicateCount'];
            $missingAccounts = $cachedData['missingAccounts'];
            $missingJournals = $cachedData['missingJournals'];
            $missingTiers = $cachedData['missingTiers'];
            $viewStats = $cachedData['viewStats'] ?? $computeStats($rowsWithStatus, $import->type, $errorCount);
            $piecesReunies = $cachedData['piecesReunies'] ?? [];
        } else {
            $existingEcrituresDbHashes = [];
            if ($import->type === 'courant') {
                \App\Models\EcritureComptable::where('company_id', $targetCompanyId)
                    ->where('exercices_comptables_id', $import->exercice_id ?? session('current_exercice_id'))
                    ->select('date', 'code_journal_id', 'plan_comptable_id', 'plan_tiers_id', 'debit', 'credit', 'reference_piece', 'description_operation')
                    ->chunk(5000, function ($ecritures) use (&$existingEcrituresDbHashes) {
                        foreach ($ecritures as $e) {
                            $hash = md5($e->date . '|' . $e->code_journal_id . '|' . $e->plan_comptable_id . '|' . $e->plan_tiers_id . '|' . (float)$e->debit . '|' . (float)$e->credit . '|' . strtoupper($e->reference_piece) . '|' . strtoupper($e->description_operation));
                            $existingEcrituresDbHashes[$hash] = true;
                        }
                    });
            }

            $rowsWithStatus = [];
            $batchAccounts = []; // [ 'numero_standard' => 'numero_original' ]
            $errorCount = 0;
            $validCount = 0;
            $duplicateCount = 0;

            $missingAccounts = [];
            $missingJournals = [];
            $missingTiers = [];

            // --- DÉTERMINATION GLOBALE DYNAMIQUE DE LA STRATÉGIE DE GROUPAGE ---
            $groupingKeyStrategy = 'n_saisie'; // default
            
            if ($import->type === 'courant') {
                $parseAmountTemp = function($val) {
                    if (empty($val)) return 0.0;
                    $val = trim((string)$val);
                    $val = str_replace([' ', ' ', "\xC2\xA0"], '', $val);
                    $isNegative = str_starts_with($val, '-');
                    $val = ltrim($val, '-');
                    if (strpos($val, ',') !== false && strpos($val, '.') !== false) {
                        $val = (strrpos($val, ',') > strrpos($val, '.')) ? str_replace(['.', ','], ['', '.'], $val) : str_replace(',', '', $val);
                    } else {
                        $val = str_replace(',', '.', $val);
                    }
                    $val = preg_replace('/[^0-9.]/', '', $val);
                    return $isNegative ? -(float)$val : (float)$val;
                };

                $nSaisieCol = $mapping['n_saisie'] ?? null;
                $referenceCol = $mapping['reference'] ?? null;
                $jourCol = $mapping['jour'] ?? null;
                $journalCol = $mapping['journal'] ?? null;
                $debitCol = $mapping['debit'] ?? null;
                $creditCol = $mapping['credit'] ?? null;
                
                $hasNSaisie = ($nSaisieCol !== null && $nSaisieCol !== '' && $nSaisieCol !== 'AUTO');
                $hasReference = ($referenceCol !== null && $referenceCol !== '' && $referenceCol !== 'AUTO');
                
                if ($hasNSaisie && $hasReference) {
                    $groupsNSaisie = [];
                    $groupsReference = [];
                    
                    $lastJourTemp = null;
                    $lastJournalTemp = null;
                    $lastNSaisieTemp = null;
                    $lastReferenceTemp = null;
                    
                    foreach ($data as $rowRawTemp) {
                        $nsVal = trim((string)($rowRawTemp[$nSaisieCol] ?? ''));
                        $refVal = trim((string)($rowRawTemp[$referenceCol] ?? ''));
                        $jour = trim((string)($rowRawTemp[$jourCol] ?? ''));
                        $journal = trim((string)($rowRawTemp[$journalCol] ?? ''));

                        if (empty($jour) && $lastJourTemp !== null) $jour = $lastJourTemp;
                        if (empty($journal) && $lastJournalTemp !== null) $journal = $lastJournalTemp;
                        if (empty($nsVal) && $lastNSaisieTemp !== null) $nsVal = $lastNSaisieTemp;
                        if (empty($refVal) && $lastReferenceTemp !== null) $refVal = $lastReferenceTemp;

                        if (!empty($jour)) $lastJourTemp = $jour;
                        if (!empty($journal)) $lastJournalTemp = $journal;
                        if (!empty($nsVal)) $lastNSaisieTemp = $nsVal;
                        if (!empty($refVal)) $lastReferenceTemp = $refVal;
                        
                        $debit = 0.0;
                        if ($debitCol !== null && $debitCol !== '') {
                            $debit = $parseAmountTemp($rowRawTemp[$debitCol] ?? 0);
                        }
                        $credit = 0.0;
                        if ($creditCol !== null && $creditCol !== '') {
                            $credit = $parseAmountTemp($rowRawTemp[$creditCol] ?? 0);
                        }
                        
                        if ($nsVal !== '') {
                            $keyNS = $jour . '|' . $journal . '|' . strtoupper($nsVal);
                            if (!isset($groupsNSaisie[$keyNS])) {
                                $groupsNSaisie[$keyNS] = ['d' => 0.0, 'c' => 0.0];
                            }
                            $groupsNSaisie[$keyNS]['d'] += $debit;
                            $groupsNSaisie[$keyNS]['c'] += $credit;
                        }
                        
                        if ($refVal !== '') {
                            $keyRef = $jour . '|' . $journal . '|' . strtoupper($refVal);
                            if (!isset($groupsReference[$keyRef])) {
                                $groupsReference[$keyRef] = ['d' => 0.0, 'c' => 0.0];
                            }
                            $groupsReference[$keyRef]['d'] += $debit;
                            $groupsReference[$keyRef]['c'] += $credit;
                        }
                    }
                    
                    $groupingKeyStrategy = \App\Services\Import\EntryGroupingStrategy::choose(
                        $groupsNSaisie,
                        $groupsReference,
                        $hasNSaisie,
                        $hasReference
                    );
                } elseif ($hasReference) {
                    $groupingKeyStrategy = 'reference';
                } else {
                    $groupingKeyStrategy = 'n_saisie';
                }
                
                Log::info("DYNAMIC GROUPING PRE-DECISION: $groupingKeyStrategy selected for import $id");
            }

        $batchOriginalCounts = [];
        if ($import->type === 'initial') {
            foreach ($data as $rowRawTemp) {
                $rowTemp = array_pad($rowRawTemp, $maxMappingIndex + 1, null);
                $valTemp = null;
                if (array_key_exists('numero_de_compte', $rowRawTemp)) {
                    $valTemp = $rowRawTemp['numero_de_compte'];
                } elseif (is_string($mapping['numero_de_compte'] ?? null) && str_starts_with($mapping['numero_de_compte'], 'FIXED:')) {
                    $valTemp = substr($mapping['numero_de_compte'], 6);
                } else {
                    $idxTemp = isset($mapping['numero_de_compte']) ? (int)$mapping['numero_de_compte'] : null;
                    $valTemp = ($idxTemp !== null) ? ($rowTemp[$idxTemp] ?? null) : null;
                }
                $rowCompteTemp = is_string($valTemp) ? trim($valTemp) : $valTemp;

                if (empty($rowCompteTemp) || (isset($mapping['numero_de_compte']) && $mapping['numero_de_compte'] === 'AUTO')) {
                    foreach ($rowRawTemp as $tempVal) {
                        $tempVal = trim($tempVal ?? '');
                        if (preg_match('/^\d{3,12}$/', $tempVal)) {
                            $rowCompteTemp = $tempVal;
                            break;
                        }
                    }
                }
                if (!empty($rowCompteTemp)) {
                    $origNormTemp = strtoupper(trim($rowCompteTemp));
                    $batchOriginalCounts[$origNormTemp] = ($batchOriginalCounts[$origNormTemp] ?? 0) + 1;
                }
            }
        } elseif ($import->type === 'journals') {
            foreach ($data as $rowRawTemp) {
                $rowTemp = array_pad($rowRawTemp, $maxMappingIndex + 1, null);
                $typeOverrideIndex = $maxMappingIndex + 1;
                $codeJournalOverrideIndex = $maxMappingIndex + 6;
                $manualCodeOrig = $rowRawTemp[$codeJournalOverrideIndex] ?? null;

                $rowCodeTemp = null;
                if (!empty($manualCodeOrig)) {
                    $rowCodeTemp = trim($manualCodeOrig);
                } else {
                    $valTemp = null;
                    if (array_key_exists('code_journal', $rowRawTemp)) {
                        $valTemp = $rowRawTemp['code_journal'];
                    } elseif (is_string($mapping['code_journal'] ?? null) && str_starts_with($mapping['code_journal'], 'FIXED:')) {
                        $valTemp = substr($mapping['code_journal'], 6);
                    } else {
                        $idxTemp = isset($mapping['code_journal']) ? (int)$mapping['code_journal'] : null;
                        $valTemp = ($idxTemp !== null) ? ($rowTemp[$idxTemp] ?? null) : null;
                    }
                    $rowCodeTemp = is_string($valTemp) ? trim($valTemp) : $valTemp;

                    if (empty($rowCodeTemp) || (isset($mapping['code_journal']) && $mapping['code_journal'] === 'AUTO')) {
                        foreach ($rowRawTemp as $tempVal) {
                            $tempVal = trim($tempVal ?? '');
                            if (preg_match('/^[A-Z0-9]{2,5}$/i', $tempVal)) {
                                $rowCodeTemp = $tempVal;
                                break;
                            }
                        }
                    }
                }

                if (!empty($rowCodeTemp)) {
                    $origNormTemp = strtoupper(trim($rowCodeTemp));
                    $batchOriginalCounts[$origNormTemp] = ($batchOriginalCounts[$origNormTemp] ?? 0) + 1;
                }
            }
        } elseif ($import->type === 'tiers') {
            foreach ($data as $rowRawTemp) {
                $rowTemp = array_pad($rowRawTemp, $maxMappingIndex + 1, null);
                $valTemp = null;
                if (array_key_exists('numero_de_tiers', $rowRawTemp)) {
                    $valTemp = $rowRawTemp['numero_de_tiers'];
                } elseif (is_string($mapping['numero_de_tiers'] ?? null) && str_starts_with($mapping['numero_de_tiers'], 'FIXED:')) {
                    $valTemp = substr($mapping['numero_de_tiers'], 6);
                } else {
                    $idxTemp = isset($mapping['numero_de_tiers']) ? (int)$mapping['numero_de_tiers'] : null;
                    $valTemp = ($idxTemp !== null) ? ($rowTemp[$idxTemp] ?? null) : null;
                }
                $importedNumTemp = is_string($valTemp) ? trim($valTemp) : $valTemp;

                if (empty($importedNumTemp) || (isset($mapping['numero_de_tiers']) && $mapping['numero_de_tiers'] === 'AUTO')) {
                    foreach ($rowRawTemp as $tempVal) {
                        $tempVal = trim($tempVal ?? '');
                        if (preg_match('/^[4]\d{2,19}$/', $tempVal)) {
                            $importedNumTemp = $tempVal;
                            break;
                        }
                    }
                }
                if (!empty($importedNumTemp)) {
                    $origNormTemp = strtoupper(trim($importedNumTemp));
                    $batchOriginalCounts[$origNormTemp] = ($batchOriginalCounts[$origNormTemp] ?? 0) + 1;
                }
            }
        }

        $lastJour = null;
        $lastJournal = null;
        $lastNSaisie = null;
        $lastReference = null;

        foreach($data as $index => $rowRaw) {
            // PADDING : Forcer la ligne à avoir au moins assez de colonnes pour couvrir le mapping
            $row = array_pad($rowRaw, $maxMappingIndex + 1, null);

            $parsedDate = null;

            // INITIALISATION AVEC TOUTES LES CLÉS POSSIBLES (Évite le null / Sans nom)
            $processedRow = [
                'intitule' => null,
                'libelle' => null,
                'numero_de_compte' => null,
                'compte' => null,
                'numero_de_tiers' => null,
                'compte_general' => null,
                'type_de_tiers' => null,
                'code_journal' => null,
                'journal' => null,
                'type' => null,
                'jour' => null,
                'reference' => null,
                'debit' => 0,
                'credit' => 0,
                'tiers' => null,
                'n_saisie' => null,
                'axe_analytique' => null,
                'section_analytique' => null,
                'axe_analytique_2' => null,
                'section_analytique_2' => null,
                'axe_analytique_3' => null,
                'section_analytique_3' => null,
            ];

            foreach($mapping as $fKey => $cId) {
                if ($fKey === '_header_index' || $cId === null || $cId === "" || $cId === "AUTO") continue;

                $val = null;
                if (array_key_exists($fKey, $rowRaw)) {
                    // Priorité 1: Si une valeur a été surchargée manuellement via Edit Staging
                    $val = $rowRaw[$fKey];
                } elseif (is_string($cId) && str_starts_with($cId, 'FIXED:')) {
                    $val = substr($cId, 6);
                } else {
                    $idx = (int)$cId;
                    $val = $row[$idx] ?? null;
                }

                if ($val !== null) {
                    $processedRow[$fKey] = is_string($val) ? trim($val) : $val;
                }
            }

            // SYNCHRONISATION DES NOMS : 'intitule' est le standard pour Plan & Tiers, 'libelle' pour Écritures
            if (empty($processedRow['intitule']) && !empty($processedRow['libelle'])) {
                $processedRow['intitule'] = $processedRow['libelle'];
            } elseif (empty($processedRow['libelle']) && !empty($processedRow['intitule'])) {
                $processedRow['libelle'] = $processedRow['intitule'];
            }

            $processedRow['_ventilations'] = $rowRaw[\App\Services\Analytique\LignesAnalytiquesSage::CLE] ?? [];

            // On bascule sur le tableau nommé
            $row = $processedRow;

            // Carry-over logic for entries (courant) import
            if ($import->type === 'courant') {
                if (empty($row['jour']) && $lastJour !== null) {
                    $row['jour'] = $lastJour;
                }
                if (empty($row['journal']) && $lastJournal !== null) {
                    $row['journal'] = $lastJournal;
                }
                if (empty($row['n_saisie']) && $lastNSaisie !== null) {
                    $row['n_saisie'] = $lastNSaisie;
                }
                if (empty($row['reference']) && $lastReference !== null) {
                    $row['reference'] = $lastReference;
                }

                if (!empty($row['jour'])) $lastJour = $row['jour'];
                if (!empty($row['journal'])) $lastJournal = $row['journal'];
                if (!empty($row['n_saisie'])) $lastNSaisie = $row['n_saisie'];
                if (!empty($row['reference'])) $lastReference = $row['reference'];
            }

            $errors = [];

            if ($import->type == 'initial') {
                // Validation pour Plan Comptable
                $rowCompte = trim($row['numero_de_compte'] ?? '');
                // Stockage du numéro original RÉEL (avant toute standardisation ou séquence)
                $originalRawValue = $rowCompte;
                $row['numero_original'] = $originalRawValue;

                if (empty($rowCompte) || (isset($mapping['numero_de_compte']) && $mapping['numero_de_compte'] === 'AUTO')) {
                    // Si AUTO ou vide, on essaie de trouver la première colonne qui ressemble à un compte (3 à 12 chiffres)
                    foreach ($rowRaw as $val) {
                        $val = trim($val ?? '');
                        if (preg_match('/^\d{3,12}$/', $val)) {
                            $rowCompte = $val;
                            $row['numero_de_compte'] = $val;
                            $row['numero_original'] = $val; // Capturer ici aussi pour le mode AUTO
                            break;
                        }
                    }
                }

                if (empty($rowCompte)) {
                    $errors[] = "Numéro de compte manquant";
                } else {
                    $newCompte = $this->standardizeAccountNumber($rowCompte, $accountDigits);
                    if ($newCompte !== $rowCompte) {
                        $row['numero_de_compte'] = $newCompte;
                        $row['suggested_account'] = $newCompte;
                        $rowCompte = $newCompte;
                    }

                    if (strlen($rowCompte) != $accountDigits) {
                        $errors[] = "Longueur incorrecte : attendu $accountDigits chiffres (reçu " . strlen($rowCompte) . ")";
                    }
                }

                // GESTION DES DOUBLONS ET COLLISIONS
                if (!empty($rowCompte)) {
                    $upperOrigRaw = strtoupper(trim($row['numero_original'] ?? ''));
                    $upperRowCompte = strtoupper(trim($rowCompte));

                    // ── Règle 2 : Doublon interne au fichier (Bloquant) ──
                    if (!empty($upperOrigRaw) && ($batchOriginalCounts[$upperOrigRaw] ?? 0) > 1) {
                        $errors[] = "Doublon interne dans le fichier : le numéro original apparaît à plusieurs reprises. Veuillez supprimer une ligne ou modifier les numéros originaux.";
                    }

                    if (empty($errors)) {
                        // ── Règle 1 : Doublon par rapport à la base de données (Ignoré) ──
                        $existingDuplicate = $accountsByOrigOrNum[$upperOrigRaw] ?? null;

                        if ($existingDuplicate !== null) {
                            $row['is_duplicate']   = true;
                            $row['existing_label'] = $existingDuplicate->intitule;
                            $row['info']           = 'Existe déjà (compte déjà présent en base de données). Cette ligne sera ignorée.';
                            $row['numero_de_compte'] = $existingDuplicate->numero_de_compte;
                            unset($row['suggested_account']);
                            unset($row['info_renum']);
                            $duplicateCount++;
                        } else {
                            // ── Règle 3 : Collision de numéros standardisés (Renumérotation) ──
                            $existingByNum = $accountsByNum[$upperRowCompte] ?? null;

                            $isNumberTakenInBatch = isset($batchAccounts[$upperRowCompte]);

                            if ($existingByNum !== null || $isNumberTakenInBatch) {
                                $seq       = 1;
                                $candidate = $upperRowCompte;
                                $baseLen   = strlen($upperRowCompte);

                                while (
                                    isset($accountsByNum[$candidate]) ||
                                    isset($batchAccounts[$candidate])
                                ) {
                                    $seqStr    = (string)$seq;
                                    $candidate = substr($upperRowCompte, 0, $baseLen - strlen($seqStr)) . $seqStr;
                                    $seq++;
                                    if ($seq > 999) break;
                                }

                                $row['numero_de_compte'] = $candidate;
                                $row['suggested_account'] = $candidate;
                                $row['info'] = "Collision : numéro séquentiel attribué ({$candidate}) car {$upperRowCompte} existe déjà.";
                                $row['is_duplicate'] = false;
                                $rowCompte = $candidate;
                                $batchAccounts[$candidate] = $originalRawValue;
                            } else {
                                $row['is_duplicate'] = false;
                                $batchAccounts[$upperRowCompte] = $originalRawValue;
                            }
                        }
                    }
                }

                if (empty(trim($row['intitule'] ?? ''))) {
                    $errors[] = "L'intitulé du compte est obligatoire.";
                }
            } elseif ($import->type == 'journals') {
                // Validation pour Journaux
                $rowCode = trim($row['code_journal'] ?? '');

                // --- LOGIQUE TYPE : DETECTION + OVERRIDE ---
                if (empty($rowCode) || (isset($mapping['code_journal']) && $mapping['code_journal'] === 'AUTO')) {
                    // Fallback pour numero_original : on cherche la première colonne qui ressemble à un code journal (2-5 caractères, majuscules/chiffres)
                    foreach ($rowRaw as $val) {
                        $val = trim($val ?? '');
                        if (preg_match('/^[A-Z0-9]{2,5}$/i', $val)) {
                            $rowCode = $val;
                            break;
                        }
                    }
                }

                // On détermine les index virtuels pour stocker les surcharges manuelles
                // Ces colonnes n'existent pas dans le fichier source mais sont injectées via le modal d'édition
                $typeOverrideIndex = $maxMappingIndex + 1;
                $posteTresoOverrideIndex = $maxMappingIndex + 2;
                $compteTresoOverrideIndex = $maxMappingIndex + 3;
                $analytiqueOverrideIndex = $maxMappingIndex + 4;
                $rapprochementOverrideIndex = $maxMappingIndex + 5;
                $codeJournalOverrideIndex = $maxMappingIndex + 6; // Pour modifier le code d'origine

                // Application des surcharges si présentes
                $manualType = $rowRaw[$typeOverrideIndex] ?? null;
                $manualPoste = $rowRaw[$posteTresoOverrideIndex] ?? null;
                $manualCompte = $rowRaw[$compteTresoOverrideIndex] ?? null;
                $manualAnalytique = $rowRaw[$analytiqueOverrideIndex] ?? null;
                $manualRapprochement = $rowRaw[$rapprochementOverrideIndex] ?? null;
                $manualCodeOrig = $rowRaw[$codeJournalOverrideIndex] ?? null;

                if (!empty($manualCodeOrig)) {
                    $rowCode = trim($manualCodeOrig);
                }

                $detectedType = null;

                // --- STANDARTISATION DU CODE JOURNAL ---
                // On garde la valeur originale non modifiée pour affichage de la source "Original: WVE1"
                $rawOriginalCode = $rowCode;

                // On standardise le code SEULEMENT s'il n'est pas issu d'une saisie manuelle
                // ou si on veut forcer la cohérence à 4-5 chars par défaut.
                // MAIS l'utilisateur a dit : "seul les codes générer doivent respecter la configuration"
                if (!empty($rowCode)) {
                    if (empty($manualCodeOrig)) {
                        $rowCode = $this->standardizeJournalCode($rowCode, $journalDigits);
                    } else {
                        $rowCode = strtoupper(trim($rowCode));
                        if (strlen($rowCode) > 10) $rowCode = substr($rowCode, 0, 10);
                    }
                    $row['code_journal'] = $rowCode;
                }

                // Si une valeur manuelle existe (suite à une édition utilisateur), elle gagne TOUJOURS
                if (!empty($manualType)) {
                    $row['type'] = $manualType;
                } else {
                    // Sinon, on lance la détection automatique

                    // PRIORITÉ 1 : Présence d'un compte de trésorerie (Classe 5)
                    // Si la colonne 'compte_de_tresorerie' est mappée ou contient une valeur
                    $rowCompteTreso = trim($row['compte_de_tresorerie'] ?? '');
                    if (!empty($rowCompteTreso)) {
                        $rowCompteTreso = $this->standardizeAccountNumber($rowCompteTreso, $accountDigits);
                        $row['compte_de_tresorerie'] = $rowCompteTreso;

                        if (str_starts_with($rowCompteTreso, '5')) {
                            $detectedType = 'Trésorerie';
                            // Détection automatique du poste de trésorerie
                            $searchStrPoste = strtoupper(($manualCodeOrig ?? '') . ' ' . ($row['intitule'] ?? ''));
                            if (Str::contains($searchStrPoste, ['CAI', 'CASH', 'CAISSE'])) {
                                $row['poste_tresorerie'] = 'Caisse';
                            } elseif (Str::contains($searchStrPoste, ['BQ', 'BNQ', 'BANK', 'SG', 'ECO', 'BOA', 'UBA', 'TRES', 'TRZ', 'BANKING', 'BANQUE'])) {
                                $row['poste_tresorerie'] = 'Banque';
                            } else {
                                // Par défaut pour les mobiles money ou autres si pas de marqueur banque/caisse
                                $row['poste_tresorerie'] = 'Autre';
                            }
                        }
                    }



                    // PRIORITÉ 2 : Analyse sémantique si pas de compte ou type non encore détecté
                    if (!$detectedType) {
                        $searchStr = strtoupper($rowCode . ' ' . ($row['intitule'] ?? ''));
                        
                        // Séparation en mots pour éviter les faux positifs (ex: "AUTRES" contient "TRES")
                        $words = preg_split('/[\s\-_]+/', $searchStr);
                        
                        if (Str::contains($searchStr, ['RAN', 'REPORT', 'NOUVEAU'])) {
                            $detectedType = 'REPORT A NOUVEAU';
                        } elseif (Str::contains($searchStr, ['ACH', 'FOURN', 'FRN'])) {
                            $detectedType = 'Achats';
                        } elseif (Str::contains($searchStr, ['VEN', 'CLT', 'CLI'])) {
                            $detectedType = 'Ventes';
                        } elseif (Str::contains($searchStr, ['OD', 'DIV', 'VAR', 'OPÉRATION'])) {
                            $detectedType = 'Opérations Diverses';
                        } else {
                            $tresoKeywords = ['BQ', 'BNQ', 'BANK', 'SG', 'ECO', 'BOA', 'UBA', 'TRZ', 'BANKING', 'CAI', 'CASH', 'BANQUE', 'CAISSE', 'WAVE', 'DJAMO', 'MTN', 'MOOV', 'ORANGE', 'OM', 'MOMO', 'TRESORERIE', 'TRESOR'];
                            $isTreso = false;
                            
                            // On vérifie d'abord les mots complets pour les acronymes courts
                            foreach ($words as $word) {
                                if (in_array($word, $tresoKeywords)) {
                                    $isTreso = true;
                                    break;
                                }
                            }
                            
                            // On vérifie aussi les sous-chaînes pour les mots longs et indubitables
                            if (!$isTreso) {
                                if (Str::contains($searchStr, ['BANK', 'BANQUE', 'CAISSE', 'TRESORERIE', 'CASH'])) {
                                    $isTreso = true;
                                }
                            }
                            
                            if ($isTreso) {
                                $detectedType = 'Trésorerie';
                                if (Str::contains($searchStr, ['CAI', 'CASH', 'CAISSE'])) {
                                    $row['poste_tresorerie'] = 'Caisse';
                                } elseif (Str::contains($searchStr, ['BQ', 'BNQ', 'BANK', 'SG', 'ECO', 'BOA', 'UBA', 'BANKING', 'BANQUE'])) {
                                    $row['poste_tresorerie'] = 'Banque';
                                } else {
                                    $row['poste_tresorerie'] = 'Autre';
                                }
                            }
                        }
                    }

                    // Assignation du type détecté ou par défaut
                    if (empty($row['type']) || ($mapping['type'] ?? 'AUTO') === 'AUTO') {
                        $row['type'] = $detectedType ?? 'Standard';
                    }
                }

                // Surcharges de trésorerie (Analytique, Rapprochement, etc.)
                $isTreasuryType = in_array($row['type'], ['Trésorerie', 'Tresorerie', 'Banque', 'Caisse']);
                if ($isTreasuryType) {
                    if (!empty($manualPoste)) $row['poste_tresorerie'] = $manualPoste;
                    if (!empty($manualCompte)) $row['compte_de_tresorerie'] = $manualCompte;
                    if (!empty($manualAnalytique)) $row['traitement_analytique'] = $manualAnalytique;
                    if (!empty($manualRapprochement)) $row['rapprochement_sur'] = $manualRapprochement;
                }

                // Stockage du numéro original (si pas surchargé manuellement, c'est la détection ou le mappé)
                // On utilise la valeur brute AVANT standardisation
                $row['numero_original'] = $rawOriginalCode;

                // On injecte tous les index dans data pour que le JS puisse les utiliser
                $row['type_override_index'] = $typeOverrideIndex;
                $row['poste_override_index'] = $posteTresoOverrideIndex;
                $row['compte_override_index'] = $compteTresoOverrideIndex;
                $row['analytique_override_index'] = $analytiqueOverrideIndex;
                $row['rapprochement_override_index'] = $rapprochementOverrideIndex;
                $row['code_journal_override_index'] = $codeJournalOverrideIndex;

                // --- GÉNÉRATION SÉQUENTIELLE DU CODE JOURNAL ---
                // Si le code d'origine importé est déjà valide, on le conserve au lieu d'en générer un nouveau.
                $isValidAlready = !empty($rowCode) && strlen($rowCode) <= $journalDigits && preg_match('/^[A-Z0-9]+$/i', $rowCode);

                if (!empty($manualCodeOrig)) {
                     $row['code_journal'] = $rowCode;
                } elseif ($isValidAlready) {
                     $row['code_journal'] = $rowCode;
                } else {
                    $prefix = 'JRN';
                    $typeLower = mb_strtolower($row['type'] ?? '');
                    $origAlpha = preg_replace('/[^A-Z]/', '', strtoupper($row['numero_original'] ?? ''));

                    if (str_contains($typeLower, 'achat')) $prefix = 'ACH';
                    elseif (str_contains($typeLower, 'vente')) $prefix = 'VEN';
                    elseif (str_contains($typeLower, 'trésorerie') || str_contains($typeLower, 'banque') || str_contains($typeLower, 'caisse')) {
                        if (isset($row['poste_tresorerie'])) {
                            if ($row['poste_tresorerie'] === 'Caisse') {
                                $prefix = 'CAI';
                            } elseif ($row['poste_tresorerie'] === 'Banque') {
                                $prefix = 'BQ';
                            } else {
                                // "Autre" : On déduit du libellé (Intitulé) pour créer un code propre (ex: WAVE -> WAV)
                                $intituleNorm = preg_replace('/[^A-Z]/', '', strtoupper($row['intitule'] ?? 'TRZ'));

                                if (!empty($intituleNorm) && !Str::contains($intituleNorm, 'TRZ')) {
                                    $prefix = substr($intituleNorm, 0, 3);
                                } elseif (!empty($origAlpha)) {
                                    $prefix = substr($origAlpha, 0, $journalDigits - 1);
                                } else {
                                    $prefix = substr('TRZ', 0, max(1, $journalDigits - 2));
                                }
                            }
                        } else {
                            $prefix = 'BQ';
                        }
                    }
                    elseif (str_contains($typeLower, 'nouveau') || str_contains($typeLower, 'ran') || strtoupper($origAlpha) === 'RAN') {
                        $prefix = 'RAN';
                    }
                    elseif (str_contains($typeLower, 'opération') || str_contains($typeLower, 'diverse') || str_contains($typeLower, 'standard')) {
                        if (in_array(strtoupper($origAlpha), ['OD'])) {
                            $prefix = strtoupper($origAlpha);
                        } else {
                            // S'assurer qu'un journal reconnu comme Opération Diverse prenne "OD" en préfixe.
                            $prefix = str_contains($typeLower, 'opération') ? 'OD' : 'ST';
                        }
                    }

                    if (!isset($localMaxJournals[$prefix])) {
                        $resp = app(\App\Http\Controllers\CodeJournalController::class)->getNextSequentialCode(new Request(['prefix' => $prefix]));
                        $genData = $resp->getData();
                        if ($genData->success) {
                            $row['code_journal'] = $genData->code;
                            $localMaxJournals[$prefix] = $genData->code;
                        } else {
                            // Repli en cas d'erreur API interne
                            $numStr = "1";
                            $numLen = strlen($numStr);
                            if ($numLen >= $journalDigits) {
                                $newCode = substr($numStr, -$journalDigits);
                            } else {
                                $maxPrefixLen = $journalDigits - $numLen;
                                $actualPrefix = substr($prefix, 0, $maxPrefixLen);
                                $newCode = $actualPrefix . str_pad($numStr, $journalDigits - strlen($actualPrefix), '0', STR_PAD_LEFT);
                            }
                            $row['code_journal'] = $newCode;
                            $localMaxJournals[$prefix] = $newCode;
                        }
                    } else {
                        $lastCode = $localMaxJournals[$prefix];
                        // S'il n'y a pas de chiffres dans le dernier code, on part de zéro
                        if (!preg_match('/(\d+)$/', $lastCode, $matches)) {
                            $suffix = "0";
                        } else {
                            $suffix = $matches[1];
                        }

                        $nextNum = (int)$suffix + 1;
                        $numStr = (string)$nextNum;
                        $numLen = strlen($numStr);

                        // Logique intelligente qui réduit le préfixe si le numéro prend trop de place pour respecter la configuration
                        if ($numLen >= $journalDigits) {
                            $newCode = substr($numStr, -$journalDigits);
                        } else {
                            $maxPrefixLen = $journalDigits - $numLen;
                            $actualPrefix = substr($prefix, 0, $maxPrefixLen);
                            $newCode = $actualPrefix . str_pad($numStr, $journalDigits - strlen($actualPrefix), '0', STR_PAD_LEFT);
                        }

                        $row['code_journal'] = $newCode;
                        $localMaxJournals[$prefix] = $newCode;
                    }
                    $rowCode = $row['code_journal'];
                }

                // --- DÉDUPLICATION DES CODES JOURNAUX ---
                if (!empty($rowCode)) {
                    $upperOrig = strtoupper(trim($row['numero_original'] ?? $rowCode));
                    $upperCode = strtoupper($rowCode);

                    // ── Règle 2 : Doublon interne au fichier (Bloquant) ──
                    if (!empty($upperOrig) && ($batchOriginalCounts[$upperOrig] ?? 0) > 1) {
                        $errors[] = "Doublon interne dans le fichier : le numéro original apparaît à plusieurs reprises. Veuillez supprimer une ligne ou modifier les numéros originaux.";
                    }

                    if (empty($errors)) {
                        // ── Règle 1 : Doublon par rapport à la base de données (Ignoré) ──
                        $existingDuplicate = $journalsByOrigOrCode[$upperOrig] ?? null;

                        if ($existingDuplicate !== null) {
                            $row['is_duplicate']   = true;
                            $row['existing_label'] = $existingDuplicate->intitule;
                            $row['info']           = 'Existe déjà (journal déjà présent en base de données). Il sera ignoré.';
                            $row['code_journal']   = $existingDuplicate->code_journal;
                            $duplicateCount++;
                            $batchJournalMap[$upperOrig] = $row['code_journal'];
                            $batchTakenJournalCodes[$row['code_journal']] = true;
                        } else {
                            // ── Règle 3 : Collision de numéros standardisés (Renumérotation) ──
                            $row['is_duplicate'] = false;
                            $isNumberTakenInDb    = isset($journalsByCode[$upperCode]);
                            $isNumberTakenInBatch = isset($batchTakenJournalCodes[$upperCode]);

                            if ($isNumberTakenInDb || $isNumberTakenInBatch) {
                                $prefix = substr($upperCode, 0, max(1, $journalDigits - 1));
                                $seq = 1;
                                $candidate = $upperCode;
                                while (
                                    isset($journalsByCode[$candidate]) ||
                                    isset($batchTakenJournalCodes[$candidate])
                                ) {
                                    $seqStr = (string)$seq;
                                    $candidate = substr($prefix, 0, $journalDigits - strlen($seqStr)) . $seqStr;
                                    $seq++;
                                    if ($seq > 99) break;
                                }
                                $row['code_journal'] = $candidate;
                                $rowCode = $candidate;
                            }

                            $batchJournalMap[$upperOrig] = $rowCode;
                            $batchTakenJournalCodes[$rowCode] = true;
                            $localMaxJournals[$upperCode] = $rowCode;
                        }
                    }
                }


                if (empty($row['code_journal'])) {
                    $errors[] = "Erreur système : Impossible de générer un code journal.";
                }
                // Plus besoin de l'erreur de doublon car géré par la séquence

                // Validation Compte Trésorerie
                $typeNorm = mb_strtolower($row['type'] ?? '');
                if (str_contains($typeNorm, 'trésorerie') || str_contains($typeNorm, 'tresorerie') || str_contains($typeNorm, 'banque') || str_contains($typeNorm, 'caisse')) {
                    if (empty($trimTreso = trim($row['compte_de_tresorerie'] ?? ''))) {
                        $errors[] = "Compte de trésorerie manquant";
                    } elseif (!in_array($trimTreso, $existingAccounts)) {
                         // Correspondance automatique pour le compte de trésorerie
                         if (isset($accountMapping[$trimTreso])) {
                             $row['numero_original_compte'] = $trimTreso;
                             $row['compte_de_tresorerie'] = $accountMapping[$trimTreso];
                             $trimTreso = $row['compte_de_tresorerie'];
                         } else {
                             $errors[] = "Compte Inconnu : Le compte '$trimTreso' n'existe pas.";
                         }
                    }
                }
            } elseif ($import->type == 'tiers') {
                // Validation pour Tiers
                if (empty(trim($row['intitule'] ?? ''))) {
                    $errors[] = "La " . \App\Services\Import\MessagesImport::colonne($mapping, 'intitule') . " est vide : complétez le nom du tiers ou supprimez la ligne.";
                }

                // S'assurer que les clés sont bien lues
                $importedNum = trim($row['numero_de_tiers'] ?? '');
                $rowCompte = trim($row['compte_general'] ?? '');
                $rowType = trim($row['type_de_tiers'] ?? '');

                // NETTOYAGE : Si le compte général contient du texte (ex: "Associés 1401000"),
                // on essaie d'extraire uniquement la partie numérique.
                if (!empty($rowCompte) && !is_numeric($rowCompte)) {
                    if (preg_match('/\d+/', $rowCompte, $matches)) {
                        $rowCompte = $matches[0];
                    }
                }

                if (empty($importedNum) || (isset($mapping['numero_de_tiers']) && $mapping['numero_de_tiers'] === 'AUTO')) {
                    // Si AUTO ou vide, on essaie de trouver la première colonne qui ressemble à un tiers (alphanumérique, classe 4)
                    foreach ($rowRaw as $val) {
                        $val = trim($val ?? '');
                        if (preg_match('/^[4]\d{2,19}$/', $val)) {
                            $importedNum = $val;
                            $row['numero_de_tiers'] = $val;
                            break;
                        }
                    }
                }


                // LOGIQUE DE DÉTECTION DE CATÉGORIE PAR PRÉFIXE (Stratégies Multiples)

                $generationPrefix = null;
                $prefix = null;
                $categoryMap = [
                    '40' => 'Fournisseur',
                    '41' => 'Client',
                    '42' => 'Personnel',
                    '43' => 'Organisme sociaux / CNPS',
                    '44' => 'Impôt',
                    '45' => 'Organisme international',
                    '46' => 'Associé',
                    '47' => 'Divers Tiers',
                    '48' => 'Dettes sur acquisition d\'immobilisations',
                    '49' => 'Dépréciation',
                ];

                // =========================================================================
                // LOGIQUE DE DÉTECTION DU TYPE DE TIERS (3 STRATÉGIES)
                // =========================================================================

                $generationPrefix = null;
                $prefix = null;
                $categoryMap = [
                    '40' => 'Fournisseur',
                    '41' => 'Client',
                    '42' => 'Personnel',
                    '43' => 'Organisme sociaux / CNPS',
                    '44' => 'État / Impôts',
                    '45' => 'Organisme international',
                    '46' => 'Associé / Groupe',
                    '47' => 'Divers Tiers',
                    '48' => 'Dettes sur acquisition (Immos)',
                    '49' => 'Dépréciation',
                ];

                // --- STRATÉGIE 1 : Détection Directe (Code commence par 4) ---
                if (!empty($importedNum) && str_starts_with($importedNum, '4')) {
                    $prefix = substr($importedNum, 0, 2);
                    if (isset($categoryMap[$prefix])) {
                        $generationPrefix = $prefix;
                    }
                }

                // --- STRATÉGIE 2 : Sémantique & Alias (Dernière volonté de l'utilisateur) ---
                // Priorité aux préfixes (lettres) puis aux mots-clés dans l'intitulé
                if (!$generationPrefix) {
                    $upperNum = strtoupper($importedNum);

                    // 2a. Détection par préfixe de code (Alias Sage, Quadratus, etc.)
                    if (preg_match('/^(FOU|FOUR|FRN|FRS|FR-|F-|F\d|FR\d)/', $upperNum)) {
                        $generationPrefix = '40';
                        $prefix = '40';
                    } elseif (preg_match('/^(CLI|CLT|CL-|C-|C\d|CL\d)/', $upperNum)) {
                        $generationPrefix = '41';
                        $prefix = '41';
                    } elseif (preg_match('/^(PERS|PER|SAL|P-|P\d)/', $upperNum)) {
                        $generationPrefix = '42';
                        $prefix = '42';
                    } elseif (preg_match('/^(ETAT|IMP|TAX|E-|E\d)/', $upperNum)) {
                        $generationPrefix = '44';
                        $prefix = '44';
                    } else {
                        // 2b. Recherche sémantique dans l'intitulé
                        $searchStr = strtoupper($row['intitule'] ?? '');
                        if (Str::contains($searchStr, ['FOURNISSEUR', 'FOURN', 'FRN', 'ACHAT'])) {
                            $generationPrefix = '40';
                            $prefix = '40';
                        } elseif (Str::contains($searchStr, ['CLIENT', 'CLT', 'VENTE'])) {
                            $generationPrefix = '41';
                            $prefix = '41';
                        } elseif (Str::contains($searchStr, ['PERSONNEL', 'SALAIRE', 'EMPLOYE'])) {
                            $generationPrefix = '42';
                            $prefix = '42';
                        } elseif (Str::contains($searchStr, ['ETAT', 'IMPOT', 'TVA', 'CNPS'])) {
                            $generationPrefix = Str::contains($searchStr, 'CNPS') ? '43' : '44';
                            $prefix = $generationPrefix;
                        }
                    }
                }

                // --- STRATÉGIE 3 : Secours par le Compte Collectif (Compte Général) ---
                // Uniquement si le compte commence par 4
                if (!$generationPrefix && !empty($rowCompte)) {
                    if (str_starts_with($rowCompte, '4')) {
                        $comptePrefix = substr($rowCompte, 0, 2);
                        if (isset($categoryMap[$comptePrefix])) {
                            $generationPrefix = $comptePrefix;
                            $prefix = $comptePrefix;
                        }
                    }
                }

                // --- FINALISATION ---
                if ($generationPrefix && isset($categoryMap[$generationPrefix])) {
                    $rowType = $categoryMap[$generationPrefix];
                    $row['type_de_tiers'] = $rowType;
                }

                // Stockage du numéro original
                $row['numero_original'] = $importedNum;

                // Si le compte général est vide, on peut aussi le déduire
                if (empty($rowCompte) && !empty($generationPrefix)) {
                    $rowCompte = $prefix . str_pad('0', ($accountDigits - 2), '0', STR_PAD_RIGHT);
                    $row['compte_general'] = $rowCompte;
                }

                // TENTATIVE DE DÉDUCTION DU COMPTE SI MANQUANT (Fallback)
                if (empty($rowCompte) && !empty($rowType)) {
                    $typeLower = strtolower($rowType);
                    if (in_array($typeLower, ['client', 'cli', 'clt'])) {
                        $rowCompte = '411' . str_pad('0', ($accountDigits - 3), '0', STR_PAD_RIGHT);
                        $row['compte_general'] = $rowCompte;
                    } elseif (in_array($typeLower, ['fournisseur', 'four', 'frs', 'fourn'])) {
                        $rowCompte = '401' . str_pad('0', ($accountDigits - 3), '0', STR_PAD_RIGHT);
                        $row['compte_general'] = $rowCompte;
                    }

                    // TENTATIVE DE RÉCUPÉRATION D'UN COMPTE SUGGÉRÉ SI INCONNU
                    if (!in_array($rowCompte, $existingAccounts)) {
                         for ($len = strlen($rowCompte); $len >= 2; $len--) {
                            $searchVal = substr($rowCompte, 0, $len);
                            // Recherche dans le dictionnaire pré-chargé au lieu d'une requête N+1
                            $match = $allAccountsSorted->first(function($item) use ($searchVal) {
                                return str_starts_with(strtoupper(trim($item->numero_de_compte)), $searchVal);
                            });

                            if ($match) {
                                $row['suggested_account'] = $match->numero_de_compte;
                                $row['suggested_account_label'] = $match->intitule;
                                 break;
                            }
                         }
                    }
                }

                // Validation longueur avec standardisation auto (Padding ou Troncature)
                if (!empty($rowCompte)) {
                    $newCompte = $this->standardizeAccountNumber($rowCompte, $accountDigits);
                    if ($newCompte !== $rowCompte) {
                        $row['numero_original_compte'] = $rowCompte;
                        $row['compte_general'] = $newCompte;
                        $rowCompte = $newCompte;
                    }

                    if (strlen($rowCompte) != $accountDigits) {
                        // On garde l'erreur seulement si ce n'est pas numérique (donc pas standardisable automatiquement)
                        if (!is_numeric($rowCompte)) {
                            $errors[] = "La " . \App\Services\Import\MessagesImport::colonne($mapping, 'compte_general') . " contient « $rowCompte », qui n'est pas un numéro de compte : mettez un compte de classe 4 (par exemple 401000) ou laissez la case vide.";
                        }
                    }
                }

                // COMPTE COLLECTIF : il doit exister dans le plan du dossier, sinon
                // l'enregistrement échouerait (« Aucun compte collectif de classe 4 »).
                if ($collectifsTiers && !empty($rowCompte)) {
                    $collectif = $collectifsTiers->trouver(
                        [$rowCompte, $row['numero_original_compte'] ?? null],
                        $rowType ?: null
                    );
                    if ($collectif) {
                        $row['compte_collectif'] = $collectif->numero_de_compte;
                        $row['compte_collectif_label'] = $collectif->intitule;
                    } else {
                        $errors[] = "Le compte collectif $rowCompte n'existe pas. Veuillez le créer au préalable."
                            . ($collectifsTiers->aucun()
                                ? " Le plan comptable de ce dossier ne contient aucun compte de classe 4 : importez d'abord le plan comptable."
                                : '');
                    }
                }

                // DÉTECTION DE COLLISION POUR TIERS (Compte général)
                if (!empty($rowCompte) && empty($errors)) {
                    // On ne lève pas forcément d'erreur si plusieurs tiers partagent le même compte collectif (c'est normal),
                    // mais on peut lever une alerte si c'est inattendu.
                    // Pour l'instant, on se concentre sur les collisions du Plan Comptable.
                }

                // GÉNÉRATION FORCÉE POUR L'IMPORTATION
                // Tout numéro importé est gardé en référence mais remplacé
                $row['numero_original'] = $importedNum;

                // VALIDATION CLASSE 4 OBLIGATOIRE POUR LES TIERS
                if (!$generationPrefix) {
                    $row['numero_de_tiers'] = 'NON GÉNÉRÉ';
                    $errors[] = ($importedNum !== ''
                            ? "La " . \App\Services\Import\MessagesImport::colonne($mapping, 'numero_de_tiers') . " contient « $importedNum », qui ne dit pas s'il s'agit d'un fournisseur ou d'un client"
                            : "La " . \App\Services\Import\MessagesImport::colonne($mapping, 'numero_de_tiers') . " est vide")
                        . " : mettez un numéro qui commence par 40 (fournisseur) ou 41 (client), ou remplissez le compte collectif.";
                } else {
                    // --- GÉNÉRATION AUTOMATIQUE DU TIERS ---
                    $upperOrigNum = strtoupper($importedNum);
                    $tierIdType = $targetCompany->tier_id_type ?? 'numeric';
                    $base = $generationPrefix;
                    
                    if ($tierIdType === 'alphanumeric' && !empty($row['intitule'])) {
                        $cleanName = strtoupper(preg_replace('/[^a-zA-Z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $row['intitule'])));
                        $namePart = substr($cleanName, 0, 3);
                        if (strlen($namePart) < 1) $namePart = 'XXX';
                        $base = $generationPrefix . $namePart;
                    }

                    // CRITICAL IMPROVEMENT: If the imported number is already valid, keep it!
                    // Valid means: 
                    // 1. Length matches $tierDigits
                    // 2. Starts with the correct class prefix
                    // 3. For numeric type, it must be numeric
                    $isValidAlready = false;
                    $cleanedNum = $upperOrigNum;
                    if (is_numeric($cleanedNum)) {
                        $cleanedNum = str_pad($cleanedNum, $tierDigits, '0', STR_PAD_RIGHT);
                    }
                    
                    if (strlen($cleanedNum) == $tierDigits && str_starts_with($cleanedNum, $generationPrefix)) {
                        if ($tierIdType === 'numeric') {
                            $isValidAlready = is_numeric($cleanedNum);
                        } else {
                            $isValidAlready = true;
                        }
                    }

                    $numeroGenere = null;
                    if ($isValidAlready) {
                        $numeroGenere = $cleanedNum;
                    } else {
                        if (!isset($localMaxTiers[$base])) {
                            $cand = $base . str_pad('1', max(0, $tierDigits - strlen($base)), '0', STR_PAD_LEFT);
                            if (!isset($tiersByNum[$cand]) && !isset($batchTakenTiers[$cand])) {
                                $numeroGenere = $cand;
                            } else {
                                $currentCandidate = $cand;
                                while (true) {
                                    $val = (int)$currentCandidate;
                                    $next = $val + 1;
                                    $currentCandidate = str_pad((string)$next, $tierDigits, '0', STR_PAD_RIGHT);
                                    if (!isset($tiersByNum[$currentCandidate]) && !isset($batchTakenTiers[$currentCandidate])) {
                                        $numeroGenere = $currentCandidate;
                                        break;
                                    }
                                    if (strlen($currentCandidate) > $tierDigits + 2) break;
                                }
                            }
                            $localMaxTiers[$base] = $numeroGenere;
                        } else {
                            $lastId = $localMaxTiers[$base];
                            $baseLen = strlen($base);
                            $sequencePart = substr($lastId, $baseLen);
                            if (is_numeric($sequencePart)) {
                                $nextSeq = (int)$sequencePart + 1;
                                $availableSpace = max(0, $tierDigits - $baseLen);
                                $numeroGenere = $base . str_pad($nextSeq, $availableSpace, '0', STR_PAD_LEFT);
                                $localMaxTiers[$base] = $numeroGenere;
                            } else {
                                $numeroGenere = $base . str_pad('1', max(0, $tierDigits - strlen($base)), '0', STR_PAD_LEFT);
                                $localMaxTiers[$base] = $numeroGenere;
                            }
                        }
                    }

                    $finalNum = $numeroGenere;

                    // --- DÉDUPLICATION TIERS ---
                    $upperOrigNum2 = strtoupper(trim($upperOrigNum ?? ''));

                    // ── Règle 2 : Doublon interne au fichier (Bloquant) ──
                    if (!empty($upperOrigNum2) && ($batchOriginalCounts[$upperOrigNum2] ?? 0) > 1) {
                        $errors[] = "Le numéro « $importedNum » apparaît plusieurs fois dans le fichier : gardez une seule ligne pour ce tiers, ou changez le numéro.";
                    }

                    if (empty($errors)) {
                        // ── Règle 1 : Doublon par rapport à la base de données (Ignoré) ──
                        $existingDuplicate = $tiersByOrigOrNum[$upperOrigNum2] ?? null;

                        if ($existingDuplicate !== null) {
                            $row['is_duplicate']   = true;
                            $row['existing_label'] = $existingDuplicate->intitule;
                            $row['info']           = 'Existe déjà (tiers déjà présent en base de données). Cette ligne sera ignorée.';
                            $row['numero_de_tiers'] = $existingDuplicate->numero_de_tiers;
                            $duplicateCount++;
                            unset($row['info_renum']);
                            $batchTierMap[$upperOrigNum] = $row['numero_de_tiers'];
                            $batchTakenTiers[$row['numero_de_tiers']] = true;
                        } else {
                            // ── Règle 3 : Collision de numéros standardisés (Renumérotation) ──
                            $row['is_duplicate'] = false;
                            $isNumberTakenInDb    = isset($tiersByNum[$finalNum]);
                            $isNumberTakenInBatch = isset($batchTakenTiers[$finalNum]);

                            if ($isNumberTakenInDb || $isNumberTakenInBatch) {
                                $currentCandidate = $finalNum;
                                while (true) {
                                    $val = (int)$currentCandidate;
                                    $next = $val + 1;
                                    $currentCandidate = str_pad((string)$next, $tierDigits, '0', STR_PAD_RIGHT);
                                    if (!isset($tiersByNum[$currentCandidate]) && !isset($batchTakenTiers[$currentCandidate])) {
                                        $finalNum = $currentCandidate;
                                        break;
                                    }
                                    if (strlen($currentCandidate) > $tierDigits + 2) break;
                                }
                            }
                            $row['numero_de_tiers'] = $finalNum;
                            $batchTierMap[$upperOrigNum] = $finalNum;
                            $batchTakenTiers[$finalNum] = true;
                            $row['info_renum'] = "Sera généré en : " . $finalNum;
                        }
                    }

                    if (empty($row['numero_de_tiers'])) {
                        $errors[] = "Numéro de tiers impossible à générer.";
                    }
                }

                // Normalisation finale du type de tiers pour l'affichage
                if (!empty($rowType)) {
                    $row['type_de_tiers'] = $rowType;
                }

                // Le fichier commence directement par les tiers, sans ligne de
                // titres : une ligne de titres est signalée telle quelle.
                if (\App\Services\Import\MessagesImport::estUneLigneDeTitres($rowRaw)) {
                    $errors = [\App\Services\Import\MessagesImport::ligneDeTitres($rowRaw, 'les tiers')];
                    $row['numero_de_tiers'] = 'NON GÉNÉRÉ';
                }
            } else {
                // Validation pour Écritures
                // Fonction robuste d'analyse de montants (SAGE met parfois des points, espaces, ou virgules)
                $parseAmount = function($val) {
                    if (empty($val)) return 0.0;
                    $val = trim((string)$val);
                    $val = str_replace([' ', ' ', "\xC2\xA0"], '', $val); // Enlève les espaces insécables SAGE
                    $isNegative = str_starts_with($val, '-');
                    $val = ltrim($val, '-');
                    if (strpos($val, ',') !== false && strpos($val, '.') !== false) {
                        $val = (strrpos($val, ',') > strrpos($val, '.')) ? str_replace(['.', ','], ['', '.'], $val) : str_replace(',', '', $val);
                    } else {
                        $val = str_replace(',', '.', $val);
                    }
                    $val = preg_replace('/[^0-9.]/', '', $val);
                    return $isNegative ? -(float)$val : (float)$val;
                };

                $rowCompte = trim($row['compte'] ?? '');
                $rowJournal = trim($row['journal'] ?? '');
                $rowTiers = trim($row['tiers'] ?? '');

                // Information (non bloquante) : la ligne porte-t-elle une ou plusieurs ventilations analytiques ?
                // (une paire par axe potentiellement ventilé en parallèle sur cette même ligne)
                $sectionsResoluesApercu = [];
                $aVentilerApercu = [];
                foreach (['', '_2', '_3'] as $suffixe) {
                    $sectionCodeApercu = strtoupper(trim((string)($row['section_analytique' . $suffixe] ?? '')));
                    if ($sectionCodeApercu !== '') {
                        $aVentilerApercu[] = ['axe' => $row['axe_analytique' . $suffixe] ?? null, 'section' => $sectionCodeApercu, 'montant' => null];
                    }
                }
                foreach (($row['_ventilations'] ?? []) as $v) {
                    if ($v['section'] !== '') {
                        $aVentilerApercu[] = $v;
                    }
                }
                foreach ($aVentilerApercu as $v) {
                    [, $erreur] = $correspondanceSections->resoudre($v['axe'], $v['section']);
                    if ($erreur) {
                        $errors[] = "Analytique : {$erreur}";
                    } else {
                        $sectionsResoluesApercu[] = $v['section'] . ($v['montant'] !== null ? ' (' . number_format($v['montant'], 0, ',', ' ') . ')' : '');
                    }
                }
                if (!empty($sectionsResoluesApercu)) {
                    $row['section_resolue_info'] = "Ventilée sur : " . implode(', ', $sectionsResoluesApercu);
                }
                unset($row['_ventilations']);

                // 1. Journal
                if (!empty($rowJournal)) {
                    $rowJournalUpper = strtoupper(trim($rowJournal));
                    if (isset($journalMapping[$rowJournalUpper])) {
                        $row['code_original_journal'] = $rowJournal;
                        $row['journal'] = $journalMapping[$rowJournalUpper];
                        $rowJournal = $row['journal'];
                    } elseif (isset($journalsByCode[$rowJournalUpper])) {
                        // Déjà un code journal valide
                        $row['journal'] = $rowJournalUpper;
                        $rowJournal = $rowJournalUpper;
                    }
                }

                // 2. Compte Général
                if (!empty($rowCompte)) {
                    $rowCompteNormalized = strtoupper(trim((string)$rowCompte));

                    // Standardisation automatique (ex: 6011 -> 60110000)
                    $rowCompteNormalized = $this->standardizeAccountNumber($rowCompteNormalized, $accountDigits);

                    if (isset($accountMapping[$rowCompteNormalized])) {
                        $row['numero_original_compte'] = $rowCompte;
                        $row['compte'] = $accountMapping[$rowCompteNormalized];
                        $rowCompte = $row['compte'];
                    } else {
                        $rowCompte = $rowCompteNormalized;
                    }
                    $row['compte'] = $rowCompte;
                }

                // 3. Tiers
                if (!empty($rowTiers)) {
                    $rowTiersUpper = strtoupper(trim($rowTiers));
                    
                    // Standardisation/padding automatique si le tiers est numérique et plus court que tier_digits
                    $standardizedTier = $rowTiersUpper;
                    if (is_numeric($rowTiersUpper) && strlen($rowTiersUpper) < $tierDigits) {
                        $standardizedTier = str_pad($rowTiersUpper, $tierDigits, '0', STR_PAD_RIGHT);
                    }
                    
                    if (isset($tierMapping[$rowTiersUpper])) {
                        $row['numero_original_tiers'] = $rowTiers;
                        $row['tiers'] = $tierMapping[$rowTiersUpper];
                        $rowTiers = $row['tiers'];
                    } elseif (isset($tierMapping[$standardizedTier])) {
                        $row['numero_original_tiers'] = $rowTiers;
                        $row['tiers'] = $tierMapping[$standardizedTier];
                        $rowTiers = $row['tiers'];
                    } elseif (isset($tiersByNum[$rowTiersUpper])) {
                        // Déjà un code standardisé correct
                        $row['tiers'] = $rowTiersUpper;
                        $rowTiers = $rowTiersUpper;
                    } elseif (isset($tiersByNum[$standardizedTier])) {
                        // Déjà un code standardisé correct (version paddée)
                        $row['tiers'] = $standardizedTier;
                        $rowTiers = $standardizedTier;
                    } else {
                        $errors[] = "Tiers inconnu : $rowTiers";
                        $missingTiers[$rowTiersUpper] = $row['intitule'] ?? 'Tiers ' . $rowTiersUpper;
                    }
                }

                $rowDebit = $parseAmount($row['debit'] ?? 0);
                $rowCredit = $parseAmount($row['credit'] ?? 0);
                $rowDateStr = trim($row['jour'] ?? '');

                // 1. Validation de l'existence minimale
                if (empty($rowCompte)) {
                    $errors[] = "Compte manquant";
                } elseif (!isset($accountsByNum[$rowCompte])) {
                    $errors[] = "Compte inconnu : $rowCompte";
                    $missingAccounts[$rowCompte] = $row['intitule'] ?? 'Compte ' . $rowCompte;
                }

                if (empty($rowJournal)) {
                    $errors[] = "Journal manquant";
                } elseif (!isset($journalsByCode[strtoupper($rowJournal)])) {
                    $errors[] = "Journal inconnu : $rowJournal";
                    $missingJournals[$rowJournal] = $row['intitule'] ?? 'Journal ' . $rowJournal;
                }

                $ns = trim((string)($row['n_saisie'] ?? ''));
                $ref = trim((string)($row['reference'] ?? ''));

                if ($ref === '' && $ns === '') {
                    $errors[] = "Numéro de facture / référence ou numéro de saisie manquant";
                }

                // 2. Validation des montants (Non nul)
                if (abs($rowDebit) < 0.01 && abs($rowCredit) < 0.01) {
                    $errors[] = "Ligne vide : Débit et Crédit sont nuls";
                }

                // 3. Validation de la Date (Stricte)
                if (empty($rowDateStr)) {
                    $errors[] = "Date manquante";
                } else {
                    $isValidDate = false;
                    $parsedDate = null;
                    $dateStrClean = preg_replace('/\s+/', '', $rowDateStr);

                    // Cas 0: Date sous format DDMMYY (longueur 6, purement numérique)
                    if (is_numeric($dateStrClean) && strlen($dateStrClean) === 6) {
                        $d2 = (int)substr($dateStrClean, 0, 2);
                        $m2 = (int)substr($dateStrClean, 2, 2);
                        $y2 = (int)substr($dateStrClean, 4, 2);
                        $y4 = $y2 < 70 ? 2000 + $y2 : 1900 + $y2;
                        try {
                            $parsedDate = \Carbon\Carbon::create($y4, $m2, $d2, 0, 0, 0);
                            $isValidDate = true;
                        } catch (\Exception $e) {
                            $errors[] = "Date DDMMYY invalide : $rowDateStr";
                        }
                    }
                    // Cas 1: Excel stocke parfois une date sous forme de numéro de série (ex: 45672)
                    elseif (is_numeric($dateStrClean) && (float)$dateStrClean > 59 && (float)$dateStrClean < 100000) {
                        try {
                            $dt = ExcelDate::excelToDateTimeObject((float)$dateStrClean);
                            $parsedDate = \Carbon\Carbon::instance($dt);
                            $isValidDate = true;
                        } catch (\Exception $e) {
                             $errors[] = "Date Excel invalide : $rowDateStr";
                        }
                    }
                    // Essayer le format Jour uniquement (1-31)
                    elseif (is_numeric($rowDateStr) && strlen($rowDateStr) <= 2) {
                        $day = (int)$rowDateStr;
                        if ($day >= 1 && $day <= 31) {
                            // AVERTISSEMENT : Jour seul => on suppose mois/année de l'exercice
                             $errors[] = "Format incomplet : Jour '$day' détecté. Veuillez utiliser JJ/MM/AAAA pour éviter toute erreur de période.";
                        } else {
                            $errors[] = "Jour invalide : $rowDateStr";
                        }
                    }
                    // Essayer les formats standards (d/m/Y, Y-m-d, d-m-Y)
                    else {
                        try {
                            // On ajoute j/n/Y etc pour être plus souple sur les zéros non significatifs
                            $formats = ['d/m/Y', 'j/n/Y', 'd/n/Y', 'j/m/Y', 'Y-m-d', 'd-m-Y', 'Y/m/d', 'dmy', 'dmY'];
                            foreach($formats as $fmt) {
                                try {
                                    $d = \Carbon\Carbon::createFromFormat($fmt, $rowDateStr);
                                    if ($d && $d->format($fmt) == $rowDateStr) {
                                        $parsedDate = $d;
                                        $isValidDate = true;
                                        break;
                                    }
                                } catch (\Exception $e) { continue; }
                            }
                        } catch (\Exception $e) {}

                        if (!$isValidDate) {
                             // Tentative de parsing souple
                             try {
                                 $parsedDate = \Carbon\Carbon::parse($rowDateStr);
                                 $isValidDate = true;
                             } catch (\Exception $e) {
                                 $errors[] = "Format de date invalide : $rowDateStr (Attendu : JJ/MM/AAAA)";
                             }
                        }

                        // 4. Vérification Période Exercice
                        if ($isValidDate && $parsedDate) {
                            if ($exercice) {
                                // On utilise startOfDay() pour comparer proprement les dates sans heures
                                if (!$parsedDate->between($exercice->date_debut->startOfDay(), $exercice->date_fin->endOfDay())) {
                                    $errors[] = "Date hors exercice : " . $parsedDate->format('d/m/Y') .
                                                " (Exercice : " . $exercice->date_debut->format('d/m/Y') . " - " . $exercice->date_fin->format('d/m/Y') . ")";
                                }
                            }
                        }
                    }
                }

                // Validation Tiers obligatoire pour 401/411 (désactivée à la demande de l'utilisateur)
                $rowTiers = trim($row['tiers'] ?? '');
                // if (empty($rowTiers) && Str::startsWith($rowCompte, ['401', '402', '411', '412'])) {
                //     $errors[] = "Un numéro de tiers est obligatoire pour le compte '$rowCompte'.";
                // }

                if (!empty($rowTiers)) {
                    // Use case-insensitive check since $existingTiers keys are uppercased
                    // but $rowTiers after tierMapping resolution may have original DB casing
                    $tierExists = isset($tiersByNum[strtoupper($rowTiers)]);
                    if (!$tierExists) {
                        $originalPart = !empty($row['numero_original_tiers']) ? " (L'original '{$row['numero_original_tiers']}' n'a pas pu être rattaché)" : "";
                        $errors[] = "Tiers inconnu : $rowTiers$originalPart";
                    }
                }

                $row['debit_val'] = $rowDebit;
                $row['credit_val'] = $rowCredit;

                // --- DÉTECTION DE DOUBLON EN BASE DE DONNÉES (ÉCRITURES) ---
                if (empty($errors) && $isValidDate && $parsedDate) {
                    $compteObj = $accountsByNum[strtoupper(trim($rowCompte))] ?? null;
                    $journalObj = $journalsByCode[strtoupper(trim($rowJournal))] ?? null;
                    $tiersObj = !empty($rowTiers) ? ($tiersByNum[strtoupper(trim($rowTiers))] ?? null) : null;

                    $compteId = $compteObj ? $compteObj->id : null;
                    $journalId = $journalObj ? $journalObj->id : null;
                    $tiersId = $tiersObj ? $tiersObj->id : null;

                    if ($compteId && $journalId) {
                         $hash = md5($parsedDate->format('Y-m-d') . '|' . $journalId . '|' . $compteId . '|' . $tiersId . '|' . (float)$rowDebit . '|' . (float)$rowCredit . '|' . strtoupper($row['reference'] ?? 'IMPORT') . '|' . strtoupper($row['libelle'] ?? 'IMPORTATION EXTERNE'));
                         if (isset($existingEcrituresDbHashes[$hash])) {
                             $row['is_duplicate'] = true;
                             $row['info'] = "Existe déjà en base de données.";
                             $duplicateCount++;
                         }
                    }
                }
            }

            $errors = array_values(array_filter($errors, function ($e) {
                return is_string($e) ? trim($e) !== '' : !empty($e);
            }));

            $status = (count($errors) > 0) ? 'error' : (($row['is_duplicate'] ?? false) ? 'duplicate' : 'valid');
            if ($status === 'error' && count($errors) === 0) {
                $errors = ["Erreur de validation inconnue"];
            }
            if ($status == 'error') $errorCount++;
            elseif ($status == 'valid') $validCount++;

            $rowsWithStatus[] = [
                'index' => $index,
                'data' => $row,
                'status' => $status,
                'errors' => $errors,
                'debit' => $row['debit_val'] ?? 0,
                'credit' => $row['credit_val'] ?? 0,
                'parsed_date' => $parsedDate
            ];
        }

        // --- VALIDATION GLOBALE & PAR GROUPE (Équilibre) ---
        $piecesReunies = [];
        if ($import->type == 'courant') {
            // 1. Contrôle de l'équilibre par Journal
            $journalBalances = [];
            foreach ($rowsWithStatus as &$r) {
                if ($r['status'] === 'duplicate') {
                    continue;
                }
                $journal = trim((string)($r['data']['journal'] ?? ''));
                if ($journal === '') {
                    $journal = 'INCONNU';
                }
                if (!isset($journalBalances[$journal])) {
                    $journalBalances[$journal] = ['d' => 0.0, 'c' => 0.0, 'rows' => []];
                }
                $journalBalances[$journal]['d'] += round((float)($r['debit'] ?? 0.0), 2);
                $journalBalances[$journal]['c'] += round((float)($r['credit'] ?? 0.0), 2);
                $journalBalances[$journal]['rows'][] = &$r;
            }

            foreach ($journalBalances as $j => $totals) {
                if (abs($totals['d'] - $totals['c']) > 0.01) {
                    $diff = round(abs($totals['d'] - $totals['c']), 2);
                    foreach ($totals['rows'] as &$rowError) {
                        $rowError['status'] = 'error';
                        $rowError['errors'][] = "DÉSÉQUILIBRE JOURNAL '{$j}' : Différence $diff (Débit: {$totals['d']}, Crédit: {$totals['c']})";
                    }
                }
            }

            // 2. Contrôle de l'équilibre par Pièce (Groupe Journal + Référence / N° Saisie + Date)
            $balances = [];
            $piecesApercu = [];
            $libellePiece = [];
            foreach ($rowsWithStatus as &$r) {
                if ($r['status'] === 'duplicate') {
                    continue;
                }

                $nSaisie = trim((string)($r['data']['n_saisie'] ?? ''));
                $reference = trim((string)($r['data']['reference'] ?? ''));
                $jour = trim((string)($r['data']['jour'] ?? ''));
                $journal = trim((string)($r['data']['journal'] ?? ''));
                $originalJournal = trim((string)($r['data']['code_original_journal'] ?? ''));
                
                if (strtoupper($journal) === 'RAN' || strtoupper($originalJournal) === 'RAN') {
                    if (!isset($cachedRanNumberForStaging)) {
                        $cachedRanNumberForStaging = $this->generateRanSaisieNumber($targetCompanyId);
                    }
                    $nSaisie = $cachedRanNumberForStaging;
                    $reference = $cachedRanNumberForStaging;
                    $r['data']['n_saisie'] = $cachedRanNumberForStaging;
                    $r['data']['reference'] = $cachedRanNumberForStaging;
                }
                
                $normalizedRef = $this->normalizeReferenceForGrouping($reference);
                $normalizedNS = $this->normalizeReferenceForGrouping($nSaisie);

                // Appliquer la stratégie déterminée globalement avant la validation.
                // Ne pas rebasculer systématiquement sur la référence : plusieurs références
                // peuvent appartenir à une même pièce identifiée par le numéro de saisie.
                if ($groupingKeyStrategy === 'reference' && $normalizedRef !== '') {
                    $keyPart = 'REF_' . $normalizedRef;
                } elseif ($normalizedNS !== '') {
                    $keyPart = 'NS_' . $normalizedNS;
                } elseif ($normalizedRef !== '') {
                    // Repli uniquement si le numéro de saisie est absent sur cette ligne.
                    $keyPart = 'REF_' . $normalizedRef;
                } else {
                    $keyPart = 'NS_IMPORT';
                }
                
                $parsedDate = $r['parsed_date'] ?? null;
                $monthYear = $parsedDate ? $parsedDate->format('Y-m') : $jour;

                $ref = $journal . '|' . $keyPart . '|' . $monthYear;

                if (!isset($balances[$ref])) {
                    $balances[$ref] = ['d' => 0, 'c' => 0, 'rows' => []];
                }
                $balances[$ref]['d'] += round((float)$r['debit'], 2);
                $balances[$ref]['c'] += round((float)$r['credit'], 2);
                $balances[$ref]['rows'][] = &$r;
                $libellePiece[$ref] ??= trim(($nSaisie !== '' ? 'n° ' . $nSaisie : '') . ($reference !== '' ? ' (' . $reference . ')' : '')) . ' du ' . ($parsedDate ? $parsedDate->format('d/m/Y') : $jour);
                \App\Services\Import\PiecesAReunir::ajouter($piecesApercu, $ref, $journal . '|' . $monthYear, (float) $r['debit'], (float) $r['credit'], $normalizedNS, $normalizedRef);
            }
            unset($r);

            // Une faute de frappe sur la référence ou le n° d'une ligne la sépare
            // de sa pièce : ces pièces, déséquilibrées seules, s'équilibrent ensemble.
            $piecesReunies = [];
            $versPiece = \App\Services\Import\PiecesAReunir::reunir($piecesApercu);
            foreach ($versPiece as $de => $vers) {
                $balances[$vers]['d'] += $balances[$de]['d'];
                $balances[$vers]['c'] += $balances[$de]['c'];
                foreach ($balances[$de]['rows'] as &$rowReunie) {
                    $balances[$vers]['rows'][] = &$rowReunie;
                }
                unset($rowReunie);
                $piecesReunies[$vers] ??= ['journal' => explode('|', $vers)[0], 'pieces' => [$libellePiece[$vers] ?? $vers]];
                $piecesReunies[$vers]['pieces'][] = $libellePiece[$de] ?? $de;
                unset($balances[$de]);
            }

            // Résumé par groupe pour affichage (débit/crédit/diff par n_saisie)
            $groupSummary = [];
            foreach ($balances as $ref => $b) {
                $groupSummary[$ref] = [
                    'debit' => round((float)$b['d'], 2),
                    'credit' => round((float)$b['c'], 2),
                    'diff' => round((float)($b['d'] - $b['c']), 2),
                ];
            }

            foreach ($balances as $ref => $b) {
                if (abs($b['d'] - $b['c']) > 0.01) {
                    $diff = round(abs($b['d'] - $b['c']), 2);
                    $parts = explode('|', $ref);
                    $refLabel = isset($parts[1]) ? str_replace(['REF_', 'NS_'], '', $parts[1]) : $ref;
                    $fr = fn ($v) => number_format((float) $v, 0, ',', ' ');
                    $message = sprintf(
                        "DÉSÉQUILIBRE PIÈCE '%s' (journal %s, %s) : débit %s, crédit %s, écart %s. Aucune autre pièce du même journal et du même mois ne la compense : vérifiez le montant, le sens (débit/crédit) ou la référence de ses lignes dans le fichier.",
                        $refLabel, $parts[0] ?? '?', $parts[2] ?? '?', $fr($b['d']), $fr($b['c']), $fr($diff)
                    );
                    foreach ($b['rows'] as &$rowError) {
                        $rowError['status'] = 'error';
                        $rowError['errors'][] = $message;
                    }
                    unset($rowError);
                }
            }

            // Attacher le résumé (y compris après marquage des erreurs)
            foreach ($rowsWithStatus as &$r) {
                if ($r['status'] === 'duplicate') {
                    continue;
                }

                $nSaisie = trim((string)($r['data']['n_saisie'] ?? ''));
                $reference = trim((string)($r['data']['reference'] ?? ''));
                $jour = trim((string)($r['data']['jour'] ?? ''));
                $journal = trim((string)($r['data']['journal'] ?? ''));
                $originalJournal = trim((string)($r['data']['code_original_journal'] ?? ''));
                
                if (strtoupper($journal) === 'RAN' || strtoupper($originalJournal) === 'RAN') {
                    if (!isset($cachedRanNumberForStaging)) {
                        $cachedRanNumberForStaging = $this->generateRanSaisieNumber($targetCompanyId);
                    }
                    $nSaisie = $cachedRanNumberForStaging;
                    $reference = $cachedRanNumberForStaging;
                }
                
                $normalizedRef = $this->normalizeReferenceForGrouping($reference);
                $normalizedNS = $this->normalizeReferenceForGrouping($nSaisie);

                // Appliquer la stratégie déterminée globalement avant la validation.
                // Ne pas rebasculer systématiquement sur la référence : plusieurs références
                // peuvent appartenir à une même pièce identifiée par le numéro de saisie.
                if ($groupingKeyStrategy === 'reference' && $normalizedRef !== '') {
                    $keyPart = 'REF_' . $normalizedRef;
                } elseif ($normalizedNS !== '') {
                    $keyPart = 'NS_' . $normalizedNS;
                } elseif ($normalizedRef !== '') {
                    // Repli uniquement si le numéro de saisie est absent sur cette ligne.
                    $keyPart = 'REF_' . $normalizedRef;
                } else {
                    $keyPart = 'NS_IMPORT';
                }
                
                $parsedDate = $r['parsed_date'] ?? null;
                $monthYear = $parsedDate ? $parsedDate->format('Y-m') : $jour;

                $ref = $journal . '|' . $keyPart . '|' . $monthYear;
                $ref = $versPiece[$ref] ?? $ref;

                $r['group_key'] = $ref;
                $r['group_debit'] = $groupSummary[$ref]['debit'] ?? null;
                $r['group_credit'] = $groupSummary[$ref]['credit'] ?? null;
                $r['group_diff'] = $groupSummary[$ref]['diff'] ?? null;
            }

            // $totalDebit and $totalCredit are already precomputed inside $viewStats.
            // Description update is done quietly later.
        }

        // IMPORTANT: les contrôles d'équilibre peuvent requalifier des lignes (valid -> error).
        // On recalcule donc les compteurs sur les statuts finaux pour que l'UI (cartes + filtres) soit cohérente.
        // Recalcul final des compteurs sur les statuts définitifs.
        // IMPORTANT : 'duplicate' n'est PAS une erreur bloquante — les doublons sont ignorés à l'import.
        $errorCount = 0;
        $validCount = 0;
        $duplicateCount = 0;
        foreach ($rowsWithStatus as $r) {
            if (($r['status'] ?? null) === 'error') {
                $errorCount++;
            } elseif (($r['status'] ?? null) === 'valid') {
                $validCount++;
            } elseif (($r['status'] ?? null) === 'duplicate') {
                $duplicateCount++;
            }
        }

        $viewStats = $computeStats($rowsWithStatus, $import->type, $errorCount);

        \Illuminate\Support\Facades\Cache::put($cacheKey, [
            'rowsWithStatus' => $rowsWithStatus,
            'errorCount' => $errorCount,
            'validCount' => $validCount,
            'duplicateCount' => $duplicateCount,
            'missingAccounts' => $missingAccounts,
            'missingJournals' => $missingJournals,
            'missingTiers' => $missingTiers,
            'viewStats' => $viewStats,
            'piecesReunies' => $piecesReunies,
        ], 3600);
    }

        $typeLabels = [
            'initial' => 'Plan Comptable Master',
            'tiers' => 'Modèle de Tiers',
            'journals' => 'Modèle des Journaux',
            'courant' => 'Écritures Comptables'
        ];
        $importTitle = $typeLabels[$import->type] ?? 'Importation';

        $viewName = 'admin.config.import_staging';
        if ($import->type == 'initial') $viewName = 'admin.config.import_staging_plan';
        elseif ($import->type == 'tiers') $viewName = 'admin.config.import_staging_tiers';
        elseif ($import->type == 'journals') $viewName = 'admin.config.import_staging_journals';

        // --- UPDATE STATUS AND DESCRIPTION QUIETLY (PREVENTS CACHE KEY CHANGES ON SUBSEQUENT REQUESTS) ---
        $targetDesc = null;
        if ($import->type === 'courant') {
            $totalDebit = $viewStats['general']['totalDebit'] ?? 0.0;
            $totalCredit = $viewStats['general']['totalCredit'] ?? 0.0;
            if (abs($totalDebit - $totalCredit) > 0.01) {
                $diff = round($totalDebit - $totalCredit, 2);
                $targetDesc = "ATTENTION : Lot total déséquilibré de $diff";
            }
        }

        $targetStatus = ($errorCount > 0) ? 'error' : 'processing';

        $metadata = $import->metadata ?? [];
        $currentDesc = $metadata['description'] ?? null;

        if ($import->status !== $targetStatus || $currentDesc !== $targetDesc) {
            $metadata['description'] = $targetDesc;
            $import->timestamps = false; // Prevent updated_at update
            $import->status = $targetStatus;
            $import->metadata = $metadata;
            $import->save();
        }

        // Récupération des comptes de classe 5 pour les journaux de trésorerie dans le modal d'édition
        $plansComptables = PlanComptable::whereRaw('SUBSTRING(numero_de_compte, 1, 1) = "5"')
            ->orderBy('numero_de_compte')
            ->get();

        // --- FILTRAGE côté serveur ---
        $statusFilter = request('status', 'all');
        $searchFilter = request('search');

        $rowsWithStatusFiltered = $rowsWithStatus;

        if ($statusFilter === 'error') {
            $rowsWithStatusFiltered = array_filter($rowsWithStatusFiltered, function($r) {
                return in_array($r['status'] ?? null, ['error', 'duplicate']);
            });
        } elseif ($statusFilter !== 'all') {
            $rowsWithStatusFiltered = array_filter($rowsWithStatusFiltered, function($r) use ($statusFilter) {
                return ($r['status'] ?? null) === $statusFilter;
            });
        }

        if (!empty($searchFilter)) {
            $searchFilter = strtolower($searchFilter);
            $rowsWithStatusFiltered = array_filter($rowsWithStatusFiltered, function($r) use ($searchFilter) {
                $dataStr = implode(' ', array_map(fn($v) => (string)$v, $r['data'] ?? []));
                return str_contains(strtolower($dataStr), $searchFilter);
            });
        }

        // --- PAGINATION côté serveur (pour éviter les pages trop lourdes sur 33k lignes) ---
        $perPage = 150;
        $currentPage = max(1, (int) request('page', 1));
        $totalRows = count($rowsWithStatusFiltered);
        $totalPages = (int) ceil($totalRows / $perPage);
        $currentPage = min($currentPage, max(1, $totalPages));
        $offset = ($currentPage - 1) * $perPage;
        $rowsWithStatusPaged = array_slice(array_values($rowsWithStatusFiltered), $offset, $perPage);

        $resumeErreurs = $errorCount > 0
            ? \App\Services\Import\ResumeErreursImport::construire($rowsWithStatus, is_array($mapping ?? null) ? $mapping : ($import->mapping ?? []))
            : [];

        if ($returnData) {
            return [
                'rowsWithStatus' => $rowsWithStatus,
                'errorCount' => $errorCount,
                'validCount' => $validCount,
                'duplicateCount' => $duplicateCount,
                'user' => $user,
                'accountDigits' => $accountDigits,
                'viewStats' => $viewStats,
                'sectionsDuPlan' => $sectionsDuPlan,
            ];
        }

        if (request()->ajax()) {
            return view('admin.config.import_staging_content', compact(
                'import', 'rowsWithStatus', 'rowsWithStatusPaged',
                'errorCount', 'validCount', 'duplicateCount', 'importTitle',
                'user', 'plansComptables', 'accountDigits',
                'currentPage', 'totalPages', 'totalRows', 'perPage',
                'statusFilter', 'searchFilter', 'mapping',
                'missingAccounts', 'missingJournals', 'missingTiers',
                'viewStats', 'lignesAnalytiquesRattachees', 'lignesAnalytiquesSansSection', 'sectionsDuPlanApercu', 'piecesReunies', 'resumeErreurs'
            ));
        }

        return view($viewName, compact(
            'import', 'rowsWithStatus', 'rowsWithStatusPaged',
            'errorCount', 'validCount', 'duplicateCount', 'importTitle',
            'user', 'plansComptables', 'accountDigits',
            'currentPage', 'totalPages', 'totalRows', 'perPage',
            'statusFilter', 'searchFilter', 'mapping',
            'missingAccounts', 'missingJournals', 'missingTiers',
            'viewStats', 'lignesAnalytiquesRattachees', 'lignesAnalytiquesSansSection', 'sectionsDuPlanApercu', 'piecesReunies', 'resumeErreurs'
        ));
    }

    /**
     * Tunnel d'Importation - Injection Finale (Synchrone)
     */
    public function commitImport(Request $request, $id)
    {
        $import = $this->importDeLEntreprise($id);
        $user   = Auth::user();

        // Si déjà committed, afficher le rapport existant
        if ($import->status === 'committed') {
            $report = ($import->metadata ?? [])['commit_report']
                   ?? ['status' => 'success', 'processed_g' => 0, 'errors' => []];
            return view('admin.import.report', ['report' => $report, 'batch_id' => $id]);
        }

        // Marquer l'import comme en cours
        $import->update([
            'status'    => 'processing',
            'error_log' => null,
            'metadata'  => array_merge($import->metadata ?? [], [
                'commit_status'   => 'processing',
                'commit_progress' => 0,
                'commit_message'  => 'Démarrage du traitement…',
            ]),
        ]);

        // Exécuter le Job de traitement de façon synchrone
        try {
            $job = new \App\Jobs\ImportCommitJob($import->id, $user->id);
            $job->handle();
            
            // Rafraîchir le modèle pour récupérer le statut mis à jour
            $import->refresh();
        } catch (\Throwable $e) {
            Log::error("Erreur critique commitImport : " . $e->getMessage(), ['exception' => $e]);
            $import->update([
                'status'    => 'error',
                'error_log' => 'Erreur critique : ' . substr($e->getMessage(), 0, 1000),
                'metadata'  => array_merge($import->metadata ?? [], [
                    'commit_status'   => 'error',
                    'commit_progress' => 100,
                ]),
            ]);
        }

        // Rediriger selon le résultat final de la migration
        if ($import->status === 'committed') {
            $report = ($import->metadata ?? [])['commit_report']
                   ?? ['status' => 'success', 'processed_g' => 0, 'errors' => []];
            return view('admin.import.report', ['report' => $report, 'batch_id' => $id]);
        } else {
            return redirect()->route('admin.import.staging', $id)->with('error', $import->error_log ?? "Erreur lors de la migration.");
        }
    }

    /**
     * Tunnel d'Importation - Statut du Job (polling AJAX)
     */
    public function importJobStatus(Request $request, $id)
    {
        $import = $this->importDeLEntreprise($id);
        $meta   = $import->metadata ?? [];

        return response()->json([
            'status'   => $meta['commit_status']   ?? $import->status,
            'progress' => (int)($meta['commit_progress'] ?? 0),
            'message'  => $meta['commit_message']  ?? '',
            'error'    => in_array($import->status, ['error']) ? ($import->error_log ?? '') : null,
        ]);
    }

    /**
     * Tunnel d'Importation - Affichage du rapport final
     */
    public function importReportView(Request $request, $id)
    {
        $import = $this->importDeLEntreprise($id);
        $report = ($import->metadata ?? [])['commit_report']
               ?? ['status' => $import->status, 'processed_g' => 0, 'errors' => [], 'error_log' => $import->error_log];

        // Ensure all keys required by resources/views/admin/import/report.blade.php exist
        $defaults = [
            'status'       => 'success',
            'processed_g'  => 0,
            'filtered_a'   => 0,
            'deduplicated' => 0,
            'total_debit'  => 0.0,
            'total_credit' => 0.0,
            'new_accounts' => 0,
            'new_tiers'    => 0,
            'errors'       => [],
            'warnings'     => [],
        ];
        $report = array_merge($defaults, $report);

        return view('admin.import.report', ['report' => $report, 'batch_id' => $id]);
    }

    /**
     * Tunnel d'Importation - Création rapide de compte à la volée
     */
    public function suggestNextNumber(Request $request) {
        $type = $request->get('type');
        $original = $request->get('original');
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $suggestion = $original;

        try {
            if ($type === 'account') {
                // Essayer d'extraire la racine (ex: 411)
                $prefix = substr(preg_replace('/[^0-9]/', '', $original), 0, 3);
                if (empty($prefix)) $prefix = '411'; // Par défaut client

                $maxAccount = PlanComptable::where('company_id', $companyId)
                    ->where('numero_de_compte', 'LIKE', $prefix . '%')
                    ->max('numero_de_compte');

                if ($maxAccount) {
                    $suggestion = str_pad((int)$maxAccount + 1, strlen($maxAccount), '0', STR_PAD_LEFT);
                } else {
                    $targetLength = $user->company->account_digits ?? 8;
                    $suggestion = str_pad($prefix . '1', $targetLength, '0', STR_PAD_RIGHT);
                }
            } elseif ($type === 'tier') {
                $maxTier = PlanTiers::where('company_id', $companyId)->max('numero_de_tiers');
                if ($maxTier && preg_match('/^([^\d]*)(\d+)$/', $maxTier, $matches)) {
                    $suggestion = $matches[1] . str_pad((int)$matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT);
                } elseif ($maxTier) {
                    // S'il n'y a pas de pad reconnu
                    $suggestion = $maxTier . '1';
                } else {
                    $suggestion = 'T001';
                }
            } elseif ($type === 'journal') {
                $maxJournal = CodeJournal::where('company_id', $companyId)->max('code_journal');
                if ($maxJournal && preg_match('/^([^\d]*)(\d+)$/', $maxJournal, $matches)) {
                    $suggestion = $matches[1] . str_pad((int)$matches[2] + 1, strlen($matches[2]), '0', STR_PAD_LEFT);
                } else {
                    $suggestion = 'J01';
                }
            }
            return response()->json(['success' => true, 'suggestion' => $suggestion]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'suggestion' => $original]);
        }
    }

    /**
     * Tunnel d'Importation - Création rapide de compte à la volée
     */
    public function quickAccountCreate(Request $request)
    {
        $request->validate([
            'numero_compte' => 'required|string',
            'intitule' => 'required|string',
            'type_de_compte' => 'nullable|string'
        ]);

        try {
            $user = Auth::user();

            $exists = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
                ->where('numero_de_compte', $request->numero_compte)
                ->exists();

            if ($exists) {
                return response()->json(['success' => false, 'message' => 'Ce compte existe déjà.']);
            }

            $companyId = session('current_company_id', $user->company_id);
            $company = Company::find($companyId);
            $digits = $company->account_digits ?? 8;
            $numero = str_pad($request->numero_compte, $digits, '0', STR_PAD_RIGHT);
            if (strlen($numero) > $digits) {
                $numero = substr($numero, 0, $digits);
            }

            PlanComptable::create([
                'numero_de_compte' => $numero,
                'intitule' => strtoupper($request->intitule),
                'type_de_compte' => $request->type_de_compte ?? 'Bilan',
                'classe' => substr($numero, 0, 1),
                'user_id' => $user->id,
                'company_id' => $companyId,
                'adding_strategy' => 'manuel'
            ]);

            // Mettre à jour les lignes de l'import si un import_id et un original sont fournis
            if ($request->filled('import_id') && $request->filled('original_numero')) {
                $importId = $request->import_id;
                $original = $request->original_numero;
                $nouveau = $request->numero_compte;

                if ($original !== $nouveau) {
                    $import = ImportStaging::where('company_id', session('current_company_id', Auth::user()->company_id))->find($importId);
                    if ($import) {
                        $data = $import->raw_data;
                        $mapping = $import->mapping;
                        // On trouve la colonne "compte"
                        $colCompte = $mapping['compte'] ?? null;
                        if ($colCompte !== null) {
                            $updated = false;
                            foreach ($data as $index => &$row) {
                                if (isset($row[$colCompte]) && trim($row[$colCompte]) === $original) {
                                    $row[$colCompte] = $nouveau;
                                    $updated = true;
                                }
                            }
                            if ($updated) {
                                $import->raw_data = $data;
                                $import->save();
                            }
                        }
                    }
                }
            }

            return response()->json(['success' => true, 'message' => 'Compte créé avec succès.']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Tunnel d'Importation - Création rapide de Tiers
     */
    public function quickTierCreate(Request $request)
    {
        $request->validate([
            'numero_tiers' => 'required|string',
            'intitule' => 'required|string',
            'type_de_tiers' => 'nullable|string'
        ]);

        try {
            $user = Auth::user();

            $exists = PlanTiers::where('company_id', session('current_company_id', $user->company_id))
                ->where('numero_de_tiers', $request->numero_tiers)
                ->exists();

            if ($exists) {
                return response()->json(['success' => false, 'message' => 'Ce tiers existe déjà.']);
            }

            $typeTiers = $request->type_de_tiers ?? 'Client';
            // Utilisation des racines standards si non spécifié
            $compteGeneral = ($typeTiers === 'Fournisseur') ? '401100' : '411100';

            PlanTiers::create([
                'numero_de_tiers' => $request->numero_tiers,
                'intitule' => strtoupper($request->intitule),
                'type_de_tiers' => $typeTiers,
                'compte_general' => $compteGeneral,
                'numero_original' => $request->original_numero ?? null,
                'user_id' => $user->id,
                'company_id' => session('current_company_id', $user->company_id),
            ]);

            // Mettre à jour les lignes de l'import si un import_id et un original sont fournis
            if ($request->filled('import_id') && $request->filled('original_numero')) {
                $importId = $request->import_id;
                $original = $request->original_numero;
                $nouveau = $request->numero_tiers;

                if ($original !== $nouveau) {
                    $import = ImportStaging::where('company_id', session('current_company_id', Auth::user()->company_id))->find($importId);
                    if ($import) {
                        $data = $import->raw_data;
                        if (is_array($data)) {
                            $updated = false;
                            foreach ($data as &$row) {
                                // On cherche dans toute la ligne si une cellule correspond au numéro original
                                // car le mapping peut varier. C'est plus sûr.
                                foreach ($row as $k => $v) {
                                    if (trim((string)$v) === $original) {
                                        $row[$k] = $nouveau;
                                        $updated = true;
                                    }
                                }
                            }
                            if ($updated) {
                                $import->raw_data = $data;
                                $import->save();
                            }
                        }
                    }
                }
            }

            return response()->json(['success' => true, 'message' => 'Tiers créé avec succès.']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Tunnel d'Importation - Création rapide de Journal
     */
    public function quickJournalCreate(Request $request)
    {
        $request->validate([
            'code_journal' => 'required|string',
            'intitule' => 'required|string',
            'type_journal' => 'nullable|string'
        ]);

        try {
            $user = Auth::user();

            $exists = CodeJournal::where('company_id', session('current_company_id', $user->company_id))
                ->where('code_journal', $request->code_journal)
                ->exists();

            if ($exists) {
                return response()->json(['success' => false, 'message' => 'Ce journal existe déjà.']);
            }

            CodeJournal::create([
                'code_journal' => strtoupper($request->code_journal),
                'intitule' => strtoupper($request->intitule),
                'type' => $request->type_journal ?? 'Opérations diverses',
                'traitement_analytique' => 0,
                'poste_tresorerie' => 'Autre',
                'rapprochement_sur' => 'Manuel',
                'user_id' => $user->id,
                'company_id' => session('current_company_id', $user->company_id),
            ]);

            // Mettre à jour les lignes de l'import si un import_id et un original sont fournis
            if ($request->filled('import_id') && $request->filled('original_numero')) {
                $importId = $request->import_id;
                $original = $request->original_numero;
                $nouveau = strtoupper($request->code_journal);

                if ($original !== $nouveau) {
                    $import = ImportStaging::where('company_id', session('current_company_id', Auth::user()->company_id))->find($importId);
                    if ($import) {
                        $data = $import->raw_data;
                        $mapping = $import->mapping;
                        // On trouve la colonne "journal"
                        $colJournal = $mapping['journal'] ?? null;
                        if ($colJournal !== null) {
                            $updated = false;
                            foreach ($data as $index => &$row) {
                                if (isset($row[$colJournal]) && trim($row[$colJournal]) === $original) {
                                    $row[$colJournal] = $nouveau;
                                    $updated = true;
                                }
                            }
                            if ($updated) {
                                $import->raw_data = $data;
                                $import->save();
                            }
                        }
                    }
                }
            }

            return response()->json(['success' => true, 'message' => 'Journal créé avec succès.']);

        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Tunnel d'Importation - Annulation de l'import (Suppression du Staging)
     */
    public function cancelImport($id)
    {
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $import->delete();
            return redirect()->route('admin.import.hub')->with('success', 'Importation annulée avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de l\'annulation : ' . $e->getMessage());
        }
    }

    /**
     * Modification d'une ligne spécifique du staging
     */
    public function updateRow(Request $request, $id, $index)
    {
        Log::info("STAGING UPDATE ATTEMPT: ID=$id, Index=$index");
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $data = $import->raw_data;

            // L'index passé ici est l'index original dans le tableau $data
            if (!isset($data[$index])) {
                Log::warning("STAGING UPDATE: Index $index not found in raw_data");
                return response()->json(['success' => false, 'message' => "Ligne non trouvée (Index: $index)."], 404);
            }

            $newValues = $request->input('values');

            Log::info("STAGING UPDATE: Data received", [
                'target_index' => $index,
                'provided_values' => $newValues,
                'current_row' => $data[$index] ?? 'MISSING'
            ]);

            foreach ($newValues as $colIndex => $value) {
                // On met à jour la colonne si l'index est numérique (données brutes Excel)
                if (is_numeric($colIndex)) {
                    $data[$index][(int)$colIndex] = $value;
                } else {
                    // On garde la valeur sous sa clé textuelle (ex: "intitule", "numero_de_compte")
                    // pour forcer la surcharge (override) lors du re-processing du Staging
                    $data[$index][$colIndex] = $value;
                }
            }

            // Sauvegarde des données mises à jour
            $import->raw_data = $data;
            $import->save();

            Log::info("STAGING UPDATE: SUCCESS", [
                'saved_row' => $import->raw_data[$index] ?? 'ERROR'
            ]);

            return response()->json(['success' => true, 'message' => 'Ligne mise à jour avec succès.']);
        } catch (\Exception $e) {
            Log::error("STAGING UPDATE FAILED: " . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Suppression d'une ligne spécifique du staging
     */
    public function deleteRow($id, $index)
    {
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $data = $import->raw_data;

            if (!isset($data[$index])) {
                return response()->json(['success' => false, 'message' => 'Ligne non trouvée.'], 404);
            }

            // Supprimer la ligne par sa clé exacte
            unset($data[$index]);

            // Réindexer pour éviter les trous dans le JSON (optionnel mais propre pour des tableaux 0-indexed)
            $data = array_values($data);

            $import->update(['raw_data' => $data]);

            return response()->json(['success' => true, 'message' => 'Ligne supprimée de l\'import.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Ajout d'une nouvelle ligne au staging
     */
    public function addRow(Request $request, $id)
    {
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $data = $import->raw_data;

            $newValues = $request->input('values', []);

            // On s'assure que les clés sont numériques (correspondance colonnes brutes)
            $row = [];

            // On calcule l'index max du mapping pour initialiser une ligne vide cohérente
            $maxIdx = 0;
            foreach($import->mapping as $idx) {
                if(is_numeric($idx)) $maxIdx = max($maxIdx, (int)$idx);
            }

            // Initialiser la ligne avec des nulls
            $row = array_fill(0, $maxIdx + 1, null);

            // Remplir avec les valeurs reçues
            foreach($newValues as $colIdx => $val) {
                if (is_numeric($colIdx)) {
                    $row[(int)$colIdx] = $val;
                }
            }

            $data[] = $row;

            $import->update(['raw_data' => $data]);

            return response()->json(['success' => true, 'message' => 'Ligne ajoutée avec succès.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Suppression multiple de lignes de staging
     */
    public function deleteMultipleRows($id, Request $request)
    {
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $indices = $request->input('indices', []);

            if (empty($indices)) {
                return response()->json(['success' => false, 'message' => 'Aucune ligne sélectionnée.'], 400);
            }

            $data = $import->raw_data;

            // Trier les indices par ordre décroissant pour éviter les décalages lors de la suppression
            sort($indices);
            $indices = array_reverse($indices);

            foreach ($indices as $index) {
                if (isset($data[$index])) {
                    array_splice($data, $index, 1);
                }
            }

            $import->update(['raw_data' => $data]);

            return response()->json(['success' => true, 'message' => count($indices) . ' lignes supprimées de l\'import.']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Module d'Exportation - Hub principal
     */
    public function exportHub()
    {
        $user = Auth::user();
        return view('admin.config.export', compact('user'));
    }

    /**
     * Module d'Exportation - Traitement de la génération
     *
     * Formats : Excel (.xlsx), CSV (;) et Texte (.txt, tabulations). Les
     * colonnes reprennent celles de l'import : un fichier exporté se
     * réimporte tel quel. Pour les écritures, le format Texte est celui des
     * logiciels comptables (date JJMMAA, sans en-tête, N° plan analytique et
     * N° section, une ligne analytique sous chaque ligne ventilée).
     */
    public function exportProcess(Request $request)
    {
        $type = (string) $request->input('type');
        $format = (string) $request->input('format', 'excel');
        if ($format === 'sage') {
            $format = 'txt'; // ancienne valeur du format Texte
        }
        if (!in_array($type, ['plan_comptable', 'plan_tiers', 'journals', 'ecritures'], true)
            || !in_array($format, ['excel', 'csv', 'txt'], true)) {
            return redirect()->back()->with('error', "Type d'export ou format inconnu.");
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $enTetes = [];
        $lignes = [];
        $sansEnTete = false;
        $nom = [
            'plan_comptable' => 'plan_comptable', 'plan_tiers' => 'plan_tiers',
            'journals' => 'journaux', 'ecritures' => 'ecritures',
        ][$type];

        switch ($type) {
            case 'plan_comptable':
                $enTetes = ['Numéro de compte', 'Intitulé du compte'];
                foreach (PlanComptable::where('company_id', $companyId)->orderBy('numero_de_compte')->get() as $c) {
                    $lignes[] = [(string) $c->numero_de_compte, (string) $c->intitule];
                }
                break;

            case 'plan_tiers':
                $enTetes = ['N° tiers', 'Intitulé', 'Type', 'Compte général'];
                foreach (PlanTiers::with('compte')->where('company_id', $companyId)->orderBy('numero_de_tiers')->get() as $t) {
                    $lignes[] = [(string) $t->numero_de_tiers, (string) $t->intitule, (string) ($t->type_de_tiers ?? ''), (string) ($t->compte?->numero_de_compte ?? '')];
                }
                break;

            case 'journals':
                $enTetes = ['Code journal', 'Intitulé', 'Type', 'Compte de trésorerie'];
                foreach (CodeJournal::with('account')->where('company_id', $companyId)->orderBy('code_journal')->get() as $j) {
                    $lignes[] = [(string) $j->code_journal, (string) $j->intitule, (string) ($j->type ?? ''), (string) ($j->account?->numero_de_compte ?? '')];
                }
                break;

            case 'ecritures':
                $query = EcritureComptable::with(['planComptable', 'planTiers', 'codeJournal'])
                    ->where('company_id', $companyId);

                // Période : l'exercice en cours, ou les dates choisies.
                $exerciceId = session('current_exercice_id') ?: session('exercice_actif_id');
                $exercice = $exerciceId ? ExerciceComptable::where('company_id', $companyId)->find($exerciceId) : null;
                if ($request->input('periode') === 'custom') {
                    $du = $this->dateSaisie($request->input('date_debut'));
                    $au = $this->dateSaisie($request->input('date_fin'));
                    if (!$du || !$au || $du > $au) {
                        return redirect()->back()->with('error', 'Indiquez une période valide (du … au …, au format jj/mm/aaaa).');
                    }
                    $query->whereBetween('date', [$du, $au]);
                    $nom .= '_' . str_replace('-', '', $du) . '_' . str_replace('-', '', $au);
                } elseif ($exercice) {
                    $query->where('exercices_comptables_id', $exercice->id);
                    $nom .= '_' . Str::slug($exercice->intitule, '_');
                }

                if ($request->input('status', 'validated') === 'validated') {
                    $query->where('statut', 'approved');
                }
                if ($request->filled('journal') && $request->input('journal') !== 'all') {
                    $journal = CodeJournal::where('company_id', $companyId)->find($request->input('journal'));
                    if (!$journal) {
                        return redirect()->back()->with('error', "Ce journal n'appartient pas à l'entreprise.");
                    }
                    $query->where('code_journal_id', $journal->id);
                    $nom .= '_' . Str::slug($journal->code_journal, '_');
                }

                $ecritures = $query->orderBy('date')->orderBy('n_saisie')->orderBy('id')->get();
                $avecAnalytique = $request->boolean('analytique', $format === 'txt');
                $ventilations = $avecAnalytique
                    ? \App\Models\VentilationAnalytique::with('section.axe')->whereIn('ecriture_id', $ecritures->pluck('id'))->orderBy('id')->get()->groupBy('ecriture_id')
                    : collect();

                // Colonnes du format standard de l'import (A → K).
                $enTetes = ['Date', 'N° saisie', 'Journal', 'Référence', 'Compte', 'Libellé', 'Débit', 'Crédit', 'Tiers', 'N° plan analytique', 'N° section'];
                $sansEnTete = $format === 'txt';
                foreach ($ecritures as $e) {
                    $base = [
                        $e->date ? Carbon::parse($e->date) : null,
                        (string) ($e->n_saisie_user ?: $e->n_saisie),
                        (string) ($e->codeJournal?->code_journal ?? ''),
                        (string) ($e->reference_piece ?? ''),
                        (string) ($e->planComptable?->numero_de_compte ?? ''),
                        (string) ($e->description_operation ?? ''),
                    ];
                    $lignes[] = array_merge($base, [(float) $e->debit, (float) $e->credit, (string) ($e->planTiers?->numero_de_tiers ?? ''), $avecAnalytique ? '0' : '', '']);
                    foreach ($ventilations->get($e->id, collect()) as $v) {
                        $montant = (float) $v->montant;
                        $lignes[] = array_merge($base, [
                            (float) $e->debit > 0 ? $montant : 0.0,
                            (float) $e->debit > 0 ? 0.0 : $montant,
                            '',
                            (string) ($v->section?->axe?->code ?? ''),
                            (string) ($v->section?->code ?? ''),
                        ]);
                    }
                }
                break;
        }

        $nomFichier = 'export_' . $nom . '_' . date('Ymd_His');

        if ($format === 'excel') {
            return $this->exportExcel($enTetes, $lignes, $nomFichier . '.xlsx', $type === 'ecritures' ? 'Écritures' : 'Export');
        }

        $separateur = $format === 'txt' ? "\t" : ';';
        $texte = '';
        if (!$sansEnTete) {
            $texte .= implode($separateur, $enTetes) . "\r\n";
        }
        foreach ($lignes as $ligne) {
            $cellules = array_map(function ($v, $i) use ($format, $type) {
                if ($v instanceof Carbon) {
                    return $format === 'txt' ? $v->format('dmy') : $v->format('d/m/Y');
                }
                if (is_float($v)) {
                    return $this->montantTexte($v);
                }

                return str_replace(["\t", "\r", "\n", ';'], [' ', ' ', ' ', ','], (string) $v);
            }, $ligne, array_keys($ligne));
            $texte .= implode($separateur, $cellules) . "\r\n";
        }

        if ($format === 'txt') {
            // Fichier texte ANSI, comme les exports des logiciels comptables.
            $contenu = mb_convert_encoding($texte, 'Windows-1252', 'UTF-8');
            $typeMime = 'text/plain; charset=windows-1252';
            $nomFichier .= '.txt';
        } else {
            $contenu = "\xEF\xBB\xBF" . $texte; // BOM : Excel lit les accents
            $typeMime = 'text/csv; charset=UTF-8';
            $nomFichier .= '.csv';
        }

        return response($contenu, 200, [
            'Content-Type' => $typeMime,
            'Content-Disposition' => 'attachment; filename="' . $nomFichier . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Un vrai classeur .xlsx : en-tête en gras, dates et montants typés. */
    private function exportExcel(array $enTetes, array $lignes, string $nomFichier, string $titre)
    {
        $classeur = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $feuille = $classeur->getActiveSheet();
        $feuille->setTitle(mb_substr($titre, 0, 31));
        $feuille->fromArray($enTetes, null, 'A1');
        $derniere = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(max(1, count($enTetes)));
        $feuille->getStyle("A1:{$derniere}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $feuille->getStyle("A1:{$derniere}1")->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('1E40AF');

        foreach ($lignes as $i => $ligne) {
            $r = $i + 2;
            foreach (array_values($ligne) as $j => $v) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j + 1);
                if ($v instanceof Carbon) {
                    $feuille->setCellValue("$col$r", ExcelDate::PHPToExcel($v->copy()->startOfDay()));
                    $feuille->getStyle("$col$r")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                } elseif (is_float($v)) {
                    $feuille->setCellValue("$col$r", $v);
                    $feuille->getStyle("$col$r")->getNumberFormat()->setFormatCode('#,##0.##');
                } else {
                    // Texte explicite : les numéros de compte gardent leurs zéros.
                    $feuille->setCellValueExplicit("$col$r", (string) $v, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                }
            }
        }
        foreach (range(1, count($enTetes)) as $j) {
            $feuille->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j))->setAutoSize(true);
        }
        $feuille->freezePane('A2');

        $chemin = tempnam(sys_get_temp_dir(), 'cfx');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($classeur))->save($chemin);

        return response()->download($chemin, $nomFichier, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** 185609 → « 185609 », 12.5 → « 12,50 » (lu par l'import et par Excel). */
    private function montantTexte(float $montant): string
    {
        return floor($montant) == $montant ? number_format($montant, 0, '', '') : number_format($montant, 2, ',', '');
    }

    /** « 31/01/2026 », « 31012026 » ou « 2026-01-31 » → « 2026-01-31 ». */
    private function dateSaisie($valeur): ?string
    {
        $v = trim((string) $valeur);
        if (preg_match('/^(\d{2})\/?(\d{2})\/?(\d{4})$/', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return "$m[3]-$m[2]-$m[1]";
        }
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $v;
        }

        return null;
    }
    /**
     * Génère un numéro de saisie global séquentiel au format ECR_000000000001
     * (Copié de EcritureComptableController pour éviter les dépendances circulaires)
     */
    /**
     * Uniformisation automatique des comptes (Standardisation)
     */
    public function standardizeImportAccounts($id)
    {
        $import = $this->importDeLEntreprise($id);
        $user = Auth::user();
        $accountDigits = $user->company->account_digits ?? 8;

        $mapping = $import->mapping;
        $rawData = $import->raw_data;
        $modified = false;

        // On identifie les colonnes de comptes selon le type
        $accountCols = [];
        if ($import->type == 'initial') {
            $accountCols = [$mapping['numero_de_compte'] ?? null];
        } elseif ($import->type == 'tiers') {
            $accountCols = [$mapping['compte_general'] ?? null];
        } elseif ($import->type == 'journals') {
            $accountCols = [$mapping['compte_de_tresorerie'] ?? null];
        } elseif ($import->type == 'courant') {
            $accountCols = [$mapping['compte'] ?? null];
        }

        $accountCols = array_filter($accountCols, fn($c) => $c !== null && $c !== "" && $c !== "AUTO");

        if (empty($accountCols)) {
            return response()->json(['success' => false, 'message' => 'Aucune colonne de compte à uniformiser trouvée.']);
        }

        $existingAccounts = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
            ->pluck('numero_de_compte')
            ->toArray();

        foreach ($rawData as $idx => &$row) {
            if ($idx <= ($mapping['_header_index'] ?? 0)) continue;

            foreach ($accountCols as $col) {
                $val = trim($row[$col] ?? '');
                if (empty($val)) continue;

                // 1. Padding avec zéros
                if (is_numeric($val) && strlen($val) < $accountDigits) {
                    $newVal = str_pad($val, $accountDigits, '0', STR_PAD_RIGHT);
                    $row[$col] = $newVal;
                    $modified = true;
                    $val = $newVal;
                }

                // 2. Matching intelligent si le compte n'existe pas
                if (!in_array($val, $existingAccounts)) {
                    for ($len = strlen($val) - 1; $len >= 2; $len--) {
                        $search = substr($val, 0, $len);
                        $match = PlanComptable::where('company_id', session('current_company_id', $user->company_id))
                            ->where('numero_de_compte', 'LIKE', $search . '%')
                            ->orderBy('numero_de_compte')
                            ->first();

                        if ($match) {
                            $row[$col] = $match->numero_de_compte;
                            $modified = true;
                            break;
                        }
                    }
                }
            }
        }

        if ($modified) {
            $import->update(['raw_data' => $rawData]);
            return response()->json(['success' => true, 'message' => 'Uniformisation terminée avec succès.']);
        }

        return response()->json(['success' => true, 'message' => 'Aucun compte n\'a eu besoin d\'être uniformisé.']);
    }

    // Publique pour que le déversement de Selflow retrouve ses lignes avec la
    // règle même de l'import, et non avec une copie qui avait déjà divergé.
    public function standardizeAccountNumber($number, $digits)
    {
        $number = trim($number ?? '');
        if (empty($number)) {
            return $number;
        }

        // Si le numéro contient du texte (ex: "Associés 1401000"), on extrait uniquement les chiffres
        if (!is_numeric($number)) {
            if (preg_match('/\d+/', $number, $matches)) {
                $number = $matches[0];
            } else {
                return $number; // On laisse tel quel si vraiment pas de chiffres
            }
        }

        if (strlen($number) < $digits) {
            return str_pad($number, $digits, '0', STR_PAD_RIGHT);
        } elseif (strlen($number) > $digits) {
            return substr($number, 0, $digits);
        }

        return $number;
    }

    /**
     * Standardise un code journal sur la longueur configurée
     */
    // Publique pour que le déversement de Selflow retrouve ses lignes avec la
    // règle même de l'import, et non avec une copie qui avait déjà divergé.
    public function standardizeJournalCode($code, $digits)
    {
        $code = strtoupper(trim($code ?? ''));
        if (empty($code)) {
            return $code;
        }

        // Cas Alphanumérique : "BQ1" -> "BQ01"
        // On isole la partie alphabétique et la partie numérique
        if (preg_match('/^([A-Z]+)(\d+)$/i', $code, $matches)) {
            $prefix = $matches[1];
            $number = $matches[2];
            $totalLen = strlen($prefix) + strlen($number);
            if ($totalLen >= $digits) {
                // Le code est déjà à la bonne longueur ou trop long : on tronque si nécessaire
                if ($totalLen > $digits) {
                    $maxPrefixLen = max(1, $digits - strlen($number));
                    $prefix = substr($prefix, 0, $maxPrefixLen);
                }
                return $prefix . $number;
            }
            $availableSpace = max(1, $digits - strlen($prefix));
            // On complète avec des zéros à GAUCHE du numéro
            return $prefix . str_pad($number, $availableSpace, '0', STR_PAD_LEFT);
        }

        // Cas Purement Alphabétique (ex: BQ, CAIS, VEN)
        // Si le code est plus court que $digits, on complète avec "01" ou "001" etc.
        if (strlen($code) < $digits) {
            $numPart = str_pad('1', $digits - strlen($code), '0', STR_PAD_LEFT);
            return $code . $numPart;
        }

        // Code trop long : on tronque
        if (strlen($code) > $digits) {
            return substr($code, 0, $digits);
        }

        return $code;
    }

    private function normalizeReferenceForGrouping($ref)
    {
        $ref = trim($ref ?? '');
        if ($ref === '' || strtoupper($ref) === 'IMPORT') {
            return '';
        }

        // Standardisation de base : minuscules, suppression des espaces et de la ponctuation
        $normalized = mb_strtolower($ref);
        $normalized = preg_replace('/[^a-z0-9]/', '', $normalized);

        // Harmonisation des écritures récurrentes (paies, licenciements, provisions)
        if (str_starts_with($normalized, 'constpaie')) {
            return 'constpaie';
        }
        if (str_starts_with($normalized, 'constlicenci')) {
            return 'constlicenci';
        }
        if (str_starts_with($normalized, 'constprov')) {
            return 'constprov';
        }
        if (str_starts_with($normalized, 'constamort')) {
            return 'constamort';
        }

        return $normalized;
    }

    private function generateGlobalSaisieNumber($companyId)
    {
        return \App\Services\NumerotationSaisie::global($companyId);
    }

    private function generateRanSaisieNumber($companyId)
    {
        $company = \App\Models\Company::find($companyId);
        $targetLength = $company->journal_code_digits ?? 4; 
        
        $lastRealSaisie = \App\Models\EcritureComptable::where('company_id', $companyId)
            ->where('n_saisie', 'like', 'RAN%')
            ->get(['n_saisie'])
            ->map(function($e) {
                return (int) substr($e->n_saisie, 3);
            })
            ->max() ?? 0;
            
        $next = $lastRealSaisie + 1;
        $numLength = max(1, $targetLength - 3);
        
        return 'RAN' . str_pad($next, $numLength, '0', STR_PAD_LEFT);
    }

    /**
     * Gestion des Postes de Trésorerie (Admin)
     */
    public function tresoreriePosts()
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $mainCompany = Company::findOrFail($companyId);

        $postesTresorerie = \App\Models\CompteTresorerie::where('company_id', $companyId)
            ->with('category')
            ->orderBy('name')
            ->get();

        $tftRequired = [
            'I. Flux de trésorerie des activités opérationnelles',
            'II. Flux de trésorerie des activités d\'investissement',
            'III. Flux de trésorerie des activités de financement',
        ];

        $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
            ->whereIn('name', $tftRequired)
            ->orderBy('name')
            ->get();

        // Auto-réparation pour les entreprises existantes
        if ($categories->count() < 3) {
            foreach ($tftRequired as $catName) {
                \App\Models\TreasuryCategory::firstOrCreate([
                    'company_id' => $companyId,
                    'name' => $catName
                ]);
            }
            // Re-fetch après création
            $categories = \App\Models\TreasuryCategory::where('company_id', $companyId)
                ->whereIn('name', $tftRequired)
                ->orderBy('name')
                ->get();
        }

        return view('admin.config.tresorerie_posts', compact('postesTresorerie', 'mainCompany', 'categories'));
    }

    /**
     * Enregistrer un nouveau poste de trésorerie
     */
    public function storeTresoreriePost(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:treasury_categories,id',
            'syscohada_line_id' => 'nullable|string|max:50',
        ]);

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $exists = \App\Models\CompteTresorerie::where('company_id', $companyId)
            ->where('name', $request->name)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Le poste de trésorerie '{$request->name}' existe déjà.");
        }

        \App\Models\CompteTresorerie::create([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'syscohada_line_id' => $request->syscohada_line_id ?? null,
            'company_id' => $companyId,
            'solde_initial' => 0,
            'solde_actuel' => 0,
        ]);

        return redirect()->route('admin.config.tresorerie_posts')->with('success', 'Poste de trésorerie ajouté avec succès.');
    }

    /**
     * Mettre à jour un poste de trésorerie
     */
    public function updateTresoreriePost(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:treasury_categories,id',
            'syscohada_line_id' => 'nullable|string|max:50',
        ]);

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $poste = \App\Models\CompteTresorerie::where('company_id', $companyId)->findOrFail($id);

        $exists = \App\Models\CompteTresorerie::where('company_id', $companyId)
            ->where('name', $request->name)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return redirect()->back()->with('error', "Un autre poste de trésorerie porte déjà le nom '{$request->name}'.");
        }

        $poste->update([
            'name' => $request->name,
            'category_id' => $request->category_id,
            'syscohada_line_id' => $request->syscohada_line_id ?? null,
        ]);

        return redirect()->route('admin.config.tresorerie_posts')->with('success', 'Poste de trésorerie mis à jour avec succès.');
    }

    /**
     * Supprimer un poste de trésorerie
     */
    public function deleteTresoreriePost($id)
    {
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);
            $poste = \App\Models\CompteTresorerie::where('company_id', $companyId)->findOrFail($id);

            // Vérifier s'il y a des mouvements ou des écritures liés
            if ($poste->mouvements()->count() > 0 || $poste->ecritures()->count() > 0) {
                return redirect()->back()->with('error', 'Impossible de supprimer ce poste car il contient des mouvements ou des écritures comptables.');
            }

            $poste->delete();
            return redirect()->route('admin.config.tresorerie_posts')->with('success', 'Poste de trésorerie supprimé avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la suppression : ' . $e->getMessage());
        }
    }

    /**
     * Helper pour obtenir les lignes validées sans charger la vue complète (pour export et suppression en masse)
     */
    private function getValidatedRows($import)
    {
        // On récupère temporairement le contrôleur pour appeler la logique (ou on la duplique/isole)
        // Étant donné la taille du fichier, je vais extraire la logique de importStaging() plus tard.
        // Pour l'instant on va simuler l'appel à importStaging mais capturer les données.

        // ATTENTION: importStaging() retourne une vue. On va injecter un flag pour qu'il retourne les données.
        // Ou plus simplement, on va copier la logique vitale ici.

        // Je vais implémenter une version qui ne dépend pas de la vue.
        return $this->importStaging($import->id, true); // On ajoute un paramètre 'return_data'
    }

    /**
     * Exportation des erreurs en Excel
     */
    public function exportErrors($id)
    {
        $import = $this->importDeLEntreprise($id);
        $data = $this->importStaging($import->id, true);
        $rowsWithStatus = $data['rowsWithStatus'] ?? [];

        $errorRows = array_filter($rowsWithStatus, fn($r) => ($r['status'] ?? '') === 'error');

        if (empty($errorRows)) {
            return back()->with('error', "Aucune ligne en erreur à exporter.");
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $headers = ['Index', 'N° Saisie', 'Date', 'Journal', 'Référence', 'Compte', 'Tiers', 'Libellé', 'Débit', 'Crédit', 'Erreurs'];
        $sheet->fromArray($headers, NULL, 'A1');

        $rowNum = 2;
        foreach ($errorRows as $r) {
            $rowData = $r['data'];
            $sheet->setCellValue('A'.$rowNum, $r['index']);
            $sheet->setCellValue('B'.$rowNum, $rowData['n_saisie'] ?? '');
            $sheet->setCellValue('C'.$rowNum, $rowData['jour'] ?? '');
            $sheet->setCellValue('D'.$rowNum, $rowData['journal'] ?? '');
            $sheet->setCellValue('E'.$rowNum, $rowData['reference'] ?? '');
            $sheet->setCellValue('F'.$rowNum, $rowData['compte'] ?? '');
            $sheet->setCellValue('G'.$rowNum, $rowData['tiers'] ?? '');
            $sheet->setCellValue('H'.$rowNum, $rowData['libelle'] ?? '');
            $sheet->setCellValue('I'.$rowNum, $r['debit'] ?? 0);
            $sheet->setCellValue('J'.$rowNum, $r['credit'] ?? 0);
            $sheet->setCellValue('K'.$rowNum, implode(' | ', $r['errors'] ?? []));
            $rowNum++;
        }

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'erreurs_import_' . $id . '.xlsx';
        $tempPath = storage_path('app/' . $fileName);
        $writer->save($tempPath);

        return response()->download($tempPath)->deleteFileAfterSend(true);
    }


    /**
     * Exportation des existants (Règle 1 — déjà présents en base) en Excel
     */
    public function exportExisting($id)
    {
        $import = $this->importDeLEntreprise($id);
        $data   = $this->importStaging($import->id, true);
        $rowsWithStatus = $data['rowsWithStatus'] ?? [];

        // On ne garde que les lignes de statut 'duplicate' (Règle 1 : déjà en BD)
        $existingRows = array_filter($rowsWithStatus, fn($r) => ($r['status'] ?? '') === 'duplicate');

        if (empty($existingRows)) {
            return back()->with('error', "Aucune ligne existante à exporter.");
        }

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Existants');

        // Colonnes selon le type d'import
        $type = $import->type;

        if ($type === 'initial') {
            // Plan Comptable
            $headers = ['Ligne', 'N° Original', 'N° Standardisé', 'Intitulé / Libellé', 'Information'];
            $sheet->fromArray($headers, NULL, 'A1');
            $rowNum = 2;
            foreach ($existingRows as $r) {
                $d = $r['data'];
                $sheet->setCellValue('A'.$rowNum, $r['index']);
                $sheet->setCellValue('B'.$rowNum, $d['numero_original'] ?? '');
                $sheet->setCellValue('C'.$rowNum, $d['numero_de_compte'] ?? '');
                $sheet->setCellValue('D'.$rowNum, $d['intitule'] ?? '');
                $sheet->setCellValue('E'.$rowNum, $d['info'] ?? 'Déjà présent en base de données.');
                $rowNum++;
            }
        } elseif ($type === 'tiers') {
            // Plan Tiers
            $headers = ['Ligne', 'N° Original', 'N° Standardisé', 'Intitulé / Nom', 'Type de Tiers', 'Compte Général', 'Information'];
            $sheet->fromArray($headers, NULL, 'A1');
            $rowNum = 2;
            foreach ($existingRows as $r) {
                $d = $r['data'];
                $sheet->setCellValue('A'.$rowNum, $r['index']);
                $sheet->setCellValue('B'.$rowNum, $d['numero_original'] ?? '');
                $sheet->setCellValue('C'.$rowNum, $d['numero_de_tiers'] ?? '');
                $sheet->setCellValue('D'.$rowNum, $d['intitule'] ?? '');
                $sheet->setCellValue('E'.$rowNum, $d['type_de_tiers'] ?? '');
                $sheet->setCellValue('F'.$rowNum, $d['compte_general_raw'] ?? '');
                $sheet->setCellValue('G'.$rowNum, $d['info'] ?? 'Déjà présent en base de données.');
                $rowNum++;
            }
        } elseif ($type === 'journals') {
            // Codes Journaux
            $headers = ['Ligne', 'Code Original', 'Code Standardisé', 'Intitulé', 'Type', 'Compte Trésorerie', 'Information'];
            $sheet->fromArray($headers, NULL, 'A1');
            $rowNum = 2;
            foreach ($existingRows as $r) {
                $d = $r['data'];
                $sheet->setCellValue('A'.$rowNum, $r['index']);
                $sheet->setCellValue('B'.$rowNum, $d['numero_original'] ?? '');
                $sheet->setCellValue('C'.$rowNum, $d['code_journal'] ?? '');
                $sheet->setCellValue('D'.$rowNum, $d['intitule'] ?? '');
                $sheet->setCellValue('E'.$rowNum, $d['type'] ?? '');
                $sheet->setCellValue('F'.$rowNum, $d['compte_de_tresorerie_raw'] ?? ($d['compte_de_tresorerie'] ?? ''));
                $sheet->setCellValue('G'.$rowNum, $d['info'] ?? 'Déjà présent en base de données.');
                $rowNum++;
            }
        } else {
            // Fallback générique
            $headers = ['Ligne', 'N° Original', 'Libellé', 'Information'];
            $sheet->fromArray($headers, NULL, 'A1');
            $rowNum = 2;
            foreach ($existingRows as $r) {
                $d = $r['data'];
                $sheet->setCellValue('A'.$rowNum, $r['index']);
                $sheet->setCellValue('B'.$rowNum, $d['numero_original'] ?? '');
                $sheet->setCellValue('C'.$rowNum, $d['intitule'] ?? $d['libelle'] ?? '');
                $sheet->setCellValue('D'.$rowNum, $d['info'] ?? 'Déjà présent en base de données.');
                $rowNum++;
            }
        }

        // Style en-tête : fond bleu-gris, texte blanc, gras
        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill'      => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                            'startColor' => ['argb' => 'FF4A6FA5']],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER],
        ];
        $lastCol = $sheet->getHighestColumn();
        $sheet->getStyle('A1:'.$lastCol.'1')->applyFromArray($headerStyle);

        // Auto-largeur colonnes
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer   = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $fileName = 'existants_import_' . $id . '.xlsx';
        $tempPath = storage_path('app/' . $fileName);
        $writer->save($tempPath);

        return response()->download($tempPath)->deleteFileAfterSend(true);
    }

    /**
     * Suppression de TOUTES les erreurs du staging
     */
    public function bulkDeleteErrors($id)
    {
        // Import d'un autre dossier : 404, pas une erreur serveur.
        $import = $this->importDeLEntreprise($id);
        try {
            $data = $this->importStaging($import->id, true);
            $rowsWithStatus = $data['rowsWithStatus'] ?? [];

            $indicesToDelete = [];
            foreach ($rowsWithStatus as $r) {
                if (($r['status'] ?? '') === 'error') {
                    $indicesToDelete[] = $r['index'];
                }
            }

            if (empty($indicesToDelete)) {
                return response()->json(['success' => false, 'message' => "Aucune erreur à supprimer."]);
            }

            $rawData = $import->raw_data;
            rsort($indicesToDelete);

            foreach ($indicesToDelete as $index) {
                array_splice($rawData, (int)$index, 1);
            }

            $import->update(['raw_data' => $rawData]);

            return response()->json(['success' => true, 'message' => count($indicesToDelete) . " erreur(s) supprimée(s)."]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
