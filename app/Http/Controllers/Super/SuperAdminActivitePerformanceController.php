<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\User;
use App\Services\Gouvernance\JournalLisible;
use App\Services\Superadmin\MesuresPerformance;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Super Admin › Activité & performance (remplace « Suivi des activités » et
 * « Rapports performance »).
 *
 *  - Activité : ce que font les entreprises et leurs utilisateurs (écritures
 *    saisies, actions du journal), avec un fil lisible en français.
 *  - Performance : vitesse d'exécution mesurée par MesurerPerformance,
 *    pages et actions les plus lentes, par entreprise et par utilisateur.
 */
class SuperAdminActivitePerformanceController extends Controller
{
    public const PERIODES = [7 => '7 derniers jours', 30 => '30 derniers jours', 90 => '90 derniers jours'];

    public function index(Request $request)
    {
        $onglet = $request->query('onglet') === 'performance' ? 'performance' : 'activite';
        $jours = (int) $request->query('periode', 30);
        $jours = array_key_exists($jours, self::PERIODES) ? $jours : 30;
        $depuis = now()->subDays($jours)->startOfDay();

        $companies = Company::orderBy('company_name')->get(['id', 'company_name', 'is_active', 'cabinet_id', 'parent_company_id']);
        $companyId = (int) $request->query('entreprise', 0);
        $companyId = $companies->contains('id', $companyId) ? $companyId : 0;
        $userId = (int) $request->query('utilisateur', 0);

        $utilisateurs = User::orderBy('name')->get(['id', 'name', 'last_name', 'role', 'company_id']);
        $userId = $utilisateurs->contains('id', $userId) ? $userId : 0;

        $donnees = compact('onglet', 'jours', 'depuis', 'companies', 'companyId', 'userId', 'utilisateurs') + [
            'periodes' => self::PERIODES,
            'nomsEntreprises' => $companies->pluck('company_name', 'id'),
            'nomsUtilisateurs' => $utilisateurs->mapWithKeys(fn ($u) => [$u->id => trim($u->name . ' ' . $u->last_name)]),
        ];

        $donnees += $onglet === 'performance'
            ? $this->performance($depuis, $companyId, $userId)
            : $this->activite($depuis, $companyId, $userId, $companies);

        return view('superadmin.activite_performance', $donnees);
    }

    // ─── Activité ───────────────────────────────────────────────────────────

    private function activite($depuis, int $companyId, int $userId, Collection $companies): array
    {
        $ecritures = EcritureComptable::query()->where('created_at', '>=', $depuis)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId));
        $journal = AuditLog::query()->where('created_at', '>=', $depuis)
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId));

        // Par entreprise : écritures, actions, utilisateurs actifs, dernière activité.
        $ecrParEntreprise = (clone $ecritures)->whereNotNull('company_id')
            ->groupBy('company_id')
            ->select('company_id', DB::raw('COUNT(*) as n'), DB::raw('MAX(created_at) as derniere'), DB::raw('COUNT(DISTINCT user_id) as personnes'))
            ->get()->keyBy('company_id');
        $actParEntreprise = (clone $journal)->whereNotNull('company_id')
            ->groupBy('company_id')
            ->select('company_id', DB::raw('COUNT(*) as n'), DB::raw('MAX(created_at) as derniere'))
            ->get()->keyBy('company_id');

        // Dernière activité connue, toutes périodes confondues (pour repérer les entreprises en sommeil).
        $derniereEcriture = EcritureComptable::whereNotNull('company_id')->groupBy('company_id')
            ->select('company_id', DB::raw('MAX(created_at) as d'))->pluck('d', 'company_id');

        $parEntreprise = $companies
            ->when($companyId, fn ($c) => $c->where('id', $companyId))
            ->map(function ($co) use ($ecrParEntreprise, $actParEntreprise, $derniereEcriture) {
                $e = $ecrParEntreprise->get($co->id);
                $a = $actParEntreprise->get($co->id);
                $derniere = collect([$e?->derniere, $a?->derniere, $derniereEcriture[$co->id] ?? null])->filter()->max();

                return (object) [
                    'id' => $co->id,
                    'nom' => $co->company_name,
                    'type' => $co->cabinet_id ? 'Dossier de cabinet' : ($co->parent_company_id ? 'Sous-entité' : 'Entreprise indépendante'),
                    'ecritures' => (int) ($e->n ?? 0),
                    'actions' => (int) ($a->n ?? 0),
                    'personnes' => (int) ($e->personnes ?? 0),
                    'derniere' => $derniere ? \Carbon\Carbon::parse($derniere) : null,
                ];
            })
            ->sortByDesc(fn ($l) => [$l->ecritures + $l->actions, $l->derniere?->timestamp ?? 0])
            ->values();

        // Par utilisateur.
        $ecrParUser = (clone $ecritures)->whereNotNull('user_id')->groupBy('user_id')
            ->select('user_id', DB::raw('COUNT(*) as n'), DB::raw('MAX(created_at) as derniere'), DB::raw('COUNT(DISTINCT company_id) as entreprises'), DB::raw('MAX(company_id) as company_id'))
            ->get()->keyBy('user_id');
        $actParUser = (clone $journal)->whereNotNull('user_id')->groupBy('user_id')
            ->select('user_id', DB::raw('COUNT(*) as n'), DB::raw('MAX(created_at) as derniere'), DB::raw('MAX(company_id) as company_id'))
            ->get()->keyBy('user_id');
        $ids = $ecrParUser->keys()->merge($actParUser->keys())->unique();
        $users = User::whereIn('id', $ids)->get(['id', 'name', 'last_name', 'role', 'company_id'])->keyBy('id');

        $parUtilisateur = $ids->map(function ($id) use ($ecrParUser, $actParUser, $users) {
            $e = $ecrParUser->get($id);
            $a = $actParUser->get($id);
            $u = $users->get($id);

            return (object) [
                'id' => (int) $id,
                'nom' => $u ? trim($u->name . ' ' . $u->last_name) : 'Utilisateur supprimé',
                'role' => self::libelleRole($u?->role),
                'company_id' => (int) ($e->company_id ?? $a->company_id ?? $u?->company_id ?? 0),
                'entreprises' => (int) ($e->entreprises ?? 1),
                'ecritures' => (int) ($e->n ?? 0),
                'actions' => (int) ($a->n ?? 0),
                'derniere' => ($d = collect([$e?->derniere, $a?->derniere])->filter()->max()) ? \Carbon\Carbon::parse($d) : null,
            ];
        })->sortByDesc(fn ($l) => $l->ecritures + $l->actions)->values()->take(30);

        // Fil d'activité lisible, regroupé par jour (50 derniers évènements).
        $logs = (clone $journal)->with('user')->orderByDesc('created_at')->orderByDesc('id')->limit(50)->get();
        $fil = $logs->groupBy('company_id')->flatMap(function ($groupe, $cid) {
            $lecteur = new JournalLisible($cid ? (int) $cid : null);
            $lecteur->precharger($groupe);

            return $groupe->map(fn ($log) => ['company_id' => (int) $log->company_id, 'id' => $log->id, 'tri' => ($log->created_at?->timestamp ?? 0) * 1000000 + $log->id] + $lecteur->lire($log));
        })->sortByDesc('tri')->values()->groupBy(fn ($l) => $l['date']?->format('Y-m-d'));

        $actives = $parEntreprise->filter(fn ($l) => $l->ecritures + $l->actions > 0)->count();

        return [
            'kpi' => [
                'ecritures' => (clone $ecritures)->count(),
                'actions' => (clone $journal)->count(),
                'entreprises_actives' => $actives,
                'entreprises_total' => $parEntreprise->count(),
                'utilisateurs_actifs' => $parUtilisateur->count(),
                'en_sommeil' => $parEntreprise->filter(fn ($l) => !$l->derniere || $l->derniere->lt(now()->subDays(30)))->count(),
            ],
            'parEntreprise' => $parEntreprise,
            'parUtilisateur' => $parUtilisateur,
            'fil' => $fil,
        ];
    }

    // ─── Performance ────────────────────────────────────────────────────────

    private function performance($depuis, int $companyId, int $userId): array
    {
        $disponible = Schema::hasTable(MesuresPerformance::TABLE);
        $vide = ['mesures' => $disponible, 'perfKpi' => null, 'lentes' => collect(), 'perfEntreprises' => collect(), 'perfUtilisateurs' => collect(), 'parJour' => collect()];
        if (!$disponible) {
            return $vide;
        }

        $base = fn () => DB::table(MesuresPerformance::TABLE)
            ->where('jour', '>=', $depuis->toDateString())
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($userId, fn ($q) => $q->where('user_id', $userId));

        $global = $base()->select(MesuresPerformance::selectAgregat())->first();
        if (!$global || !(int) $global->nb) {
            return $vide;
        }

        $libelles = self::libellesRoutes();
        $enrichir = function ($l) use ($libelles) {
            $l->moyenne = $l->nb ? $l->total_ms / $l->nb : 0;
            $l->p95 = MesuresPerformance::p95($l);
            $l->lentes = MesuresPerformance::partLente($l);
            if (isset($l->route)) {
                $l->libelle = $libelles[$l->route] ?? self::libelleRoute($l->route);
            }

            return $l;
        };

        $lentes = $base()->select(array_merge(['route', 'type'], MesuresPerformance::selectAgregat()))
            ->groupBy('route', 'type')->get()->map($enrichir)
            ->sortByDesc('moyenne')->values()->take(20);

        $perfEntreprises = $base()->select(array_merge(['company_id'], MesuresPerformance::selectAgregat()))
            ->groupBy('company_id')->get()->map($enrichir)->sortByDesc('moyenne')->values();

        $perfUtilisateurs = $base()->select(array_merge(['user_id', DB::raw('MAX(company_id) as company_id')], MesuresPerformance::selectAgregat()))
            ->groupBy('user_id')->get()->map($enrichir)->sortByDesc('moyenne')->values()->take(30);

        $parJour = $base()->select(array_merge(['jour'], MesuresPerformance::selectAgregat()))
            ->groupBy('jour')->orderBy('jour')->get()->map($enrichir)->keyBy('jour');

        $global = $enrichir($global);
        $pages = $base()->where('type', 'page')->select(MesuresPerformance::selectAgregat())->first();
        $actions = $base()->where('type', 'action')->select(MesuresPerformance::selectAgregat())->first();

        return [
            'mesures' => true,
            'perfKpi' => [
                'requetes' => (int) $global->nb,
                'moyenne' => $global->moyenne,
                'p95' => $global->p95,
                'lentes' => $global->lentes,
                'max' => (int) $global->max_ms,
                'erreurs' => (int) $global->erreurs,
                'moy_pages' => $pages && $pages->nb ? $pages->total_ms / $pages->nb : null,
                'moy_actions' => $actions && $actions->nb ? $actions->total_ms / $actions->nb : null,
            ],
            'lentes' => $lentes,
            'perfEntreprises' => $perfEntreprises,
            'perfUtilisateurs' => $perfUtilisateurs,
            'parJour' => $parJour,
        ];
    }

    /** Libellés métier des pages, d'après le catalogue des habilitations. */
    public static function libellesRoutes(): array
    {
        $libelles = [];
        foreach ((array) config('accounting_permissions.pages', []) as $pages) {
            foreach ((array) $pages as $route => $libelle) {
                $libelles[$route] ??= $libelle;
            }
        }

        return $libelles + [
            'superadmin.dashboard' => 'Super Admin · Tableau de bord',
            'superadmin.activite' => 'Super Admin · Activité & performance',
            'superadmin.configuration' => 'Super Admin · Configuration',
            'dashboard' => 'Accueil',
            'notifications.envoyer' => 'Envoi d\'un message',
        ];
    }

    public static function libelleRoute(string $route): string
    {
        if (str_starts_with($route, '/')) {
            return $route;
        }
        $texte = str_replace(['.', '_', '-'], ' ', preg_replace('/^(admin|compta|superadmin)\./', '', $route));

        return ucfirst(trim($texte));
    }

    public static function libelleRole(?string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super admin',
            'admin' => 'Administrateur',
            'comptable' => 'Comptable',
            null, '' => 'Utilisateur',
            default => ucfirst($role),
        };
    }
}
