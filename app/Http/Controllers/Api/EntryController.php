<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PieceJustificative;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\JournalSaisi;
use App\Models\Approval;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\CodeJournal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

/**
 * EntryController gère les écritures comptables et le scan IA pour le mobile.
 */
class EntryController extends Controller
{
    /**
     * Liste des écritures filtrées par exercice, entreprise et utilisateur.
     */
    public function index(Request $request)
    {
        $companyId = $request->header('X-Company-Id', $request->user()->company_id);
        $exerciceId = $request->header('X-Exercice-Id');

        $query = EcritureComptable::where('company_id', $companyId)->with(['planComptable', 'planTiers', 'codeJournal']);


        if ($exerciceId) {
            $query->where('exercices_comptables_id', $exerciceId);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        } else {
            // Par défaut, seulement les validées
            $query->where('statut', 'approved');
        }

        $user = $request->user();

        // Ce qui est validé appartient au dossier : tous ceux qui le tiennent le
        // voient. Le reste (en attente, rejeté) n'est montré qu'à son auteur,
        // sauf à qui approuve.
        if (!$user->isSuperAdmin() && !$user->hasPermission('admin.approvals')) {
            $query->where(function ($q) use ($user) {
                $q->where('statut', 'approved')->orWhere('user_id', $user->id);
            });
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('description_operation', 'like', '%' . $search . '%')
                  ->orWhere('n_saisie', 'like', '%' . $search . '%')
                  ->orWhere('reference_piece', 'like', '%' . $search . '%');
            });
        }

        return response()->json($query->latest()->paginate(20));
    }

    public function indexBrouillons(Request $request)
    {
        $request->merge(['statut' => 'draft']);
        return $this->index($request);
    }

    public function indexRejetes(Request $request)
    {
        $request->merge(['statut' => 'rejected']);
        return $this->index($request);
    }

    /**
     * Enregistre une seule ligne d'écriture.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $companyId = $request->header('X-Company-Id', $user->company_id);

        $request->validate([
            'date' => 'required|date',
            'n_saisie' => 'nullable|string',
            'code_journal_id' => ['required', \App\Support\ReferentielSociete::journal((int) $companyId)],
            'description_operation' => 'required|string',
            'plan_comptable_id' => ['required', \App\Support\ReferentielSociete::compte((int) $companyId)],
            'plan_tiers_id' => ['nullable', \App\Support\ReferentielSociete::tiers((int) $companyId)],
            'compte_tresorerie_id' => ['nullable', \App\Support\ReferentielSociete::posteTresorerie((int) $companyId)],
            'debit' => 'nullable|numeric|min:0',
            'credit' => 'nullable|numeric|min:0',
            'reference_piece' => 'nullable|string',
            'piece_justificatif' => PieceJustificative::regle(),
            'statut' => 'nullable|in:approved,pending,draft',
        ], PieceJustificative::messages());

        $exercice = $this->getActiveExercice($companyId);
        if (!$exercice) {
            return response()->json(['message' => 'Aucun exercice actif trouvé.'], 422);
        }

        // Contrôle commun : exercice ouvert et date dans ses bornes, montants à
        // 2 décimales au plus (refus clair, jamais d'arrondi silencieux).
        $erreur = \App\Services\ControleEcriture::erreurExercice($exercice, $request->date)
            ?? \App\Services\ControleEcriture::erreurMontants([$request->only(['debit', 'credit'])]);
        if ($erreur) {
            return response()->json(['message' => $erreur], 422);
        }

        $pieceFilename = null;
        if ($request->hasFile('piece_justificatif')) {
            // Hors du dossier public, nom aléatoire, dossier de la société.
            $pieceFilename = PieceJustificative::ranger($request->file('piece_justificatif'), (int) $companyId);
        }

        // Une ligne seule ne peut pas être équilibrée : elle part en brouillon
        // (si demandé) ou en attente, et c'est l'approbation de la pièce
        // complète qui vérifie l'équilibre. Personne ne s'attribue « approuvé ».
        $status = $request->statut === 'draft' ? 'draft' : 'pending';

        // Numérotation
        $nSaisie = ($status === 'approved') 
            ? $this->generateGlobalSaisieNumber($companyId, $exercice->id) 
            : ($request->n_saisie ?? 'TEMP_' . time());

        $ecriture = EcritureComptable::create([
            'company_id' => $companyId,
            'user_id' => $user->id,
            'n_saisie' => $nSaisie,
            'n_saisie_user' => $request->n_saisie,
            'code_journal_id' => $request->code_journal_id,
            'exercices_comptables_id' => $exercice->id,
            'date' => $request->date,
            'description_operation' => $request->description_operation,
            'reference_piece' => $request->reference_piece,
            'plan_comptable_id' => $request->plan_comptable_id,
            'plan_tiers_id' => $request->plan_tiers_id,
            'compte_tresorerie_id' => $request->compte_tresorerie_id,
            'debit' => $request->debit ?? 0,
            'credit' => $request->credit ?? 0,
            'piece_justificatif' => $pieceFilename,
            'statut' => $status,
        ]);

        if ($status === 'pending') {
            Approval::create([
                'approvable_type' => EcritureComptable::class,
                'approvable_id' => $ecriture->id,
                'type' => 'accounting_entry',
                'status' => 'pending',
                'requested_by' => $user->id,
                'data' => ['n_saisie' => $nSaisie]
            ]);
        }

        return response()->json($ecriture, 201);
    }

    /**
     * Enregistre une écriture complète (plusieurs lignes).
     */
    public function storeMultiple(Request $request)
    {
        $user = $request->user();
        $companyId = $request->header('X-Company-Id', $user->company_id);

        $request->validate([
            'date' => 'required|date',
            'code_journal_id' => ['required', \App\Support\ReferentielSociete::journal((int) $companyId)],
            'reference_piece' => 'nullable|string',
            'lines' => 'required|array|min:2',
            'lines.*.plan_comptable_id' => ['required', \App\Support\ReferentielSociete::compte((int) $companyId)],
            'lines.*.plan_tiers_id' => ['nullable', \App\Support\ReferentielSociete::tiers((int) $companyId)],
            'lines.*.description_operation' => 'required|string',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'piece_justificatif' => PieceJustificative::regle(),
            'statut' => 'nullable|in:approved,pending,draft',
        ], PieceJustificative::messages());

        // Le statut « approuvé » ne se demande pas : il revient à qui a le droit
        // d'approuver (comme sur le web). Les autres restent en attente, ou en
        // brouillon s'ils le demandent.
        $peutApprouver = $user->isSuperAdmin() || $user->hasPermission('admin.approvals');
        $status = match (true) {
            $request->statut === 'draft' => 'draft',
            $request->statut === 'pending' => 'pending',
            default => $peutApprouver ? 'approved' : 'pending',
        };
        $exercice = $this->getActiveExercice($companyId);

        if (!$exercice) {
            return response()->json(['message' => 'Aucun exercice comptable actif trouvé pour cette entreprise.'], 422);
        }

        // Contrôle commun : exercice ouvert, date dans ses bornes, montants à
        // 2 décimales au plus, débit = crédit au centime.
        $erreur = \App\Services\ControleEcriture::erreurExercice($exercice, $request->date)
            ?? \App\Services\ControleEcriture::erreurEquilibre($request->lines);
        if ($erreur) {
            return response()->json(['message' => $erreur], 422);
        }

        $nSaisie = ($status === 'approved') ? $this->generateGlobalSaisieNumber($companyId, $exercice->id) : 'TEMP_' . time();

        $pieceFilename = null;
        if ($request->hasFile('piece_justificatif')) {
            // Hors du dossier public, nom aléatoire, dossier de la société.
            $pieceFilename = PieceJustificative::ranger($request->file('piece_justificatif'), (int) $companyId);
        }

        try {
            return DB::transaction(function() use ($request, $user, $companyId, $status, $nSaisie, $exercice, $pieceFilename) {
                $created = [];
                foreach ($request->lines as $line) {
                    $created[] = EcritureComptable::create([
                        'company_id' => $companyId,
                        'user_id' => $user->id,
                        'n_saisie' => $nSaisie,
                        'code_journal_id' => $request->code_journal_id,
                        'exercices_comptables_id' => $exercice->id,
                        'date' => $request->date,
                        'description_operation' => $line['description_operation'],
                        'reference_piece' => $request->reference_piece,
                        'plan_comptable_id' => $line['plan_comptable_id'],
                        'plan_tiers_id' => $line['plan_tiers_id'] ?? null,
                        'debit' => $line['debit'] ?? 0,
                        'credit' => $line['credit'] ?? 0,
                        'piece_justificatif' => $pieceFilename,
                        'statut' => $status,
                    ]);
                }

                if ($status === 'pending') {
                    Approval::create([
                        'approvable_type' => EcritureComptable::class,
                        'approvable_id' => $created[0]->id, // On lie à la première ligne
                        'type' => 'accounting_entry',
                        'status' => 'pending',
                        'requested_by' => $user->id,
                        'data' => ['n_saisie' => $nSaisie, 'count' => count($created)]
                    ]);
                }

                return response()->json(['message' => 'Écriture enregistrée', 'n_saisie' => $nSaisie, 'count' => count($created)], 201);
            });
        } catch (\Exception $e) {
            Log::error('Erreur storeMultiple: ' . $e->getMessage());
            return response()->json([
                'message' => 'Échec lors de l\'enregistrement : ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Scan une pièce via l'IA (Logique portée de IaController).
     */
    public function scan(Request $request)
    {
        $user = $request->user();
        $companyId = $request->header('X-Company-Id', $user->company_id);

        $request->validate(['facture' => 'required|file|mimes:jpeg,jpg,png,pdf|max:10240']);

        // On appelle le IaController interne ou on duplique la logique pour l'API
        // Pour garder l'indépendance de l'API, on utilise une version simplifiée ou on instancie le controller
        $iaController = new \App\Http\Controllers\IaController();
        return $iaController->traiterFacture($request);
    }

    /**
     * Charge les lignes d'une saisie.
     */
    public function loadBySaisie(Request $request, $n_saisie)
    {
        $companyId = $request->header('X-Company-Id', $request->user()->company_id);
        $ecritures = EcritureComptable::with(['planComptable', 'planTiers', 'codeJournal'])
            ->where('company_id', $companyId)
            ->where('n_saisie', $n_saisie)
            ->get();

        return response()->json($ecritures);
    }

    /**
     * Supprime une saisie (toutes les lignes).
     */
    public function destroy(Request $request, $n_saisie)
    {
        $companyId = $request->header('X-Company-Id', $request->user()->company_id);
        $requete = EcritureComptable::where('company_id', $companyId)->where('n_saisie', $n_saisie);

        // Exercice clôturé : on ne supprime rien.
        if ($erreur = \App\Services\ControleEcriture::erreurExercicesDes($requete)) {
            return response()->json(['message' => $erreur], 422);
        }

        $count = \App\Services\SuppressionTracee::supprimer($requete);

        return response()->json(['message' => "$count lignes supprimées."]);
    }

    // --- Helpers ---

    private function getActiveExercice($companyId)
    {
        return ExerciceComptable::where('company_id', $companyId)
            ->where('is_active', 1)
            ->first() ?? ExerciceComptable::where('company_id', $companyId)
            ->where('cloturer', 0)
            ->orderBy('date_debut', 'desc')
            ->first();
    }

    private function generateGlobalSaisieNumber($companyId, $exerciceId = null)
    {
        return \App\Services\NumerotationSaisie::global($companyId, $exerciceId);
    }
}
