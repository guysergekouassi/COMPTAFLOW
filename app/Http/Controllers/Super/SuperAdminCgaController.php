<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Cga\CgaConnect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Le super administrateur pilote la liaison CGA Connect. */
class SuperAdminCgaController extends Controller
{
    public function index()
    {
        $disponible = CgaConnect::disponible();
        $journal = $disponible
            ? DB::table('cga_journal')->leftJoin('users', 'users.id', '=', 'cga_journal.user_id')
                ->orderByDesc('cga_journal.id')->limit(50)
                ->get(['cga_journal.*', 'users.name as user_name', 'users.email_adresse as user_email'])
            : collect();

        return view('superadmin.cga_connect', [
            'disponible' => $disponible,
            'etat' => CgaConnect::etat(),
            'journal' => $journal,
            'urlApi' => url('/api/cga_connect/link/{userId}'),
            'urlWeb' => url('/cga_connect/{userId}'),
            'duree' => CgaConnect::DUREE_LIEN_MINUTES,
        ]);
    }

    public function genererCle()
    {
        abort_unless(CgaConnect::disponible(), 503, 'Jouez d\'abord la migration (php artisan migrate).');
        $cle = CgaConnect::genererCle();

        return redirect()->route('superadmin.cga.index')
            ->with('cle_cga', $cle)
            ->with('success', 'Nouvelle clé générée et liaison active. Copiez-la maintenant : elle ne sera plus affichée.');
    }

    public function retirer()
    {
        CgaConnect::retirer();

        return redirect()->route('superadmin.cga.index')
            ->with('success', 'Liaison retirée : CGA n\'obtient plus de lien et les liens déjà émis n\'ouvrent plus de session.');
    }

    public function reactiver()
    {
        return redirect()->route('superadmin.cga.index')->with(...(CgaConnect::reactiver()
            ? ['success', 'Liaison réactivée avec la clé existante.']
            : ['error', 'Aucune clé : générez-en une.']));
    }

    /** Vérifie la chaîne complète pour un compte, sans ouvrir de session. */
    public function tester(Request $request)
    {
        $request->validate(['email' => 'nullable|email', 'cle' => 'nullable|string|max:200']);

        $etapes = [];
        $etapes[] = ['Tables CGA en base', CgaConnect::disponible(), CgaConnect::disponible() ? '' : 'php artisan migrate'];
        $etat = CgaConnect::etat();
        $etapes[] = ['Clé configurée', (bool) ($etat->cle_hash ?? null), ''];
        $etapes[] = ['Liaison active', CgaConnect::active(), CgaConnect::active() ? '' : 'Liaison retirée'];

        if ($request->filled('cle')) {
            $etapes[] = ['Clé saisie = clé enregistrée', CgaConnect::cleValide($request->cle), ''];
        }

        $lien = null;
        if ($request->filled('email')) {
            $user = User::with('company')->where('email_adresse', $request->email)->first();
            $motif = CgaConnect::refus($user);
            $etapes[] = ['Compte ' . $request->email . ' ouvrable', $motif === null, (string) $motif];

            if ($motif === null) {
                $lien = CgaConnect::lien($user->id);
                $signe = \Illuminate\Http\Request::create($lien['url'])->hasValidSignature();
                $etapes[] = ['Lien signé valide (' . CgaConnect::DUREE_LIEN_MINUTES . ' min)', $signe, ''];
            }
        }

        CgaConnect::journaliser('test', auth()->id(), collect($etapes)->every(fn ($e) => $e[1]) ? 'Réussi' : 'Échec');

        return redirect()->route('superadmin.cga.index')
            ->with('test_cga', ['etapes' => $etapes, 'lien' => $lien ? $lien['url'] : null])
            ->withInput();
    }
}
