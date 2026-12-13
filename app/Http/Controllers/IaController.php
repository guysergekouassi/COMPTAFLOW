<?php

namespace App\Http\Controllers;

use App\Services\IA\ConfigurationIa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use App\Models\IaMapping;
use App\Models\IaLog;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\Company;

class IaController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $stats = [
            'total' => IaLog::where('company_id', $companyId)->count(),
            'success' => IaLog::where('company_id', $companyId)->where('status', 'success')->count(),
            'error' => IaLog::where('company_id', $companyId)->where('status', 'error')->count(),
            'corrected' => IaLog::where('company_id', $companyId)->where('status', 'corrected')->count(),
            'avg_tokens' => IaLog::where('company_id', $companyId)
                ->where('status', 'success')
                ->selectRaw('AVG(prompt_tokens + response_tokens) as avg')
                ->first()->avg ?? 0,
        ];

        $recentLogs = IaLog::where('company_id', $companyId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit(50)
            ->get();

        return view('admin.ia.dashboard', compact('stats', 'recentLogs'));
    }

    /**
     * Traite une facture scannée via Vertex AI Gemini Vision.
     */
    public function traiterFacture(Request $request)
    {
        // 0. Augmentation des ressources pour PHP
        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            \Illuminate\Support\Facades\Log::info("Début ia-traitement", [
                'user' => $user->email,
                'company_id' => $companyId
            ]);


            // Validation stricte du fichier
            $request->validate([
                'facture' => 'required|file|mimes:jpeg,jpg,png,pdf|max:10240',
            ]);

            $image = $request->file('facture');
            $image_hash = md5_file($image->getPathname()) . '_' . $image->getSize();
            $cache_key = "ia_analysis_{$companyId}_{$image_hash}";

            \Illuminate\Support\Facades\Log::info("Fichier reçu et validé", [
                'name' => $image->getClientOriginalName(),
                'size' => $image->getSize(),
                'hash' => $image_hash
            ]);


            // 1. Préparation de l'image / PDF
            $raw_image_data = file_get_contents($image->getPathname());
            $extension = strtolower($image->getClientOriginalExtension());
            
            if ($extension === 'pdf') {
                $image_data = base64_encode($raw_image_data);
                $mime_type = "application/pdf";
            } else {
                \Illuminate\Support\Facades\Log::info("Compression d'image...");
                $compressed_image = $this->compressImage($image->getPathname());
                $image_data = base64_encode($compressed_image);
                $mime_type = "image/jpeg";
            }

            \Illuminate\Support\Facades\Log::info("Encodage Base64 OK", [
                'mime' => $mime_type,
                'data_length' => strlen($image_data)
            ]);


            // 2. Contexte métier et consignes (plateforme + entreprise) pour l'usage demandé
            $usage = $request->input('usage') === 'scan_lot' ? 'scan_lot' : 'scan';
            $planComptableContext = $this->buildPlanComptableContext($companyId);
            $tiersContext = $this->buildTiersContext($companyId);
            $mappingsContext = $this->buildMappingsContext($companyId);
            $journauxContext = $this->buildJournauxContext($companyId);
            $companyName = Company::whereKey($companyId)->value('company_name') ?: 'Mon Entreprise';
            $journalCode = (string) $request->input('journal_code', '');
            $prompt = $this->buildPrompt($planComptableContext, $tiersContext, $mappingsContext, $journauxContext, $companyName, $journalCode, $usage);
            $consignes = trim(app(\App\Services\IA\ConfigurationIa::class)->instructions($companyId, $usage));

            // 3. Appel au modèle configuré pour l'entreprise (lecture directe du document)
            try {
                $extraction = app(\App\Services\IA\AgentComptable::class)->extraireJson(
                    $companyId, $user, $usage, $consignes, $prompt,
                    [['mime' => $mime_type, 'base64' => $image_data, 'nom' => $image->getClientOriginalName()]]
                );
            } catch (\App\Services\IA\ErreurIa $e) {
                return response()->json($e->versTableau(), $e->statutHttp());
            }
            $data = $extraction['donnees'];
            $iaLogId = $extraction['ia_log_id'] ?? null;

            if (($data['statut_lecture'] ?? null) === 'illisible') {
                return response()->json([
                    'success' => false,
                    'error_type' => 'document_unreadable',
                    'error' => $data['analyse'] ?? "Le document est illisible. Importez un scan plus net ou le PDF original.",
                ], 422);
            }

            if (($data['est_facture'] ?? true) === false) {
                return response()->json([
                    'success' => false,
                    'error_type' => 'not_invoice',
                    'error' => $data['explication_rejet'] ?? "Ce document ne semble pas être une facture. Aucune écriture ne sera créée.",
                ], 422);
            }

            // Refuser dès l'analyse toute facture datée hors de l'exercice courant.
            if (!empty($data['date'])) {
                try {
                    $invoiceDate = \Carbon\Carbon::parse($data['date'])->startOfDay();
                } catch (\Throwable $dateError) {
                    return response()->json([
                        'success' => false,
                        'error_type' => 'document_unreadable',
                        'error' => "La date de la facture n'a pas pu être lue correctement. Vérifiez le document avant de continuer.",
                    ], 422);
                }

                $exerciseQuery = \App\Models\ExerciceComptable::where('company_id', $companyId);
                $exerciseContextId = session('current_exercice_id');
                $exercise = $exerciseContextId
                    ? (clone $exerciseQuery)->whereKey($exerciseContextId)->first()
                    : (clone $exerciseQuery)->where('is_active', true)->first();

                if (!$exercise) {
                    $exercise = (clone $exerciseQuery)->where('cloturer', false)->orderByDesc('date_debut')->first();
                }

                if (!$exercise) {
                    return response()->json([
                        'success' => false,
                        'error_type' => 'exercise_missing',
                        'error' => "Aucun exercice comptable ouvert n'est sélectionné. Sélectionnez un exercice avant de scanner cette facture.",
                    ], 422);
                }

                $exerciseStart = \Carbon\Carbon::parse($exercise->date_debut)->startOfDay();
                $exerciseEnd = \Carbon\Carbon::parse($exercise->date_fin)->endOfDay();
                if ($invoiceDate->lt($exerciseStart) || $invoiceDate->gt($exerciseEnd)) {
                    return response()->json([
                        'success' => false,
                        'error_type' => 'exercise_mismatch',
                        'error' => "La facture est datée du ".$invoiceDate->format('d/m/Y').", hors de l'exercice ".$exercise->intitule." (".$exerciseStart->format('d/m/Y')." au ".$exerciseEnd->format('d/m/Y')."). Aucune écriture ne sera enregistrée. Changez l'exercice comptable dans le sélecteur, puis relancez le scan.",
                        'invoice_date' => $invoiceDate->toDateString(),
                        'exercise_id' => $exercise->id,
                    ], 422);
                }
            }

            Cache::put($cache_key, $data, 3600);

            return response()->json([
                'success' => true,
                'data' => $data,
                'ia_log_id' => $iaLogId,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['error' => 'Fichier invalide : ' . implode(', ', $e->errors()['facture'] ?? [])], 422);
        } catch (\Throwable $e) {
            // Log de l'erreur fatale pour le diagnostic serveur
            \Illuminate\Support\Facades\Log::error("IA Controller Error 500: " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            // Ne jamais exposer chemins, lignes, trace ou détails internes dans la réponse HTTP.
            return response()->json([
                'success' => false,
                'error' => "Le service d'analyse des factures est momentanément indisponible. Veuillez réessayer dans quelques instants ou contacter le support technique DC-KNOWING.",
            ], 500);
        }

    }

    /**
     * Test de connectivité Vertex AI
     */
    public function testVertexAiConnection()
    {
        $test = \App\Services\VertexAiService::testConnection();
        $config = \App\Services\VertexAiService::getConfig();
        $credsPath = env('GOOGLE_APPLICATION_CREDENTIALS');
        $fallbackExists = file_exists(base_path('credentials.json'));
        
        $env = [
            'php_version' => PHP_VERSION,
            'extensions' => [
                'gd' => extension_loaded('gd'),
                'curl' => extension_loaded('curl'),
                'fileinfo' => extension_loaded('fileinfo'),
            ],
            'google_creds_env' => $credsPath,
            'google_creds_env_exists' => $credsPath ? file_exists(base_path($credsPath)) : false,
            'google_creds_fallback_exists' => $fallbackExists,
        ];



        return response()->json([
            'status' => $test['status'],
            'vertex_test' => $test,
            'config' => $config,
            'env' => $env
        ]);
    }


    /**
     * Enregistre les corrections apportées par l'utilisateur (apprentissage).
     */
    public function enregistrerCorrection(Request $request)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $request->validate([
            'tiers_nom' => 'required|string|max:255',
            'compte_numero' => 'required|string|max:20',
            'compte_libelle' => 'nullable|string|max:255',
            'ia_log_id' => 'nullable|integer|exists:ia_logs,id',
        ]);

        // Enregistrement du mapping pour apprentissage futur
        IaMapping::findOrCreateForTiers(
            $companyId,
            $request->tiers_nom,
            $request->compte_numero,
            $request->compte_libelle
        );

        // Mise à jour du log si fourni
        if ($request->ia_log_id) {
            IaLog::where('id', $request->ia_log_id)
                ->where('company_id', $companyId)
                ->update(['status' => 'corrected']);
        }

        return response()->json(['success' => true, 'message' => 'Correction enregistrée. L\'IA apprendra de cette correction.']);
    }

    /**
     * Construit le contexte du Plan Comptable pour le prompt.
     * Limite aux comptes de niveau 4+ pour éviter la surcharge.
     */
    /** Lignes corrigées par le comptable sur une analyse consignée (taux de précision). */
    public function enregistrerLignesCorrigees(Request $request, int $usage)
    {
        $data = $request->validate([
            'lignes_corrigees' => 'required|integer|min:0|max:10000',
            'lignes_proposees' => 'nullable|integer|min:0|max:10000',
        ]);
        $companyId = (int) ConfigurationIa::entrepriseCourante();

        if (!ConfigurationIa::enregistrerCorrections($companyId, $usage, (int) $data['lignes_corrigees'], isset($data['lignes_proposees']) ? (int) $data['lignes_proposees'] : null)) {
            return response()->json(['success' => false, 'error' => 'Analyse IA introuvable.'], 404);
        }

        return response()->json(['success' => true]);
    }

    private function buildPlanComptableContext(int $companyId): string
    {
        // On récupère en priorité les comptes de charges (6), tiers (4) et immo (2)
        $comptes = PlanComptable::where('company_id', $companyId)
            ->where(function($query) {
                $query->where('numero_de_compte', 'LIKE', '6%')
                      ->orWhere('numero_de_compte', 'LIKE', '4%')
                      ->orWhere('numero_de_compte', 'LIKE', '2%')
                      ->orWhere('numero_de_compte', 'LIKE', '5%')
                      ->orWhere('numero_de_compte', 'LIKE', '7%');
            })
            ->whereRaw('LENGTH(numero_de_compte) >= 4')
            ->orderBy('numero_de_compte')
            ->limit(300) // Réduit de 1000 à 300 pour la vitesse et éviter la troncature
            ->get(['numero_de_compte', 'intitule']);

        if ($comptes->isEmpty()) {
            return "Plan comptable non disponible. Utiliser les comptes SYSCOHADA standard.";
        }

        $lines = $comptes->map(fn($c) => "COMPTE : {$c->numero_de_compte} - CATEGORIE : {$c->intitule}")->join("\n");
        return "PLAN COMPTABLE DE L'ENTREPRISE (Note: 'FR.' dans un libellé de compte général type '200000' ne signifie PAS forcément un compte fournisseur, vérifiez toujours le premier chiffre: 6=Charge, 4=Tiers) :\n{$lines}";
    }

    /**
     * Construit le contexte des Tiers pour le prompt.
     */
    private function buildTiersContext(int $companyId): string
    {
        $tiers = PlanTiers::where('company_id', $companyId)
            ->orderBy('numero_de_tiers')
            ->limit(500)
            ->get(['intitule', 'type_de_tiers', 'numero_de_tiers']);

        if ($tiers->isEmpty()) {
            return "Aucun tiers enregistré.";
        }

        $lines = $tiers->map(function ($t) {
            return "- {$t->intitule} [{$t->type_de_tiers}] (Compte: {$t->numero_de_tiers})";
        })->join("\n");

        return "TIERS EXISTANTS DANS LE SYSTÈME :\n{$lines}\n\nSi le tiers de la facture correspond à l'un de ces noms, utilise le nom exact.";
    }

    /**
     * Construit les hints de mapping appris pour le prompt.
     */
    private function buildMappingsContext(int $companyId): string
    {
        $mappings = IaMapping::where('company_id', $companyId)
            ->orderByDesc('utilisations')
            ->limit(50)
            ->get();

        if ($mappings->isEmpty()) {
            return '';
        }

        $lines = $mappings->map(fn($m) => "- Fournisseur '{$m->tiers_nom}' → Compte {$m->compte_numero} ({$m->compte_libelle})")->join("\n");
        return "ASSOCIATIONS APPRISES (priorité haute) :\n{$lines}";
    }

    private function buildJournauxContext(int $companyId): string
    {
        $journaux = \App\Models\CodeJournal::where('company_id', $companyId)->orderBy('code_journal')->get(['code_journal', 'intitule', 'type']);

        return $journaux->isEmpty() ? '' : "JOURNAUX DU DOSSIER :\n" . $journaux->map(fn ($j) => "- {$j->code_journal} : {$j->intitule}" . ($j->type ? " ({$j->type})" : ''))->join("\n");
    }

    private function buildPrompt(string $planComptable, string $tiers, string $mappings, string $journaux, string $companyName, string $journalCode, string $usage): string
    {
        $journal = $journalCode !== ''
            ? "Le journal de saisie choisi est \"{$journalCode}\" : ne le change pas."
            : "Choisis le journal d'achats ou de ventes adapté parmi les journaux du dossier.";

        return <<<PROMPT
Tu es un expert-comptable SYSCOHADA pour "{$companyName}". Analyse le document joint (facture, PDF ou image).

RÈGLES :
- Une ligne d'écriture par opération réelle du document, libellés littéraux.
- Comptes : uniquement ceux du plan comptable du dossier ci-dessous ; la ligne fournisseur/client utilise le compte collectif (401…/411…) et le nom exact du tiers.
- L'écriture doit être équilibrée (débit = crédit), TVA récupérable sur 445… le cas échéant.
- {$journal}
- PAIEMENT : regarde si la facture montre qu'elle est déjà payée (mention « payé », « acquitté », « réglé », ticket de caisse, cachet de paiement, mode de règlement espèces / chèque / virement / mobile money avec montant versé, reste à payer nul). Si oui, renseigne "paiement" avec "paye": true, le mode, la date et le montant ; sinon "paye": false. N'invente jamais un paiement.
- Réponds UNIQUEMENT par un objet JSON, sans Markdown.

{$planComptable}

{$tiers}

{$journaux}

{$mappings}

SCHÉMA JSON ATTENDU :
{
  "est_facture": true,
  "statut_lecture": "lisible",
  "tiers": "Nom exact",
  "type_tiers": "FOURNISSEUR",
  "date": "AAAA-MM-JJ",
  "reference": "FACT N° 000",
  "montant_ht": 0,
  "montant_tva": 0,
  "montant_ttc": 0,
  "devise": "XOF",
  "journal": "code du journal",
  "ecriture": [
    {"compte": "601100", "intitule": "FACT N° 000/Libellé exact", "debit": 100, "credit": 0},
    {"compte": "401100", "intitule": "FACT N° 000/Nom du tiers", "debit": 0, "credit": 100}
  ],
  "paiement": {"paye": false, "mode": null, "date": null, "montant": 0, "preuve": "élément du document qui montre le paiement"},
  "confiance": 0.95,
  "analyse": "explication courte"
}
PROMPT;
    }



    /**
     * Compresse l'image si nécessaire pour éviter les timeouts API.
     */
    private function compressImage(string $path, int $maxWidthPx = 800, int $quality = 65): string
    {
        if (!function_exists('imagecreatefromjpeg') || !function_exists('imagejpeg') || !function_exists('getimagesize')) {
            return \file_get_contents($path);
        }

        $info = @\getimagesize($path);
        if (!$info) return \file_get_contents($path);

        [$w, $h, $type] = $info;
        
        try {
            $src = match ($type) {
                IMAGETYPE_JPEG => \imagecreatefromjpeg($path),
                IMAGETYPE_PNG  => \imagecreatefrompng($path),
                default        => null,
            };
        } catch (\Throwable $e) {
            return \file_get_contents($path);
        }
        
        if (!$src) return \file_get_contents($path);

        if ($w > $maxWidthPx) {
            $ratio = $maxWidthPx / $w;
            $nw = $maxWidthPx; $nh = (int)($h * $ratio);
            $dst = \imagecreatetruecolor($nw, $nh);
            \imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
            \imagedestroy($src);
            $src = $dst;
        }

        \ob_start();
        \imagejpeg($src, null, $quality);
        $data = \ob_get_clean();
        \imagedestroy($src);
        
        return $data;
    }
}
