<?php

namespace App\Http\Controllers;

use App\Models\ExcelIaAnalyse;
use App\Models\ExcelIaProjet;
use App\Models\IaConversation;
use App\Services\IA\AgentComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Page « Analyse IA Comptable » : chat avec l'assistant comptable, historique
 * des conversations et projets, chargés côté navigateur (onglets instantanés).
 */
class ExcelIaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function societe(): int
    {
        return (int) session('current_company_id', Auth::user()->company_id);
    }

    public function index(Request $request, AgentComptable $agent)
    {
        $companyId = $this->societe();
        $modele = $agent->libelle($companyId);

        $projet = $request->filled('projet')
            ? ExcelIaProjet::where('company_id', $companyId)->find((int) $request->query('projet'))
            : null;

        $conversationId = $request->filled('conversation')
            ? IaConversation::de($companyId, Auth::id())->where('espace', 'excel_ia')->whereKey((int) $request->query('conversation'))->value('id')
            : null;

        $onglet = in_array($request->query('onglet'), ['chat', 'historique', 'projets'], true) ? $request->query('onglet') : 'chat';
        $generer = (bool) $request->query('generer');

        return view('excel_ia', compact('modele', 'projet', 'conversationId', 'onglet', 'generer'));
    }

    /** Données des onglets Historique et Projets, chargées une seule fois. */
    public function donnees()
    {
        $companyId = $this->societe();

        $conversations = IaConversation::de($companyId, Auth::id())->where('espace', 'excel_ia')
            ->withCount('messages')->orderByDesc('updated_at')->limit(60)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'titre' => $c->titre ?: 'Conversation',
                'messages' => $c->messages_count,
                'date' => $c->updated_at?->format('d/m/Y H:i'),
                'relative' => $c->updated_at?->locale('fr')->diffForHumans(),
            ]);

        $analyses = ExcelIaAnalyse::where('company_id', $companyId)->with('user:id,name')
            ->orderByDesc('created_at')->limit(30)->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'fichiers' => $a->fichiers_noms_array,
                'nb' => (int) $a->nb_ecritures,
                'injecte' => (bool) $a->injecte_bdd,
                'date' => $a->created_at?->format('d/m/Y H:i'),
                'auteur' => $a->user->name ?? '',
                'url' => route('excel_ia.historique.show', $a->id),
            ]);

        $projets = ExcelIaProjet::where('company_id', $companyId)->withCount('fichiers')
            ->orderByDesc('updated_at')->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'titre' => $p->titre,
                'couleur' => $p->couleur ?: '#2563eb',
                'fichiers' => $p->fichiers_count,
                'instructions' => \Illuminate\Support\Str::limit((string) $p->instructions, 110),
                'date' => $p->updated_at?->format('d/m/Y'),
                'url' => route('excel_ia.projets.show', $p->id),
                'chat' => route('excel_ia.index', ['projet' => $p->id]),
            ]);

        return response()->json(compact('conversations', 'analyses', 'projets'));
    }

    /** Exporte les écritures d'une ancienne analyse au format TXT Sage. */
    public function exportTxt(Request $request)
    {
        $request->validate(['analyse_id' => 'required|integer']);

        $analyse = ExcelIaAnalyse::where('id', $request->analyse_id)->where('company_id', $this->societe())->firstOrFail();
        $ecritures = json_decode($analyse->ecritures_json, true) ?? [];
        if (!$ecritures) {
            return back()->with('error', 'Aucune donnée à exporter.');
        }
        $analyse->update(['txt_telecharge' => true]);

        $lignes = ['Date;NumFact;Journal;RefPiece;Compte;Libellé;Débit;Crédit;Tiers;'];
        foreach ($ecritures as $e) {
            $lignes[] = implode(';', [
                $e['date'] ?? '', $e['num_facture'] ?? '', $e['journal'] ?? '', $e['ref_piece'] ?? '', $e['compte'] ?? '',
                $e['libelle'] ?? '', $e['debit'] ?? 0, $e['credit'] ?? 0, $e['tiers'] ?? '',
            ]) . ';';
        }
        $nom = 'ecritures_sage_' . ($analyse->mois_cible ?: 'IA') . '_' . now()->format('Ymd_His') . '.txt';

        return response()->streamDownload(fn () => print(implode("\r\n", $lignes)), $nom, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Détail d'une ancienne analyse de fichiers. */
    public function historiqueShow(int $id)
    {
        $analyse = ExcelIaAnalyse::where('id', $id)->where('company_id', $this->societe())->firstOrFail();
        $ecritures = json_decode($analyse->ecritures_json, true) ?? [];

        return view('excel_ia_detail', compact('analyse', 'ecritures'));
    }
}
