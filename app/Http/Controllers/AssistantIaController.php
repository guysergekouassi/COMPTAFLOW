<?php

namespace App\Http\Controllers;

use App\Models\ExcelIaProjet;
use App\Models\IaConversation;
use App\Models\IaMessage;
use App\Models\IaProposition;
use App\Services\ExcelParserService;
use App\Services\IA\AgentComptable;
use App\Services\IA\ErreurIa;
use App\Services\IA\ExecuteurPropositions;
use App\Services\IA\Experts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Conversations des assistants IA (« Assistant IA Premium » et « Analyse IA
 * Comptable ») et validation de leurs propositions.
 *
 * Tout est cloisonné à l'entreprise courante ET à l'utilisateur courant.
 */
class AssistantIaController extends Controller
{
    public const ESPACES = ['assistant', 'excel_ia'];

    public function __construct(private AgentComptable $agent)
    {
        $this->middleware('auth');
    }

    private function societe(): int
    {
        return (int) session('current_company_id', Auth::user()->company_id);
    }

    /** Page « Assistant IA Premium ». */
    public function index()
    {
        $companyId = $this->societe();
        $experts = Experts::pourAffichage();
        $modele = $this->agent->libelle($companyId);

        // Nombre de messages par expert, pour les pastilles.
        $compteurs = IaConversation::de($companyId, Auth::id())->where('espace', 'assistant')
            ->withCount('messages')->get()->pluck('messages_count', 'agent');

        return view('admin.ia.agent_chat', compact('experts', 'modele', 'compteurs'));
    }

    /** Messages d'une conversation : par expert (assistant) ou par identifiant (excel_ia). */
    public function conversation(Request $request)
    {
        $conversation = $this->trouver($request, false);
        if (!$conversation) {
            return response()->json(['conversation' => null, 'messages' => []]);
        }

        return response()->json($this->serialiser($conversation));
    }

    /** Conversations de l'utilisateur dans un espace (onglet Historique). */
    public function liste(Request $request)
    {
        $espace = in_array($request->query('espace'), self::ESPACES, true) ? $request->query('espace') : 'excel_ia';
        $conversations = IaConversation::de($this->societe(), Auth::id())->where('espace', $espace)
            ->withCount('messages')->orderByDesc('updated_at')->limit(50)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'titre' => $c->titre ?: 'Conversation',
                'agent' => $c->agent,
                'messages' => $c->messages_count,
                'mise_a_jour' => $c->updated_at?->locale('fr')->diffForHumans(),
            ]);

        return response()->json(['conversations' => $conversations]);
    }

    public function envoyer(Request $request, ExcelParserService $parser)
    {
        $request->validate([
            'espace' => 'required|in:' . implode(',', self::ESPACES),
            'agent' => 'nullable|string|max:40',
            'conversation_id' => 'nullable|integer',
            'projet_id' => 'nullable|integer',
            'message' => 'nullable|string|max:8000',
            'fichiers' => 'nullable|array|max:10',
            'fichiers.*' => 'file|mimes:xlsx,xls,csv,pdf,jpg,jpeg,png|max:20480',
        ]);
        $texte = trim((string) $request->input('message', ''));
        if ($texte === '' && !$request->hasFile('fichiers')) {
            return response()->json(['success' => false, 'error' => 'Écrivez un message ou joignez un fichier.'], 422);
        }

        $conversation = $this->trouver($request, true);
        if (!$conversation) {
            return response()->json(['success' => false, 'error' => 'Conversation introuvable.'], 404);
        }

        // Fichiers : images et PDF lus directement par le modèle, tableurs convertis en texte.
        $pieces = [];
        $annexes = [];
        foreach ($request->file('fichiers', []) as $fichier) {
            $lu = $parser->parse($fichier);
            if (!empty($lu['ia_vision'])) {
                $pieces[] = ['mime' => $lu['mime'], 'base64' => $lu['base64'], 'nom' => $lu['nom']];
            } else {
                $annexes[] = $lu;
                $pieces[] = ['nom' => $lu['nom'], 'texte' => true];
            }
        }
        $annexe = $annexes ? $parser->construireContexteGlobal($annexes) : '';
        if (mb_strlen($annexe) > 200000) {
            $annexe = mb_substr($annexe, 0, 200000) . "\n[… contenu tronqué]";
        }
        $piecesModele = array_values(array_filter($pieces, fn ($p) => empty($p['texte'])));

        $consignes = $this->consignesProjet($conversation);

        try {
            $resultat = $this->agent->repondre($conversation, Auth::user(), $texte, $piecesModele, $annexe, $consignes);
        } catch (ErreurIa $e) {
            return response()->json($e->versTableau(), $e->statutHttp());
        } catch (\Throwable $e) {
            Log::error('Assistant IA : échec inattendu', ['exception' => $e]);
            return response()->json(['success' => false, 'error_type' => 'interne', 'error' => "Une erreur interne a empêché la réponse. Réessayez ; si elle persiste, contactez le support."], 500);
        }

        // Les noms des fichiers convertis en texte apparaissent aussi dans l'historique.
        if ($annexes) {
            $msgUser = $conversation->messages()->where('role', 'user')->latest('id')->first();
            $msgUser?->update(['donnees' => ['fichiers' => array_column($pieces, 'nom')]]);
        }

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
            'message' => $this->message($resultat['message']),
        ]);
    }

    public function vider(Request $request, int $id)
    {
        $conversation = IaConversation::de($this->societe(), Auth::id())->findOrFail($id);
        $conversation->delete();

        return response()->json(['success' => true]);
    }

    public function valider(Request $request, int $id, ExecuteurPropositions $executeur)
    {
        $proposition = IaProposition::where('company_id', $this->societe())->where('user_id', Auth::id())->findOrFail($id);
        $request->validate(['pieces' => 'nullable|array']);

        $resultat = $executeur->valider($proposition, Auth::user(), $request->has('pieces') ? $request->input('pieces') : null);

        return response()->json($resultat + ['proposition' => $proposition->fresh()->versInterface()], $resultat['success'] ? 200 : 422);
    }

    public function rejeter(int $id, ExecuteurPropositions $executeur)
    {
        $proposition = IaProposition::where('company_id', $this->societe())->where('user_id', Auth::id())->findOrFail($id);
        $executeur->rejeter($proposition);

        return response()->json(['success' => true, 'proposition' => $proposition->fresh()->versInterface()]);
    }

    /** Scan : lignes proposées / corrigées au moment de l'enregistrement. */
    public function corrections(Request $request, \App\Services\IA\ConfigurationIa $configuration)
    {
        $d = $request->validate([
            'usage' => 'required|in:scan,scan_lot',
            'ia_log_id' => 'nullable|integer',
            'lignes_proposees' => 'required|integer|min:0|max:10000',
            'lignes_corrigees' => 'required|integer|min:0|max:10000',
        ]);
        ExecuteurPropositions::enregistrerCorrections($configuration, $this->societe(), Auth::id(), $d['usage'], $d['ia_log_id'] ?? null, $d['lignes_proposees'], $d['lignes_corrigees']);

        return response()->json(['success' => true]);
    }

    // ── Aides ─────────────────────────────────────────────────────────────

    private function trouver(Request $request, bool $creer): ?IaConversation
    {
        $companyId = $this->societe();
        $espace = in_array($request->input('espace'), self::ESPACES, true) ? $request->input('espace') : 'excel_ia';
        $base = IaConversation::de($companyId, Auth::id())->where('espace', $espace);

        if ($espace === 'assistant') {
            $agent = Experts::existe($request->input('agent')) ? $request->input('agent') : 'superviseur';
            $conversation = (clone $base)->where('agent', $agent)->first();

            return $conversation ?? ($creer ? IaConversation::create([
                'company_id' => $companyId, 'user_id' => Auth::id(), 'espace' => 'assistant', 'agent' => $agent,
                'titre' => Experts::LISTE[$agent]['nom'],
            ]) : null);
        }

        if ($request->filled('conversation_id')) {
            return (clone $base)->find((int) $request->input('conversation_id'));
        }
        if (!$creer) {
            return null;
        }

        $projetId = $request->filled('projet_id')
            ? ExcelIaProjet::where('company_id', $companyId)->whereKey((int) $request->input('projet_id'))->value('id')
            : null;

        return IaConversation::create(['company_id' => $companyId, 'user_id' => Auth::id(), 'espace' => 'excel_ia', 'projet_id' => $projetId]);
    }

    private function consignesProjet(IaConversation $conversation): string
    {
        if (!$conversation->projet_id) {
            return '';
        }
        $projet = ExcelIaProjet::with('fichiers')->where('company_id', $conversation->company_id)->find($conversation->projet_id);
        if (!$projet) {
            return '';
        }
        $texte = "Projet « {$projet->titre} ».";
        if (trim((string) $projet->instructions) !== '') {
            $texte .= "\nConsignes du projet :\n" . $projet->instructions;
        }
        $base = '';
        foreach ($projet->fichiers as $f) {
            if (!empty($f->contenu_extrait)) {
                $base .= "\n### {$f->nom}\n" . mb_substr($f->contenu_extrait, 0, 60000);
            }
        }
        if ($base !== '') {
            $texte .= "\n\nBase de connaissance du projet :" . mb_substr($base, 0, 150000);
        }

        return $texte;
    }

    private function serialiser(IaConversation $conversation): array
    {
        $messages = $conversation->messages()->get();

        return [
            'conversation' => ['id' => $conversation->id, 'titre' => $conversation->titre, 'agent' => $conversation->agent],
            'messages' => $messages->map(fn ($m) => $this->message($m))->all(),
        ];
    }

    private function message(IaMessage $m): array
    {
        $ids = $m->donnees['propositions'] ?? [];
        $propositions = $ids
            ? IaProposition::where('company_id', $this->societe())->whereIn('id', $ids)->get()->map->versInterface()->values()->all()
            : [];

        return [
            'id' => $m->id,
            'role' => $m->role,
            'type' => $m->donnees['type'] ?? null,
            'contenu' => $m->contenu,
            'fichiers' => $m->donnees['fichiers'] ?? [],
            'outils' => $m->donnees['outils'] ?? [],
            'propositions' => $propositions,
            'date' => $m->created_at?->format('d/m H:i'),
        ];
    }
}
