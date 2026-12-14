<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Notifications vues par le Super Admin (hors mode switch).
 *
 * Le Super Admin n'appartient à aucune entreprise : la messagerie interne
 * d'une entreprise n'a pas de sens pour lui. Sa page montre donc :
 *  - les notifications qu'il a reçues (toutes entreprises confondues) ;
 *  - un formulaire d'annonce, envoyée aux administrateurs (ou à tous les
 *    utilisateurs) de toutes les entreprises ou d'une sélection. Chaque
 *    destinataire la reçoit dans l'onglet Notifications de son entreprise ;
 *  - l'historique des annonces envoyées, avec le taux de lecture.
 */
class SuperAdminNotificationController extends Controller
{
    public const TYPES = ['info' => 'Information', 'success' => 'Bonne nouvelle', 'warning' => 'Avertissement', 'error' => 'Incident'];

    /** Vrai quand la personne connectée est un Super Admin dans son propre espace. */
    public static function espaceSuperAdmin(): bool
    {
        $user = Auth::user();

        return $user && $user->isSuperAdmin()
            && !session('switched_company_id') && !session('is_super_admin_bypassing');
    }

    public function index()
    {
        $moi = Auth::id();

        $recues = InternalNotification::with(['sender', 'company'])
            ->where('receiver_id', $moi)->where('type', '!=', 'message')
            ->latest('id')->limit(100)->get();

        // Annonces envoyées : une annonce = les notifications créées ensemble
        // (même titre, même texte, même seconde).
        $envoyees = InternalNotification::where('sender_id', $moi)->where('type', '!=', 'message')
            ->latest('id')->limit(2000)
            ->get(['id', 'title', 'message', 'type', 'company_id', 'is_read', 'created_at'])
            ->groupBy(fn ($n) => md5($n->title . '|' . $n->message . '|' . $n->created_at?->format('Y-m-d H:i:s')))
            ->map(fn ($g) => (object) [
                'titre' => $g->first()->title,
                'message' => $g->first()->message,
                'type' => $g->first()->type,
                'date' => $g->first()->created_at,
                'destinataires' => $g->count(),
                'lues' => $g->where('is_read', true)->count(),
                'entreprises' => $g->pluck('company_id')->filter()->unique()->count(),
            ])
            ->values()->take(30);

        $companies = Company::orderBy('company_name')->get(['id', 'company_name', 'cabinet_id']);

        return view('superadmin.notifications', [
            'recues' => $recues,
            'nonLues' => $recues->where('is_read', false)->count(),
            'envoyees' => $envoyees,
            'companies' => $companies,
            'types' => self::TYPES,
        ]);
    }

    public function annoncer(Request $request)
    {
        $data = $request->validate([
            'titre' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'cible' => ['required', Rule::in(['toutes', 'choix'])],
            'company_ids' => ['nullable', 'array', 'required_if:cible,choix'],
            'company_ids.*' => ['integer', 'exists:companies,id'],
            'destinataires' => ['required', Rule::in(['admins', 'tous'])],
        ], [
            'titre.required' => 'Donnez un titre à l\'annonce.',
            'message.required' => 'Écrivez le texte de l\'annonce.',
            'company_ids.required_if' => 'Choisissez au moins une entreprise.',
        ]);

        $companies = Company::query()
            ->when($data['cible'] === 'choix', fn ($q) => $q->whereIn('id', $data['company_ids'] ?? []))
            ->get(['id', 'user_id']);

        $lignes = [];
        $maintenant = now();
        foreach ($companies as $company) {
            foreach ($this->destinataires($company, $data['destinataires'] === 'admins') as $userId) {
                $lignes[] = [
                    'sender_id' => Auth::id(),
                    'receiver_id' => $userId,
                    'title' => $data['titre'],
                    'message' => $data['message'],
                    'type' => $data['type'],
                    'company_id' => $company->id,
                    'is_read' => false,
                    'created_at' => $maintenant,
                    'updated_at' => $maintenant,
                ];
            }
        }

        if (!$lignes) {
            return back()->withInput()->with('error', 'Aucun destinataire trouvé dans les entreprises choisies.');
        }

        foreach (array_chunk($lignes, 500) as $lot) {
            InternalNotification::insert($lot);
        }

        return redirect()->route('notifications.index')->with('success',
            'Annonce envoyée à ' . count($lignes) . ' personne(s) dans ' . $companies->count() . ' entreprise(s).');
    }

    /** Personnes d'une entreprise (administrateurs seulement, ou tous), hors super admins. */
    private function destinataires(Company $company, bool $adminsSeulement): array
    {
        $ids = User::where('company_id', $company->id)->pluck('id')
            ->merge(DB::table('company_user')->where('company_id', $company->id)->pluck('user_id'))
            ->push($company->user_id)
            ->filter()->unique();

        return User::whereIn('id', $ids)
            ->where(fn ($q) => $q->whereNull('role')->orWhere('role', '!=', 'super_admin'))
            ->when($adminsSeulement, fn ($q) => $q->where(fn ($w) => $w->where('role', 'admin')->orWhere('id', $company->user_id)))
            ->pluck('id')->all();
    }
}
