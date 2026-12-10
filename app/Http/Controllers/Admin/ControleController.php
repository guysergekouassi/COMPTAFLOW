<?php

namespace App\Http\Controllers\Admin;

use App\Exports\AuditExport;
use App\Http\Controllers\Controller;
use App\Models\ArchivedRecord;
use App\Models\AuditLog;
use App\Models\Company;
use App\Services\Gouvernance\JournalLisible;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

/**
 * « Contrôle & audit » : une seule page à trois onglets.
 *  - journal   : qui a fait quoi et quand (créations, modifications, suppressions…)
 *  - ia        : indicateurs de l'assistant IA (fournis par App\Services\IA\AuditIa)
 *  - supprimes : éléments supprimés, conservés 30 jours avant purge
 *
 * Tout est limité à l'entreprise consultée (contexte de session).
 */
class ControleController extends Controller
{
    public const ONGLETS = ['journal', 'ia', 'supprimes'];

    private function entreprise(): ?Company
    {
        return Company::with(['users', 'associatedUsers', 'admin'])
            ->find(session('current_company_id', Auth::user()->company_id));
    }

    /** Période choisie : [début, fin] (Carbon ou null). */
    private function periode(Request $request): array
    {
        $debut = $fin = null;
        try {
            if ($request->filled('du')) {
                $debut = Carbon::parse($request->input('du'))->startOfDay();
            }
            if ($request->filled('au')) {
                $fin = Carbon::parse($request->input('au'))->endOfDay();
            }
        } catch (\Throwable $e) {
            $debut = $fin = null;
        }

        return [$debut, $fin];
    }

    /** Identifiant de membre retenu par le filtre, s'il appartient à l'entreprise. */
    private function membreFiltre(Request $request, ?Company $entreprise): ?int
    {
        if (!$request->filled('utilisateur') || !$entreprise) {
            return null;
        }
        $id = (int) $request->input('utilisateur');
        return $entreprise->membres()->pluck('id')->contains($id) ? $id : null;
    }

    private function requeteJournal(Request $request, ?Company $entreprise, bool $toutesActions = false)
    {
        [$debut, $fin] = $this->periode($request);

        $requete = AuditLog::with('user')
            ->where('company_id', $entreprise?->id)
            // Anciennes lignes « présence en ligne » : pas une action de l'utilisateur.
            ->where(fn ($q) => $q->whereNull('payload')->orWhere('payload', 'not like', '{"old":{"is_online":%},"new":{"is_online":_}}'))
            ->orderByDesc('created_at')->orderByDesc('id');

        if ($membre = $this->membreFiltre($request, $entreprise)) {
            $requete->where('user_id', $membre);
        }

        if (!$toutesActions && $request->filled('action')) {
            $action = strtoupper((string) $request->input('action'));
            $action === 'DELETE'
                ? $requete->whereIn('action', ['DELETE', 'BULK_DELETE'])
                : $requete->where('action', $action);
        }

        if ($request->filled('objet') && preg_match('/^[A-Za-z]+$/', (string) $request->input('objet'))) {
            $requete->where('model_type', 'App\\Models\\' . $request->input('objet'));
        }

        if ($debut) {
            $requete->where('created_at', '>=', $debut);
        }
        if ($fin) {
            $requete->where('created_at', '<=', $fin);
        }

        if ($request->filled('q')) {
            $terme = '%' . trim((string) $request->input('q')) . '%';
            $requete->where(fn ($q) => $q->where('description', 'like', $terme)->orWhere('payload', 'like', $terme));
        }

        return $requete;
    }

    public function index(Request $request)
    {
        $entreprise = $this->entreprise();
        $companyId = $entreprise?->id;
        $onglet = in_array($request->input('onglet'), self::ONGLETS, true) ? $request->input('onglet') : 'journal';
        [$debut, $fin] = $this->periode($request);

        $membres = $entreprise
            ? $entreprise->membres()->sortBy(fn ($u) => mb_strtolower($u->name ?? ''))->values()
            : collect();

        $donnees = compact('entreprise', 'onglet', 'membres', 'debut', 'fin');

        if ($onglet === 'journal') {
            $donnees += $this->ongletJournal($request, $entreprise);
        } elseif ($onglet === 'ia') {
            $ia = class_exists(\App\Services\IA\AuditIa::class)
                ? app(\App\Services\IA\AuditIa::class)->indicateurs((int) $companyId, $debut, $fin)
                : null;
            $donnees += compact('ia');
        } else {
            $donnees += $this->ongletSupprimes($request, $entreprise);
        }

        return view('gouvernance.controle.index', $donnees);
    }

    private function ongletJournal(Request $request, ?Company $entreprise): array
    {
        $lignes = $this->requeteJournal($request, $entreprise)->paginate(30)->withQueryString();

        $lecteur = new JournalLisible($entreprise?->id);
        $lecteur->precharger($lignes->items());

        // Regroupées par jour pour la frise.
        $jours = collect($lignes->items())
            ->map(fn ($log) => ['log' => $log] + $lecteur->lire($log))
            ->groupBy(fn ($l) => $l['date']?->format('Y-m-d'));

        // Bilan de la sélection, par grande famille d'action.
        $bilan = $this->requeteJournal($request, $entreprise, true)
            ->reorder()
            ->selectRaw('action, count(*) as n')
            ->groupBy('action')
            ->pluck('n', 'action');

        return [
            'lignes'  => $lignes,
            'jours'   => $jours,
            'bilan'   => [
                'CREATE' => (int) ($bilan['CREATE'] ?? 0),
                'UPDATE' => (int) ($bilan['UPDATE'] ?? 0),
                'DELETE' => (int) (($bilan['DELETE'] ?? 0) + ($bilan['BULK_DELETE'] ?? 0)),
                'AUTRE'  => (int) $bilan->except(['CREATE', 'UPDATE', 'DELETE', 'BULK_DELETE'])->sum(),
            ],
            'objets'  => JournalLisible::objetsPresents($entreprise?->id),
            'actions' => collect(JournalLisible::ACTIONS)
                ->only(['CREATE', 'UPDATE', 'DELETE', 'IMPORT', 'REIMPUTATION', 'ANNULATION_IMPORT', 'RESTORE'])
                ->map(fn ($a) => $a[0]),
        ];
    }

    private function ongletSupprimes(Request $request, ?Company $entreprise): array
    {
        $companyId = $entreprise?->id;

        // Purge des éléments dont la durée de conservation est dépassée.
        ArchivedRecord::where('company_id', $companyId)->where('expires_at', '<=', now())->delete();

        $requete = ArchivedRecord::with('user')
            ->where('company_id', $companyId)
            ->enConservation()
            ->orderByDesc('deleted_at')->orderByDesc('id');

        if ($request->filled('objet') && preg_match('/^[A-Za-z]+$/', (string) $request->input('objet'))) {
            $requete->where('model_type', 'App\\Models\\' . $request->input('objet'));
        }
        if ($membre = $this->membreFiltre($request, $entreprise)) {
            $requete->where('user_id', $membre);
        }
        if ($request->filled('q')) {
            $requete->where('label', 'like', '%' . trim((string) $request->input('q')) . '%');
        }
        [$debut, $fin] = $this->periode($request);
        if ($debut) {
            $requete->where('deleted_at', '>=', $debut);
        }
        if ($fin) {
            $requete->where('deleted_at', '<=', $fin);
        }

        $archives = $requete->paginate(25)->withQueryString();
        $lecteur = new JournalLisible($companyId);

        $elements = collect($archives->items())->map(fn (ArchivedRecord $a) => [
            'archive' => $a,
            'type'    => JournalLisible::libelleObjet($a->model_type),
            'auteur'  => $a->user ? trim($a->user->name . ' ' . $a->user->last_name) : 'Le système',
            'contenu' => $lecteur->contenu($a->data ?? []),
            'jours'   => $a->joursRestants(),
        ]);

        $base = fn () => ArchivedRecord::where('company_id', $companyId)->enConservation();

        return [
            'archives' => $archives,
            'elements' => $elements,
            'objets'   => $base()->distinct()->pluck('model_type')->filter()
                ->map(fn ($t) => class_basename($t))->unique()
                ->mapWithKeys(fn ($b) => [$b => JournalLisible::libelleObjet('App\\Models\\' . $b)])->sort(),
            'stats'    => [
                'total'     => $base()->count(),
                'lots'      => $base()->whereNotNull('batch_id')->distinct()->count('batch_id'),
                'expire_7j' => $base()->where('expires_at', '<=', now()->addDays(7))->count(),
                'retention' => ArchivedRecord::RETENTION_JOURS,
            ],
        ];
    }

    public function export(Request $request)
    {
        $entreprise = $this->entreprise();

        return Excel::download(
            new AuditExport($this->requeteJournal($request, $entreprise), $entreprise?->id),
            'journal_activite_' . date('d_m_Y') . '.xlsx'
        );
    }
}
