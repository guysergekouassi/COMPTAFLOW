<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\InternalNotification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Centre de notifications et messagerie interne.
 *
 * Cloisonnement : tout est rattaché à l'entreprise COURANTE (session).
 *  - un message porte le company_id de l'entreprise où il a été écrit et
 *    n'apparaît que dans cette entreprise ;
 *  - on ne peut écrire qu'aux personnes rattachées à cette entreprise
 *    (utilisateurs, collaborateurs affectés, propriétaire, admin de la mère) ;
 *  - les notifications système sans entreprise restent visibles partout.
 *
 * Temps réel : la page interroge /notifications/poll toutes les 3 secondes
 * (fonctionne sur un hébergement mutualisé, sans serveur WebSocket).
 */
class InternalNotificationController extends Controller
{
    private const TYPE_MESSAGE = 'message';

    private function entrepriseCourante(): int
    {
        $user = Auth::user();

        return (int) session('current_company_id', $user->company_id);
    }

    /** Notifications (hors messages) de l'utilisateur dans l'entreprise courante. */
    private function notificationsQuery()
    {
        $companyId = $this->entrepriseCourante();

        return InternalNotification::where('receiver_id', Auth::id())
            ->where('type', '!=', self::TYPE_MESSAGE)
            ->where(fn ($q) => $q->where('company_id', $companyId)->orWhereNull('company_id'));
    }

    /** Messages échangés entre moi et $autreId dans l'entreprise courante. */
    private function messagesAvec(int $autreId)
    {
        $moi = Auth::id();

        return InternalNotification::where('type', self::TYPE_MESSAGE)
            ->where('company_id', $this->entrepriseCourante())
            ->where(function ($q) use ($moi, $autreId) {
                $q->where(fn ($w) => $w->where('sender_id', $moi)->where('receiver_id', $autreId))
                    ->orWhere(fn ($w) => $w->where('sender_id', $autreId)->where('receiver_id', $moi));
            });
    }

    public function index()
    {
        // Le Super Admin, dans son espace, n'appartient à aucune entreprise :
        // il a sa propre page (notifications reçues et annonces).
        if (\App\Http\Controllers\Super\SuperAdminNotificationController::espaceSuperAdmin()) {
            return app(\App\Http\Controllers\Super\SuperAdminNotificationController::class)->index();
        }

        $notifications = $this->notificationsQuery()->with('sender')->latest()->limit(100)->get();
        $contacts = $this->contacts();

        return view('user.notifications.index', [
            'notifications' => $notifications,
            'contacts' => $contacts,
            'entreprise' => Company::find($this->entrepriseCourante()),
            'ouvrir' => (int) request('avec'),
        ]);
    }

    /** Fil d'une conversation (les messages reçus sont marqués lus). */
    public function conversation(Request $request, int $userId)
    {
        abort_unless($this->destinataires()->contains('id', $userId), 403);

        $apres = (int) $request->query('apres', 0);
        $messages = $this->messagesAvec($userId)
            ->when($apres, fn ($q) => $q->where('id', '>', $apres))
            ->orderBy('id')
            ->limit(500)
            ->get();

        $this->messagesAvec($userId)->where('receiver_id', Auth::id())->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['messages' => $messages->map(fn ($m) => $this->format($m))->values()]);
    }

    /** Envoi d'un message, sans rechargement de la page. */
    public function envoyer(Request $request)
    {
        $data = $request->validate([
            'receiver_id' => 'required|integer',
            'message' => 'required|string|max:5000',
        ]);

        abort_unless($this->destinataires()->contains('id', (int) $data['receiver_id']), 403, 'Destinataire hors de cette entreprise.');

        $m = InternalNotification::create([
            'sender_id' => Auth::id(),
            'receiver_id' => (int) $data['receiver_id'],
            'title' => 'Message de ' . Auth::user()->name,
            'message' => trim($data['message']),
            'type' => self::TYPE_MESSAGE,
            'company_id' => $this->entrepriseCourante(),
            'is_read' => false,
        ]);

        return response()->json(['message' => $this->format($m)]);
    }

    /**
     * Interrogation périodique : nouveaux messages reçus depuis `apres`,
     * non-lus par contact et total pour la cloche.
     */
    public function poll(Request $request)
    {
        $apres = (int) $request->query('apres', 0);
        $moi = Auth::id();

        $nouveaux = InternalNotification::where('type', self::TYPE_MESSAGE)
            ->where('company_id', $this->entrepriseCourante())
            ->where(fn ($q) => $q->where('receiver_id', $moi)->orWhere('sender_id', $moi))
            ->where('id', '>', $apres)
            ->orderBy('id')
            ->limit(200)
            ->get();

        return response()->json([
            'messages' => $nouveaux->map(fn ($m) => $this->format($m))->values(),
            'non_lus' => $this->nonLusParContact(),
            'notifications_non_lues' => (clone $this->notificationsQuery())->where('is_read', false)->count(),
            'total' => $this->totalNonLus(),
        ]);
    }

    /** Ancien formulaire (titre + type) : conservé, mais cloisonné comme le reste. */
    public function store(Request $request)
    {
        $request->validate([
            'receiver_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'type' => 'required|in:info,success,warning,error,message',
        ]);

        if (!$this->destinataires()->contains('id', (int) $request->receiver_id)) {
            return back()->with('error', 'Vous n\'êtes pas autorisé à écrire à cet utilisateur.');
        }

        InternalNotification::create([
            'sender_id' => Auth::id(),
            'receiver_id' => (int) $request->receiver_id,
            'title' => $request->title,
            'message' => $request->message,
            'type' => $request->type,
            'company_id' => $this->entrepriseCourante(),
            'is_read' => false,
        ]);

        return back()->with('success', 'Votre message a été envoyé.');
    }

    public function markAsRead($id)
    {
        InternalNotification::where('receiver_id', Auth::id())->findOrFail($id)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function toutLire()
    {
        if (\App\Http\Controllers\Super\SuperAdminNotificationController::espaceSuperAdmin()) {
            InternalNotification::where('receiver_id', Auth::id())->where('type', '!=', self::TYPE_MESSAGE)
                ->where('is_read', false)->update(['is_read' => true]);

            return response()->json(['success' => true]);
        }

        $this->notificationsQuery()->where('is_read', false)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    /** Compteur de la cloche : messages et notifications non lus de l'entreprise courante. */
    public function unreadCount()
    {
        return response()->json(['count' => $this->totalNonLus()]);
    }

    private function totalNonLus(): int
    {
        if (\App\Http\Controllers\Super\SuperAdminNotificationController::espaceSuperAdmin()) {
            return InternalNotification::where('receiver_id', Auth::id())->where('type', '!=', self::TYPE_MESSAGE)
                ->where('is_read', false)->count();
        }

        return InternalNotification::nonLues((int) Auth::id(), $this->entrepriseCourante());
    }

    private function nonLusParContact(): array
    {
        return InternalNotification::where('type', self::TYPE_MESSAGE)
            ->where('company_id', $this->entrepriseCourante())
            ->where('receiver_id', Auth::id())
            ->where('is_read', false)
            ->groupBy('sender_id')
            ->selectRaw('sender_id, COUNT(*) as n')
            ->pluck('n', 'sender_id')
            ->map(fn ($n) => (int) $n)
            ->all();
    }

    private function format(InternalNotification $m): array
    {
        return [
            'id' => $m->id,
            'de' => (int) $m->sender_id,
            'a' => (int) $m->receiver_id,
            'moi' => (int) $m->sender_id === (int) Auth::id(),
            'texte' => $m->message,
            'lu' => (bool) $m->is_read,
            'heure' => $m->created_at?->format('H:i'),
            'jour' => $m->created_at?->format('Y-m-d'),
        ];
    }

    /** Contacts avec dernier message et non-lus, les plus récents d'abord. */
    private function contacts(): Collection
    {
        $moi = Auth::id();
        $companyId = $this->entrepriseCourante();
        $nonLus = $this->nonLusParContact();

        $derniers = InternalNotification::where('type', self::TYPE_MESSAGE)
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where('sender_id', $moi)->orWhere('receiver_id', $moi))
            ->select(DB::raw("CASE WHEN sender_id = {$moi} THEN receiver_id ELSE sender_id END as contact"), DB::raw('MAX(id) as dernier'))
            ->groupBy('contact')
            ->pluck('dernier', 'contact');
        $messages = InternalNotification::whereIn('id', $derniers->values())->get()->keyBy('id');

        return $this->destinataires()->map(function (User $u) use ($derniers, $messages, $nonLus, $moi) {
            $dernier = isset($derniers[$u->id]) ? $messages[$derniers[$u->id]] ?? null : null;

            return [
                'id' => $u->id,
                'nom' => $u->name . (isset($u->last_name) ? ' ' . $u->last_name : ''),
                'role' => $this->libelleRole($u),
                'initiales' => mb_strtoupper(mb_substr($u->name ?? '?', 0, 1) . mb_substr($u->last_name ?? '', 0, 1)),
                'dernier' => $dernier ? (($dernier->sender_id == $moi ? 'Vous : ' : '') . mb_strimwidth($dernier->message, 0, 60, '…')) : null,
                'quand' => $dernier?->created_at,
                'non_lus' => $nonLus[$u->id] ?? 0,
            ];
        })->sortByDesc(fn ($c) => $c['quand']?->timestamp ?? 0)->values();
    }

    private function libelleRole(User $u): string
    {
        return match ($u->role) {
            'super_admin' => 'Responsable',
            'admin' => 'Administrateur',
            'comptable' => 'Comptable',
            default => ucfirst((string) ($u->role ?: 'Utilisateur')),
        };
    }

    /**
     * Personnes joignables depuis l'entreprise courante : ses utilisateurs,
     * les collaborateurs qui y sont affectés, son propriétaire et l'admin
     * de la société mère. Jamais les utilisateurs d'autres entreprises.
     */
    private function destinataires(): Collection
    {
        static $cache = [];
        $moi = Auth::id();
        $companyId = $this->entrepriseCourante();
        $cle = $moi . '-' . $companyId;
        if (isset($cache[$cle])) {
            return $cache[$cle];
        }

        $ids = User::where('company_id', $companyId)->pluck('id');
        $ids = $ids->merge(DB::table('company_user')->where('company_id', $companyId)->pluck('user_id'));

        $entreprise = Company::find($companyId);
        if ($entreprise) {
            $ids->push($entreprise->user_id);
            if ($entreprise->parent_company_id) {
                $ids->push(Company::where('id', $entreprise->parent_company_id)->value('user_id'));
            }
        }

        return $cache[$cle] = User::whereIn('id', $ids->filter()->unique()->reject(fn ($id) => (int) $id === (int) $moi))
            ->orderBy('name')
            ->get();
    }
}
