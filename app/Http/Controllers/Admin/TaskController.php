<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminTask;
use App\Models\Approval;
use App\Models\Company;
use App\Models\EcritureComptable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * « Tâches & validations » : une seule page à trois onglets.
 *  - mes-taches  : les tâches qui me sont confiées, avec leur avancement
 *  - confiees    : confier une tâche à un membre de l'entreprise et suivre
 *  - validations : écritures en attente de validation (valider / rejeter)
 *
 * Tout est limité à l'entreprise consultée.
 */
class TaskController extends Controller
{
    private const PIECES_JOINTES = 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,csv,txt,odt,ods';

    public const STATUTS = [
        'pending'     => 'À faire',
        'in_progress' => 'En cours',
        'completed'   => 'Terminée',
    ];

    public const PRIORITES = [
        'urgent' => 'Urgente',
        'high'   => 'Haute',
        'medium' => 'Normale',
        'low'    => 'Basse',
    ];

    private function companyId(): ?int
    {
        $id = session('current_company_id', Auth::user()->company_id);
        return $id ? (int) $id : null;
    }

    private function entreprise(): ?Company
    {
        return Company::with(['users', 'associatedUsers', 'admin'])->find($this->companyId());
    }

    /** Membres à qui l'on peut confier une tâche (hors super administrateurs). */
    private function membres(?Company $entreprise)
    {
        return $entreprise
            ? $entreprise->membres()->reject(fn ($u) => $u->role === 'super_admin')->values()
            : collect();
    }

    /** Onglets accessibles à l'utilisateur, dans l'ordre d'affichage. */
    private function ongletsPermis(): array
    {
        $u = Auth::user();
        return array_values(array_filter([
            $u->hasPermission('tasks.view_daily') ? 'mes-taches' : null,
            ($u->hasPermission('tasks.assign') || $u->hasPermission('admin.tasks.index')) ? 'confiees' : null,
            $u->hasPermission('admin.approvals') ? 'validations' : null,
        ]));
    }

    public function index(Request $request)
    {
        $permis = $this->ongletsPermis();
        abort_if(empty($permis), 403);

        $onglet = in_array($request->input('onglet'), $permis, true) ? $request->input('onglet') : $permis[0];
        $entreprise = $this->entreprise();
        $companyId = $entreprise?->id;
        $moi = Auth::id();

        // Compteurs des onglets
        $compteurs = [
            'mes-taches'  => in_array('mes-taches', $permis, true)
                ? AdminTask::deLEntreprise($companyId)->whereHas('assignees', fn ($q) => $q->where('user_id', $moi)->where('admin_task_user.status', '!=', 'completed'))->count()
                : 0,
            'confiees'    => in_array('confiees', $permis, true)
                ? AdminTask::deLEntreprise($companyId)->where('assigned_by', $moi)->where('status', '!=', 'completed')->count()
                : 0,
            'validations' => in_array('validations', $permis, true) ? $this->approbations($companyId, 'pending')->count() : 0,
        ];

        $donnees = compact('onglet', 'permis', 'entreprise', 'compteurs');
        $donnees['statuts'] = self::STATUTS;
        $donnees['priorites'] = self::PRIORITES;

        if ($onglet === 'mes-taches') {
            $filtre = in_array($request->input('voir'), ['toutes', 'terminees'], true) ? $request->input('voir') : 'actives';
            $taches = AdminTask::deLEntreprise($companyId)
                ->whereHas('assignees', function ($q) use ($moi, $filtre) {
                    $q->where('user_id', $moi);
                    if ($filtre === 'actives') {
                        $q->where('admin_task_user.status', '!=', 'completed');
                    } elseif ($filtre === 'terminees') {
                        $q->where('admin_task_user.status', 'completed');
                    }
                })
                ->with(['creator', 'assignees'])
                ->get()
                ->sortBy(fn ($t) => [array_search($t->priority, array_keys(self::PRIORITES)), $t->due_date?->timestamp ?? PHP_INT_MAX])
                ->values();
            $donnees += compact('taches', 'filtre');
        } elseif ($onglet === 'confiees') {
            $taches = AdminTask::deLEntreprise($companyId)
                ->where('assigned_by', $moi)
                ->with('assignees')
                ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
                ->orderByDesc('created_at')
                ->get();
            $membres = $this->membres($entreprise);
            $donnees += compact('taches', 'membres');
        } else {
            $enAttente = $this->approbations($companyId, 'pending')->with('requester')->orderByDesc('created_at')->get();
            $historique = $this->approbations($companyId, 'traitees')->with(['requester', 'handler'])->orderByDesc('updated_at')->limit(20)->get();
            $pieces = $this->resumesDesPieces($companyId, $enAttente->concat($historique));
            $donnees += compact('enAttente', 'historique', 'pieces');
        }

        return view('gouvernance.taches.index', $donnees);
    }

    /** Demandes de validation portant sur des écritures de l'entreprise (et de l'exercice ouvert). */
    private function approbations(?int $companyId, string $etat)
    {
        $exercice = session('current_exercice_id');

        return Approval::query()
            ->when($etat === 'pending', fn ($q) => $q->where('status', 'pending'), fn ($q) => $q->where('status', '!=', 'pending'))
            ->whereHasMorph('approvable', [EcritureComptable::class], function ($q) use ($companyId, $exercice) {
                $q->where('company_id', $companyId);
                if ($exercice) {
                    $q->where('exercices_comptables_id', $exercice);
                }
            });
    }

    /**
     * Résumé de chaque pièce à valider : date, journal, libellé, montant.
     *
     * @return array<int, array{date:?string, journal:?string, libelle:?string, montant:float, lignes:int}>
     */
    private function resumesDesPieces(?int $companyId, $approbations): array
    {
        $numeros = $approbations->map(fn ($a) => $a->data['n_saisie'] ?? null)->filter()->unique()->values();
        if ($numeros->isEmpty()) {
            return [];
        }

        $ecritures = EcritureComptable::with('codeJournal')
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->whereIn('n_saisie', $numeros)->orWhereIn('n_saisie_user', $numeros))
            ->get();

        $resumes = [];
        foreach ($approbations as $a) {
            $n = $a->data['n_saisie'] ?? null;
            $lignes = $ecritures->filter(fn ($e) => $n !== null && ((string) $e->n_saisie === (string) $n || (string) $e->n_saisie_user === (string) $n));
            $premiere = $lignes->first();
            $resumes[$a->id] = [
                'numero'  => $n,
                'date'    => $premiere?->date ? \Carbon\Carbon::parse($premiere->date)->format('d/m/Y') : null,
                'journal' => $premiere?->codeJournal?->code_journal,
                'libelle' => $premiere?->description_operation,
                'montant' => (float) $lignes->sum('debit'),
                'lignes'  => $lignes->count(),
            ];
        }

        return $resumes;
    }

    public function store(Request $request)
    {
        $membres = $this->membres($this->entreprise())->pluck('id')->all();

        $request->validate([
            'title'         => 'required|string|max:255',
            'description'   => 'nullable|string|max:5000',
            'assigned_to'   => 'required|array|min:1',
            'assigned_to.*' => ['integer', \Illuminate\Validation\Rule::in($membres)],
            'due_date'      => 'nullable|date',
            'priority'      => 'required|in:' . implode(',', array_keys(self::PRIORITES)),
            // Pièce jointe servie depuis /storage : jamais de PHP, HTML ou SVG,
            // ni par son contenu ni par son nom.
            'file'          => ['nullable', 'file', 'max:20480', 'mimes:' . self::PIECES_JOINTES, 'extensions:' . self::PIECES_JOINTES],
        ], [
            'file.mimes'      => 'Pièce jointe refusée : PDF, image, Word, Excel, CSV ou texte seulement.',
            'file.extensions' => 'Pièce jointe refusée : PDF, image, Word, Excel, CSV ou texte seulement.',
            'assigned_to.required' => 'Choisissez au moins une personne.',
            'assigned_to.*.in'     => "Cette personne ne fait pas partie de l'entreprise.",
        ]);

        $task = AdminTask::create([
            'title'       => $request->title,
            'description' => $request->description,
            'assigned_by' => Auth::id(),
            'company_id'  => $this->companyId(),
            'due_date'    => $request->due_date,
            'status'      => 'pending',
            'priority'    => $request->priority,
            'file_path'   => $request->hasFile('file') ? $request->file('file')->store('tasks_attachments', 'public') : null,
        ]);

        $task->assignees()->attach(array_unique(array_map('intval', $request->assigned_to)));

        return redirect()->route('admin.taches', ['onglet' => 'confiees'])->with('success', 'Tâche confiée.');
    }

    /** Avancement d'une tâche reçue : À faire, En cours, Terminée. */
    public function changerStatut(Request $request, AdminTask $task)
    {
        $request->validate(['statut' => 'required|in:' . implode(',', array_keys(self::STATUTS))]);

        abort_unless(AdminTask::deLEntreprise($this->companyId())->whereKey($task->id)->exists(), 404);
        abort_unless($task->assignees()->where('user_id', Auth::id())->exists(), 403);

        $task->assignees()->updateExistingPivot(Auth::id(), ['status' => $request->statut]);
        $task->recalculerStatut();

        return back()->with('success', 'Tâche passée à « ' . self::STATUTS[$request->statut] . ' ».');
    }

    public function destroy($id)
    {
        $task = AdminTask::deLEntreprise($this->companyId())->findOrFail($id);

        if ((int) $task->assigned_by !== (int) Auth::id() && !Auth::user()->isAdmin()) {
            return back()->with('error', "Vous n'êtes pas autorisé à supprimer cette tâche.");
        }

        $task->delete();

        return back()->with('success', 'Tâche supprimée.');
    }
}
