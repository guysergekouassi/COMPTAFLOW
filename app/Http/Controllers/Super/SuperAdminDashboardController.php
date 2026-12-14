<?php

namespace App\Http\Controllers\Super;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\EcritureComptable;
use Carbon\Carbon;

class SuperAdminDashboardController extends Controller
{
    /**
     * Tableau de bord de la plateforme : la situation des entreprises clientes,
     * des abonnements, de l'usage réel, des utilisateurs, de l'IA et des
     * liaisons. Rien ici ne concerne une comptabilité en particulier.
     */
    public function index()
    {
        $maintenant = now();
        $debutMois = $maintenant->copy()->startOfMonth();
        $debutMoisPrec = $debutMois->copy()->subMonth();
        $il30j = $maintenant->copy()->subDays(30);

        // ── Entreprises ──
        $companies = Company::get(['id', 'company_name', 'is_active', 'is_blocked', 'cabinet_id', 'parent_company_id', 'pack', 'created_at', 'selflow_linked_at', 'selflow_sync_key_revoked_at']);
        $entreprises = [
            'total' => $companies->count(),
            'cabinets' => Schema::hasTable('cabinets') ? DB::table('cabinets')->count() : 0,
            'dossiers_cabinet' => $companies->whereNotNull('cabinet_id')->count(),
            'independantes' => $companies->whereNull('cabinet_id')->whereNull('parent_company_id')->count(),
            'sous_entites' => $companies->whereNull('cabinet_id')->whereNotNull('parent_company_id')->count(),
            'bloquees' => $companies->filter(fn ($c) => $c->is_blocked || !$c->is_active)->count(),
            'nouvelles_mois' => $companies->filter(fn ($c) => $c->created_at && $c->created_at->gte($debutMois))->count(),
        ];
        $packs = $companies->groupBy(fn ($c) => $c->pack ?: 'non renseigné')->map->count()->sortDesc();

        // ── Usage réel ──
        $ecrituresMois = EcritureComptable::where('created_at', '>=', $debutMois)->count();
        $ecrituresMoisPrec = EcritureComptable::whereBetween('created_at', [$debutMoisPrec, $debutMois])->count();
        $parEntrepriseMois = EcritureComptable::where('created_at', '>=', $debutMois)->whereNotNull('company_id')
            ->groupBy('company_id')->select('company_id', DB::raw('COUNT(*) as n'))->pluck('n', 'company_id');
        $derniereActivite = EcritureComptable::whereNotNull('company_id')->groupBy('company_id')
            ->select('company_id', DB::raw('MAX(created_at) as d'))->pluck('d', 'company_id');
        if (Schema::hasTable('audit_logs')) {
            foreach (DB::table('audit_logs')->whereNotNull('company_id')->groupBy('company_id')
                ->select('company_id', DB::raw('MAX(created_at) as d'))->pluck('d', 'company_id') as $cid => $d) {
                if (!isset($derniereActivite[$cid]) || $d > $derniereActivite[$cid]) {
                    $derniereActivite[$cid] = $d;
                }
            }
        }

        $usage = $companies->map(fn ($c) => (object) [
            'id' => $c->id,
            'nom' => $c->company_name,
            'type' => $c->cabinet_id ? 'Dossier de cabinet' : ($c->parent_company_id ? 'Sous-entité' : 'Entreprise indépendante'),
            'mois' => (int) ($parEntrepriseMois[$c->id] ?? 0),
            'derniere' => isset($derniereActivite[$c->id]) ? Carbon::parse($derniereActivite[$c->id]) : null,
        ]);
        $utilisatrices = $usage->filter(fn ($u) => $u->mois > 0)->sortByDesc('mois')->values();
        $enSommeil = $usage->filter(fn ($u) => !$u->derniere || $u->derniere->lt($il30j))
            ->sortBy(fn ($u) => $u->derniere?->timestamp ?? 0)->values();

        // Frise : entreprises actives et écritures, jour par jour, 30 jours.
        $frise = EcritureComptable::where('created_at', '>=', $il30j->copy()->startOfDay())
            ->selectRaw('DATE(created_at) as jour, COUNT(*) as n, COUNT(DISTINCT company_id) as e')
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->mapWithKeys(fn ($l) => [substr((string) $l->jour, 0, 10) => ['ecritures' => (int) $l->n, 'entreprises' => (int) $l->e]]);

        // ── Abonnements ──
        $abonnements = null;
        if (Schema::hasTable('abonnements')) {
            // Abonnements des cabinets et des entreprises indépendantes (page Abonnements).
            $aujourdhui = $maintenant->copy()->startOfDay();
            $subs = \App\Models\Abonnement::with(['offre', 'cabinet', 'company'])->get()
                ->map(fn ($a) => (object) [
                    'nom' => $a->nomTitulaire(),
                    'offre' => $a->offre->nom ?? ($a->estCabinet() ? 'Cabinet' : 'Entreprise'),
                    'date_fin' => $a->date_echeance ? \Carbon\Carbon::parse($a->date_echeance)->toDateString() : null,
                    'bloque' => $a->estBloque(),
                ]);
            $dans30 = $aujourdhui->copy()->addDays(30)->toDateString();
            $jour = $aujourdhui->toDateString();
            $abonnements = [
                'total' => $subs->count(),
                'actifs' => $subs->filter(fn ($s) => !$s->bloque && (!$s->date_fin || $s->date_fin >= $jour))->count(),
                'expirent' => $subs->filter(fn ($s) => $s->date_fin && $s->date_fin >= $jour && $s->date_fin <= $dans30)->sortBy('date_fin')->values(),
                'expires' => $subs->filter(fn ($s) => $s->bloque || ($s->date_fin && $s->date_fin < $jour))->sortByDesc('date_fin')->values(),
                'impayes' => 0,
            ];
        } elseif (Schema::hasTable('app_subscriptions')) {
            $subs = DB::table('app_subscriptions')->get(['company_id', 'app_name', 'pack_name', 'date_fin', 'statut_paiement']);
            $dans30 = $maintenant->copy()->addDays(30)->toDateString();
            $aujourdhui = $maintenant->toDateString();
            $abonnements = [
                'total' => $subs->count(),
                'actifs' => $subs->filter(fn ($s) => !$s->date_fin || $s->date_fin >= $aujourdhui)->count(),
                'expirent' => $subs->filter(fn ($s) => $s->date_fin && $s->date_fin >= $aujourdhui && $s->date_fin <= $dans30)
                    ->sortBy('date_fin')->values(),
                'expires' => $subs->filter(fn ($s) => $s->date_fin && $s->date_fin < $aujourdhui)->sortByDesc('date_fin')->values(),
                'impayes' => $subs->whereIn('statut_paiement', ['pending', 'overdue'])->count(),
            ];
        }

        // ── Utilisateurs ──
        $users = User::get(['id', 'role', 'is_online', 'is_blocked', 'created_at']);
        $horsSa = $users->where('role', '!=', 'super_admin');
        $utilisateurs = [
            'total' => $horsSa->count(),
            'admins' => $horsSa->where('role', 'admin')->count(),
            'comptables' => $horsSa->where('role', 'comptable')->count(),
            'autres' => $horsSa->whereNotIn('role', ['admin', 'comptable'])->count(),
            'en_ligne' => $horsSa->where('is_online', true)->count(),
            'bloques' => $horsSa->where('is_blocked', true)->count(),
            'nouveaux_mois' => $horsSa->filter(fn ($u) => $u->created_at && $u->created_at->gte($debutMois))->count(),
            'super_admins' => $users->where('role', 'super_admin')->count(),
            'actifs_30j' => EcritureComptable::where('created_at', '>=', $il30j)->distinct()->count('user_id'),
        ];

        // ── Intelligence artificielle ──
        $ia = null;
        if (Schema::hasTable('ia_logs')) {
            $logsMois = DB::table('ia_logs')->where('created_at', '>=', $debutMois);
            $ia = [
                'appels' => (clone $logsMois)->count(),
                'erreurs' => (clone $logsMois)->where('status', 'error')->count(),
                'cout' => Schema::hasColumn('ia_logs', 'cout') ? (float) (clone $logsMois)->sum('cout') : null,
                'jetons' => (int) (clone $logsMois)->sum(DB::raw('COALESCE(prompt_tokens,0) + COALESCE(response_tokens,0)')),
                'entreprises_utilisatrices' => (clone $logsMois)->distinct()->count('company_id'),
                'entreprises_activees' => Schema::hasTable('ia_entreprises') ? DB::table('ia_entreprises')->where('actif', true)->count() : null,
                'modeles' => Schema::hasTable('ai_provider_credentials') ? DB::table('ai_provider_credentials')->where('is_active', true)->count() : null,
            ];
        }

        // ── Liaisons ──
        $liaisons = [
            'selflow' => $companies->filter(fn ($c) => $c->selflow_linked_at && !$c->selflow_sync_key_revoked_at)->count(),
            'applications' => Schema::hasTable('integration_applications') ? DB::table('integration_applications')->whereNull('revoked_at')->count() : 0,
            'entreprises_liees' => Schema::hasTable('integration_application_companies') ? DB::table('integration_application_companies')->whereNull('revoked_at')->distinct()->count('company_id') : 0,
            'appels_7j' => null,
            'erreurs_7j' => null,
        ];
        if (Schema::hasTable('integration_api_events')) {
            $ev = DB::table('integration_api_events')->where('created_at', '>=', $maintenant->copy()->subDays(7));
            $liaisons['appels_7j'] = (clone $ev)->count();
            $liaisons['erreurs_7j'] = (clone $ev)->where('http_status', '>=', 400)->count();
        }

        // ── Points d'attention ──
        $alertes = collect();
        if ($abonnements && $abonnements['expires']->count()) {
            $alertes->push(['rouge', 'fa-calendar-xmark', $abonnements['expires']->count() . ' abonnement(s) expiré(s)', 'À renouveler ou à clôturer.']);
        }
        if ($abonnements && $abonnements['expirent']->count()) {
            $alertes->push(['orange', 'fa-hourglass-half', $abonnements['expirent']->count() . ' abonnement(s) expirent sous 30 jours', 'Pensez à relancer les clients concernés.']);
        }
        if ($entreprises['bloquees']) {
            $alertes->push(['rouge', 'fa-lock', $entreprises['bloquees'] . ' entreprise(s) bloquée(s) ou désactivée(s)', 'Leurs utilisateurs ne peuvent plus travailler.']);
        }
        if ($enSommeil->count()) {
            $alertes->push(['orange', 'fa-moon', $enSommeil->count() . ' entreprise(s) sans activité depuis 30 jours', 'Clients à accompagner ou comptes à nettoyer.']);
        }
        if ($ia && $ia['erreurs']) {
            $alertes->push(['orange', 'fa-robot', $ia['erreurs'] . ' appel(s) à l\'IA en échec ce mois-ci', 'Vérifiez les clés et les quotas dans Configuration.']);
        }
        if (($liaisons['erreurs_7j'] ?? 0) > 0) {
            $alertes->push(['orange', 'fa-plug-circle-exclamation', $liaisons['erreurs_7j'] . ' appel(s) d\'applications liées refusé(s) en 7 jours', 'Une application partenaire rencontre peut-être un problème.']);
        }

        return view('superadmin.dashboard', [
            'entreprises' => $entreprises,
            'packs' => $packs,
            'ecrituresMois' => $ecrituresMois,
            'ecrituresMoisPrec' => $ecrituresMoisPrec,
            'utilisatrices' => $utilisatrices,
            'enSommeil' => $enSommeil,
            'frise' => $frise,
            'abonnements' => $abonnements,
            'utilisateurs' => $utilisateurs,
            'ia' => $ia,
            'liaisons' => $liaisons,
            'alertes' => $alertes,
            'nomsEntreprises' => $companies->pluck('company_name', 'id'),
        ]);
    }

    public function entities()
    {
        // Cette méthode sert l'ANCIEN Dashboard (Gestion des Entités)
        $user = Auth::user();
        
        // Récupérer les compagnies mères avec leurs sous-compagnies
        $rootCompanies = Company::with(['admin', 'users', 'children.admin', 'children.users'])
            ->whereNull('parent_company_id')
            ->get();
        
        // KPIs pour le haut de page
        $totalCompanies = Company::count();
        $totalAdmins = User::where('role', 'admin')->count();

        // Le role « user » n'existe pas en base : ce compteur affichait donc
        // toujours zero. On compte desormais les comptes sans role, dont les
        // droits se lisent sur leurs habilitations.
        $totalUsers = User::whereNull('role')->count();
        $activeCompanies = Company::where('is_active', true)->count();
        $companies = Company::all();

        // Les personnes de chaque dossier, createur compris : la colonne
        // comptait `users.company_id` et annoncait zero pour une comptabilite
        // qu'on venait pourtant d'ouvrir. Celui qui cree le dossier en est
        // l'utilisateur, et le premier.
        $tousLesDossiers = $rootCompanies->flatMap(fn ($m) => collect([$m])->merge($m->children));
        $personnes = \App\Services\Rattachements::personnesDePlusieurs($tousLesDossiers);

        return view('superadmin.entities', compact(
            'rootCompanies', 'totalCompanies', 'totalAdmins', 'totalUsers',
            'activeCompanies', 'companies', 'personnes'
        ));
    }
}
