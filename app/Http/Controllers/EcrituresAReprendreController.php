<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\Brouillon;
use App\Models\EcritureComptable;
use App\Support\ListeEcritures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * « À reprendre » : les écritures rejetées et les brouillons, réunis sur une
 * seule page (anciennes pages « Écritures rejetées » et « Brouillons »).
 * Chaque section n'apparaît qu'avec l'habilitation correspondante.
 */
class EcrituresAReprendreController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exercice = ListeEcritures::exerciceCourant($companyId);

        $voitRejetees = $user->hasPermission('ecriture.rejected');
        $voitBrouillons = $user->hasPermission('brouillons.index');

        // Écritures rejetées de l'exercice, groupées par pièce.
        $rejetees = collect();
        $motifs = collect();
        if ($voitRejetees && $exercice) {
            $requete = EcritureComptable::with(['planComptable', 'codeJournal', 'compteTresorerie', 'user'])
                ->where('company_id', $companyId)
                ->where('exercices_comptables_id', $exercice->id)
                ->where('statut', 'rejected');

            // Sans droit d'approbation, on ne voit que ses propres rejets.
            if (!$user->isSuperAdmin() && !$user->hasPermission('admin.approvals')) {
                $requete->where('user_id', $user->id);
            }

            $rejetees = $requete->orderBy('date', 'desc')->orderBy('id')->get()->groupBy('n_saisie');

            // Motif du rejet : une seule requête pour toutes les pièces.
            $premiers = $rejetees->map(fn ($lignes) => $lignes->first()->id)->values();
            $motifs = Approval::with('handler')
                ->where('type', 'accounting_entry')
                ->where('status', 'rejected')
                ->whereIn('approvable_id', $premiers->merge($rejetees->flatten()->pluck('id'))->unique())
                ->orderBy('updated_at', 'desc')
                ->get()
                ->unique('approvable_id')
                ->keyBy('approvable_id');
        }

        // Brouillons de la société courante, du plus récent au plus ancien.
        $brouillons = collect();
        if ($voitBrouillons) {
            $brouillons = Brouillon::with(['planComptable', 'codeJournal', 'user'])
                ->where('company_id', $companyId)
                ->orderBy('created_at', 'desc')
                ->orderBy('id')
                ->get()
                ->groupBy('batch_id');
        }

        $section = $request->query('section');
        if (!in_array($section, ['rejetees', 'brouillons'], true)
            || ($section === 'rejetees' && !$voitRejetees)
            || ($section === 'brouillons' && !$voitBrouillons)) {
            $section = $voitRejetees && ($rejetees->isNotEmpty() || !$voitBrouillons) ? 'rejetees' : 'brouillons';
        }

        return view('ecritures.a_reprendre', compact(
            'rejetees', 'motifs', 'brouillons', 'section', 'voitRejetees', 'voitBrouillons', 'exercice'
        ));
    }
}
