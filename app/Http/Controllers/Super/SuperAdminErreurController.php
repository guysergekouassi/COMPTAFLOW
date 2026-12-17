<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\ErreurConsignee;
use App\Services\Erreurs\SignalementErreurs;
use App\Support\ModeMaintenance;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Super Admin › Pilotage › Erreurs & maintenance.
 *
 * - Journal des erreurs serveur : une ligne par défaut (empreinte), le nombre
 *   d'occurrences, la première et la dernière, le contexte et la trace.
 *   « Marquer résolue », rouvrir, purger. Une erreur résolue se rouvre si
 *   elle se reproduit ; elle se résout d'elle-même quand le fichier fautif a
 *   été modifié depuis (correctif déployé).
 * - Mode maintenance : interrupteur, message personnalisable, lien secret de
 *   contournement pour l'équipe. Le super admin qui l'active reçoit le cookie
 *   de contournement : il ne se bloque pas lui-même.
 */
class SuperAdminErreurController extends Controller
{
    public const FILTRES_STATUT = ['a_traiter' => 'À traiter', 'resolue' => 'Résolues', 'toutes' => 'Toutes'];

    public function index(Request $request)
    {
        $disponible = ErreurConsignee::disponible();
        $statut = array_key_exists($request->query('statut'), self::FILTRES_STATUT) ? $request->query('statut') : 'a_traiter';
        $filtres = [
            'statut' => $statut,
            'q' => trim((string) $request->query('q', '')),
            'du' => $request->query('du'),
            'au' => $request->query('au'),
        ];

        $erreurs = null;
        $kpi = ['a_traiter' => 0, 'occurrences_24h' => 0, 'nouvelles_7j' => 0, 'resolues_7j' => 0];

        if ($disponible) {
            ErreurConsignee::resoudreCellesCorrigeesParUnDeploiement();

            $erreurs = ErreurConsignee::query()
                ->with(['entreprise:id,company_name', 'utilisateur:id,name,last_name,email_adresse'])
                ->when($statut !== 'toutes', fn ($q) => $q->where('statut', $statut))
                ->when($filtres['q'] !== '', function ($q) use ($filtres) {
                    $terme = '%' . $filtres['q'] . '%';
                    $q->where(fn ($w) => $w->where('message', 'like', $terme)->orWhere('classe', 'like', $terme)
                        ->orWhere('url', 'like', $terme)->orWhere('fichier', 'like', $terme)->orWhere('reference', 'like', $terme));
                })
                ->when($filtres['du'], fn ($q) => $q->whereDate('derniere_occurrence_le', '>=', $filtres['du']))
                ->when($filtres['au'], fn ($q) => $q->whereDate('derniere_occurrence_le', '<=', $filtres['au']))
                ->orderByDesc('derniere_occurrence_le')
                ->paginate(20)
                ->withQueryString();

            $kpi = [
                'a_traiter' => ErreurConsignee::aTraiter()->count(),
                'occurrences_24h' => (int) ErreurConsignee::where('derniere_occurrence_le', '>=', now()->subDay())->count(),
                'nouvelles_7j' => ErreurConsignee::where('premiere_occurrence_le', '>=', now()->subDays(7))->count(),
                'resolues_7j' => ErreurConsignee::where('statut', ErreurConsignee::RESOLUE)->where('resolue_le', '>=', now()->subDays(7))->count(),
            ];
        }

        $maintenance = ModeMaintenance::etat();

        return view('superadmin.erreurs.index', [
            'disponible' => $disponible,
            'erreurs' => $erreurs,
            'kpi' => $kpi,
            'filtres' => $filtres,
            'statuts' => self::FILTRES_STATUT,
            'maintenanceActive' => ModeMaintenance::active(),
            'maintenance' => $maintenance,
            'lienContournement' => ModeMaintenance::lienDeContournement($maintenance['secret']),
            'envoiPossible' => SignalementErreurs::envoiPossible(),
            'destinataires' => SignalementErreurs::destinataires(),
            'periode' => (int) config('alertes.erreurs.periode_minutes', 10),
        ]);
    }

    public function show(int $erreur)
    {
        abort_unless(ErreurConsignee::disponible(), 404);
        $erreur = ErreurConsignee::with(['entreprise:id,company_name', 'utilisateur:id,name,last_name,email_adresse,role'])->findOrFail($erreur);

        return view('superadmin.erreurs.show', ['erreur' => $erreur]);
    }

    public function resoudre(int $erreur)
    {
        abort_unless(ErreurConsignee::disponible(), 404);
        $erreur = ErreurConsignee::findOrFail($erreur);
        $erreur->update([
            'statut' => ErreurConsignee::RESOLUE,
            'resolue_le' => now(),
            'resolue_par' => $this->auteur(),
        ]);

        return back()->with('success', "L'erreur {$erreur->reference} est marquée résolue. Elle reviendra dans la liste si elle se reproduit.");
    }

    public function rouvrir(int $erreur)
    {
        abort_unless(ErreurConsignee::disponible(), 404);
        $erreur = ErreurConsignee::findOrFail($erreur);
        $erreur->update(['statut' => ErreurConsignee::A_TRAITER, 'resolue_le' => null, 'resolue_par' => null]);

        return back()->with('success', "L'erreur {$erreur->reference} est de nouveau à traiter.");
    }

    public function purger(Request $request)
    {
        abort_unless(ErreurConsignee::disponible(), 404);
        $data = $request->validate(['quoi' => ['required', 'in:resolues,anciennes,tout']], [], ['quoi' => 'purge']);

        $n = match ($data['quoi']) {
            'resolues' => ErreurConsignee::where('statut', ErreurConsignee::RESOLUE)->delete(),
            'anciennes' => ErreurConsignee::where('derniere_occurrence_le', '<', now()->subDays(30))->delete(),
            'tout' => ErreurConsignee::query()->delete(),
        };

        return redirect()->route('superadmin.erreurs.index', ['statut' => 'toutes'])
            ->with('success', $n ? "{$n} erreur(s) supprimée(s) du journal." : 'Aucune erreur à purger.');
    }

    public function activerMaintenance(Request $request)
    {
        $data = $request->validate(['message' => ['nullable', 'string', 'max:600']], [], ['message' => 'message']);
        $deja = ModeMaintenance::active();
        $secret = ModeMaintenance::activer($data['message'] ?? null, $this->auteur());

        // Le super admin garde l'accès : cookie de contournement posé tout de suite.
        return redirect()->route('superadmin.erreurs.index')
            ->withCookie(MaintenanceModeBypassCookie::create($secret))
            ->with('success', $deja
                ? 'Message de maintenance mis à jour.'
                : "Le site est en maintenance : les utilisateurs voient la page de maintenance. Vous gardez l'accès ; partagez le lien de contournement avec l'équipe.");
    }

    public function desactiverMaintenance()
    {
        ModeMaintenance::desactiver();

        return redirect()->route('superadmin.erreurs.index')
            ->with('success', 'Le site est de nouveau en ligne pour tous les utilisateurs.');
    }

    private function auteur(): string
    {
        $u = Auth::user();

        return trim(($u->name ?? '') . ' ' . ($u->last_name ?? '')) ?: ($u->email_adresse ?? 'Super admin');
    }
}
