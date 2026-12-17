<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Entreprise consultée : l'en-tête X-Company-Id (déjà vérifié par
     * VerifierEntrepriseApi) ou l'entreprise du compte. Toutes les tâches
     * lues ou modifiées ici sont limitées à elle, comme sur le web.
     */
    private function companyId(Request $request): ?int
    {
        $id = $request->header('X-Company-Id', $request->user()->company_id);
        return $id ? (int) $id : null;
    }

    /**
     * Tâches assignées par l'utilisateur.
     */
    public function index(Request $request)
    {
        $tasks = AdminTask::deLEntreprise($this->companyId($request))
            ->with(['assignees:id,name,last_name', 'creator:id,name,last_name'])
            ->where('assigned_by', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($tasks);
    }

    /**
     * Tâches quotidiennes (assignées à l'utilisateur).
     */
    public function dailyTasks(Request $request)
    {
        $user = Auth::user();
        $tasks = AdminTask::deLEntreprise($this->companyId($request))->whereHas('assignees', function($q) use ($user) {
            $q->where('user_id', $user->id);
        })
        ->with(['creator:id,name,last_name', 'assignees:id,name,last_name'])
        ->orderBy('priority', 'desc')
        ->orderBy('due_date', 'asc')
        ->get();

        return response()->json($tasks);
    }

    public function store(Request $request)
    {
        $companyId = $this->companyId($request);
        $entreprise = $companyId ? \App\Models\Company::find($companyId) : null;
        // On ne confie une tâche qu'à un membre de l'entreprise consultée.
        $membres = $entreprise
            ? $entreprise->membres()->reject(fn ($u) => $u->role === 'super_admin')->pluck('id')->all()
            : [];

        $request->validate([
            'title' => 'required|string|max:255',
            'assigned_to' => 'required|array',
            'assigned_to.*' => ['integer', \Illuminate\Validation\Rule::in($membres)],
            'due_date' => 'nullable|date',
            'priority' => 'required|in:low,medium,high,urgent',
            'description' => 'nullable|string'
        ]);

        $task = AdminTask::create([
            'title' => $request->title,
            'description' => $request->description,
            'assigned_by' => Auth::id(),
            'company_id' => $companyId,
            'due_date' => $request->due_date,
            'status' => 'pending',
            'priority' => $request->priority,
        ]);

        $task->assignees()->attach(array_unique(array_map('intval', $request->assigned_to)));

        return response()->json([
            'success' => true,
            'task' => $task->load('assignees')
        ]);
    }

    public function markAsCompleted(Request $request, $id)
    {
        // Seulement une tâche de l'entreprise qui m'est confiée : 404 sinon.
        $task = AdminTask::deLEntreprise($this->companyId($request))
            ->whereHas('assignees', fn ($q) => $q->where('user_id', Auth::id()))
            ->findOrFail($id);
        $task->assignees()->updateExistingPivot(Auth::id(), ['status' => 'completed']);
        $task->recalculerStatut();

        return response()->json(['success' => true]);
    }

    public function destroy(Request $request, $id)
    {
        $task = AdminTask::deLEntreprise($this->companyId($request))->findOrFail($id);

        if ((int) $task->assigned_by !== (int) Auth::id() && !Auth::user()->isAdmin()) {
            return response()->json(['message' => 'Action non autorisée'], 403);
        }

        $task->delete();
        return response()->json(['success' => true]);
    }
}
