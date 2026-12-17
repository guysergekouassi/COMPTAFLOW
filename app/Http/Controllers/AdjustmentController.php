<?php

namespace App\Http\Controllers;

use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\CodeJournal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Support\ListeEcritures;

class AdjustmentController extends Controller
{
    /**
     * Détection de doublons : pièces (n° de saisie) de même date, même
     * journal et même montant total. Une pièce recopiée deux fois ressort
     * ainsi en un seul groupe, et on supprime la pièce en trop d'un coup
     * (toutes ses lignes), sans déséquilibrer la comptabilité.
     */
    public function duplicates(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);
        $exercice = ListeEcritures::exerciceCourant($activeCompanyId);

        $journals = CodeJournal::where('company_id', $activeCompanyId)->orderBy('code_journal')->get(['id', 'code_journal', 'intitule']);
        $groupes = collect();

        if ($exercice) {
            $base = EcritureComptable::where('company_id', $activeCompanyId)
                ->where('exercices_comptables_id', $exercice->id)
                ->where('statut', 'approved');

            if ($request->filled('journal_id')) {
                $base->where('code_journal_id', (int) $request->journal_id);
            }
            if ($request->filled('mois')) {
                $base->whereMonth('date', (int) $request->mois);
            }

            // Une ligne par pièce : sa date, son journal et son total.
            $pieces = (clone $base)
                ->select('n_saisie', DB::raw('MIN(date) as d'), DB::raw('MIN(code_journal_id) as j'), DB::raw('ROUND(SUM(debit), 2) as total'))
                ->groupBy('n_saisie');

            // Signature d'une pièce : date, journal, total au centime. Le
            // regroupement se fait ici plutôt qu'en SQL : comparer des totaux
            // calculés à des paramètres liés n'est pas fiable selon la base.
            $min = $request->filled('montant_min') ? (float) $request->montant_min : null;
            $piecesParSignature = DB::query()->fromSub($pieces, 'p')->get()
                ->filter(fn ($p) => $min === null || (float) $p->total >= $min)
                ->groupBy(fn ($p) => substr((string) $p->d, 0, 10) . '|' . $p->j . '|' . number_format((float) $p->total, 2, '.', ''))
                ->filter(fn ($g) => $g->count() > 1)
                ->sortKeysDesc()
                ->take(300);

            if ($piecesParSignature->isNotEmpty()) {
                $lignes = (clone $base)
                    ->with(['planComptable', 'planTiers', 'codeJournal', 'user'])
                    ->whereIn('n_saisie', $piecesParSignature->flatten(1)->pluck('n_saisie'))
                    ->orderBy('id')
                    ->get()
                    ->groupBy('n_saisie');

                $recherche = mb_strtolower(trim((string) $request->recherche));
                foreach ($piecesParSignature as $cle => $groupePieces) {
                    [$jour, , $total] = explode('|', $cle);
                    $saisies = collect($groupePieces)
                        ->map(fn ($p) => ['n_saisie' => $p->n_saisie, 'lignes' => $lignes[$p->n_saisie] ?? collect()])
                        ->filter(fn ($p) => $p['lignes']->isNotEmpty())
                        ->sortBy(fn ($p) => $p['lignes']->first()->created_at)
                        ->values();
                    if ($saisies->count() < 2) {
                        continue;
                    }
                    if ($recherche !== '') {
                        $trouve = $saisies->contains(fn ($p) => $p['lignes']->contains(fn ($l) => str_contains(mb_strtolower($l->description_operation . ' ' . $l->reference_piece . ' ' . $l->n_saisie . ' ' . ($l->planComptable->numero_de_compte ?? '')), $recherche)));
                        if (!$trouve) {
                            continue;
                        }
                    }
                    $groupes->push([
                        'date' => $jour,
                        'journal' => $saisies->first()['lignes']->first()->codeJournal,
                        'total' => (float) $total,
                        'pieces' => $saisies,
                    ]);
                }
            }
        }

        $vue = compact('groupes', 'journals', 'exercice');

        if ($request->header('X-Liste-Partielle')) {
            return response()->json([
                'groupes' => view('adjustment._doublons_groupes', $vue)->render(),
                'total' => $groupes->count(),
            ]);
        }

        return view('adjustment.duplicates', $vue);
    }

    /**
     * Page de modification par lot
     */
    public function bulkEdit(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);
        $exercice = ListeEcritures::exerciceCourant($activeCompanyId);

        $query = EcritureComptable::with(['planComptable', 'planTiers', 'codeJournal'])
            ->where('company_id', $activeCompanyId);

        if ($exercice) {
            $query->where('exercices_comptables_id', $exercice->id);
        } else {
            $query->whereRaw('1 = 0');
        }

        // Filtres (appliqués automatiquement par la page)
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('description_operation', 'like', "%$s%")
                    ->orWhere('reference_piece', 'like', "%$s%")
                    ->orWhere('n_saisie', 'like', "%$s%");
            });
        }
        if ($request->filled('compte')) {
            $compte = $request->compte;
            $query->where(function ($q) use ($compte) {
                $q->whereHas('planComptable', fn ($c) => $c->where('numero_de_compte', 'like', $compte . '%'))
                    ->orWhereHas('planTiers', fn ($t) => $t->where('numero_de_tiers', 'like', $compte . '%'));
            });
        }
        if ($request->filled('journal_id')) {
            $query->where('code_journal_id', (int) $request->journal_id);
        }
        if ($request->filled('date_start')) {
            $query->where('date', '>=', $request->date_start);
        }
        if ($request->filled('date_end')) {
            $query->where('date', '<=', $request->date_end);
        }

        $parPage = (int) $request->input('par_page', 100);
        if (!in_array($parPage, [50, 100, 250], true)) {
            $parPage = 100;
        }

        $entries = $query->orderBy('date', 'desc')->orderBy('n_saisie', 'desc')->orderBy('id')->paginate($parPage)->withQueryString();

        if ($request->header('X-Liste-Partielle')) {
            return response()->json([
                'lignes' => view('adjustment._bulk_lignes', compact('entries'))->render(),
                'pied' => view('adjustment._bulk_pied', compact('entries'))->render(),
                'total' => $entries->total(),
            ]);
        }

        $journals = CodeJournal::where('company_id', $activeCompanyId)->orderBy('code_journal')->get(['id', 'code_journal', 'intitule']);

        return view('adjustment.bulk_edit', compact('entries', 'journals', 'parPage'));
    }

    /**
     * Traitement de la modification par lot.
     *
     * Cloisonnement : seules les lignes de la société ouverte sont touchées,
     * même si des identifiants d'une autre société sont glissés dans la
     * requête ; le compte ou le tiers cible doit aussi appartenir à la société.
     */
    public function bulkUpdate(Request $request)
    {
        $champs = ['plan_comptable_id', 'plan_tiers_id', 'description_operation', 'reference_piece'];

        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:1000',
            'ids.*' => 'integer',
            'field' => 'required|in:' . implode(',', $champs),
            'value' => 'nullable|string|max:255',
        ], [
            'ids.required' => 'Sélectionnez au moins une écriture.',
            'field.in' => 'Champ non modifiable.',
        ]);

        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);
        $field = $validated['field'];
        $value = $validated['value'] ?? null;

        if ($field === 'plan_comptable_id') {
            $compte = PlanComptable::where('company_id', $activeCompanyId)->find((int) $value);
            if (!$compte) {
                return response()->json(['success' => false, 'message' => "Ce compte général n'appartient pas à l'entreprise courante."], 422);
            }
            $value = $compte->id;
        } elseif ($field === 'plan_tiers_id') {
            if ($value === null || $value === '' || $value === 'null') {
                $value = null;
            } else {
                $tiers = PlanTiers::where('company_id', $activeCompanyId)->find((int) $value);
                if (!$tiers) {
                    return response()->json(['success' => false, 'message' => "Ce tiers n'appartient pas à l'entreprise courante."], 422);
                }
                $value = $tiers->id;
            }
        } else {
            $value = trim((string) $value);
            if ($field === 'description_operation' && $value === '') {
                return response()->json(['success' => false, 'message' => 'Le libellé ne peut pas être vide.'], 422);
            }
        }

        $lignes = EcritureComptable::whereIn('id', array_unique(array_map('intval', $validated['ids'])))
            ->where('company_id', $activeCompanyId)
            ->get(['id', 'exercices_comptables_id']);

        if ($lignes->isEmpty()) {
            return response()->json(['success' => false, 'message' => "Aucune écriture correspondante n'a été trouvée pour cette entreprise."], 422);
        }

        $clotures = ExerciceComptable::whereIn('id', $lignes->pluck('exercices_comptables_id')->filter()->unique())
            ->where('cloturer', 1)
            ->pluck('id');
        if ($clotures->isNotEmpty()) {
            return response()->json(['success' => false, 'message' => "Modification impossible : certaines lignes appartiennent à un exercice clôturé."], 422);
        }

        try {
            $updated = DB::transaction(fn () => EcritureComptable::whereIn('id', $lignes->pluck('id'))
                ->where('company_id', $activeCompanyId)
                ->update([$field => $value]));

            return response()->json(['success' => true, 'message' => $updated . ' écriture(s) mise(s) à jour.', 'updated' => $updated]);
        } catch (\Exception $e) {
            Log::error('Modification par lot : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()], 500);
        }
    }

    /**
     * Page de réimputation (changement de numéro de compte)
     */
    public function reimputation(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);
        $exerciceId = session('current_exercice_id');

        $query = EcritureComptable::with(['planComptable', 'planTiers', 'codeJournal'])
            ->where('company_id', $activeCompanyId);

        if ($exerciceId) {
            $query->where('exercices_comptables_id', $exerciceId);
        }

        // Filtres
        if ($request->filled('compte_id')) {
            $query->where('plan_comptable_id', $request->compte_id);
        }

        if ($request->filled('journal_id')) {
            $query->where('code_journal_id', $request->journal_id);
        }

        if ($request->filled('date_start')) {
            $query->where('date', '>=', $request->date_start);
        }
        if ($request->filled('date_end')) {
            $query->where('date', '<=', $request->date_end);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('description_operation', 'like', "%$s%")
                  ->orWhere('reference_piece', 'like', "%$s%");
            });
        }

        $entries = $query->orderBy('date', 'desc')->paginate(50);
        $journals = CodeJournal::where('company_id', $activeCompanyId)->get();
        $comptes = PlanComptable::where('company_id', $activeCompanyId)->orderBy('numero_de_compte')->get();

        // Compte sélectionné pour l'affichage du filtre
        $selectedCompte = $request->filled('compte_id')
            ? PlanComptable::find($request->compte_id)
            : null;

        return view('adjustment.reimputation', compact(
            'entries', 'journals', 'comptes', 'selectedCompte'
        ));
    }

    /**
     * Appliquer la réimputation (changer le numéro de compte)
     *
     * Règles :
     *  - les écritures d'un exercice clôturé ne peuvent pas être réimputées ;
     *  - chaque lot est tracé dans le journal d'audit avec l'ancien compte de
     *    chaque ligne, ce qui permet de revenir en arrière si besoin.
     */
    /**
     * Page de copie : recopier des écritures vers un autre journal, d'autres mois.
     *
     * Beaucoup d'écritures reviennent à l'identique d'un mois sur l'autre. Les
     * ressaisir est long, et c'est autant d'occasions de se tromper. On choisit
     * ici le journal et le mois d'origine, on coche ce qu'on veut, puis on dit
     * où cela doit arriver. La règle de la copie elle-même tient dans le
     * service CopieDesEcritures.
     */
    public function copie(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);

        if (!$activeCompanyId) {
            return redirect()->route('accountant.space')
                ->with('error', "Ouvrez d'abord une comptabilité pour recopier des écritures.");
        }

        $journaux = CodeJournal::where('company_id', $activeCompanyId)
            ->orderBy('code_journal')->get();

        $mois = \App\Services\CopieDesEcritures::moisDisponibles($activeCompanyId);

        $journalSource = $request->integer('journal_source') ?: null;
        $moisSource = $request->input('mois_source') ?: null;

        // Rien de choisi : on ne devine pas, on attend. Afficher un journal au
        // hasard donnerait à croire que c'est celui qu'on va recopier.
        $pieces = ($journalSource && $moisSource)
            ? \App\Services\CopieDesEcritures::source($activeCompanyId, $journalSource, $moisSource)
            : collect();

        return view('adjustment.copie', compact(
            'journaux', 'mois', 'journalSource', 'moisSource', 'pieces'
        ));
    }

    /**
     * Ce que la copie produirait, avant de l'écrire.
     */
    public function apercuDeLaCopie(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);

        $donnees = $request->validate([
            'ids' => ['array'],
            'ids.*' => ['integer'],
            'journal_cible' => ['required', 'integer'],
            'mois_cibles' => ['array'],
            'mois_cibles.*' => ['string', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        return response()->json(\App\Services\CopieDesEcritures::apercu(
            (int) $activeCompanyId,
            $donnees['ids'] ?? [],
            (int) $donnees['journal_cible'],
            $donnees['mois_cibles'] ?? []
        ));
    }

    /**
     * Recopie pour de bon.
     */
    public function appliquerLaCopie(Request $request)
    {
        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);

        $donnees = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'journal_cible' => ['required', 'integer'],
            'mois_cibles' => ['required', 'array', 'min:1'],
            'mois_cibles.*' => ['string', 'regex:/^\d{4}-\d{2}$/'],
        ], [
            'ids.required' => "Cochez au moins une ligne à recopier.",
            'mois_cibles.required' => "Choisissez au moins un mois de destination.",
        ]);

        $issue = \App\Services\CopieDesEcritures::copier(
            (int) $activeCompanyId,
            $donnees['ids'],
            (int) $donnees['journal_cible'],
            $donnees['mois_cibles'],
            $user->id,
            $user
        );

        if ($issue['creees'] === 0) {
            $message = $issue['refus'] !== []
                ? implode(' ', $issue['refus'])
                : "Rien n'a été recopié : ces lignes sont déjà présentes à destination.";

            return back()->with('error', $message)->withInput();
        }

        $message = sprintf('%d ligne(s) recopiée(s) en %d pièce(s).',
            $issue['creees'], $issue['pieces']);

        if ($issue['passees'] > 0) {
            $message .= sprintf(' %d ligne(s) déjà présente(s) ont été passées.', $issue['passees']);
        }

        if ($issue['refus'] !== []) {
            $message .= ' ' . implode(' ', $issue['refus']);
        }

        return back()->with('success', $message);
    }

    public function applyReimputation(Request $request)
    {
        $request->validate([
            'ids'             => 'required|array|min:1',
            'ids.*'           => 'integer|exists:ecriture_comptables,id',
            'new_compte_id'   => 'required|exists:plan_comptables,id',
        ]);

        $user = Auth::user();
        $activeCompanyId = session('current_company_id', $user->company_id);

        $newCompte = PlanComptable::where('company_id', $activeCompanyId)
            ->find($request->new_compte_id);

        if (!$newCompte) {
            return response()->json([
                'success' => false,
                'message' => "Le compte de destination n'appartient pas à l'entreprise courante.",
            ], 422);
        }

        // Lignes réellement concernées (cloisonnement par entreprise)
        $ecritures = EcritureComptable::with('planComptable:id,numero_de_compte,intitule')
            ->whereIn('id', $request->ids)
            ->where('company_id', $activeCompanyId)
            ->get();

        if ($ecritures->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => "Aucune écriture correspondante n'a été trouvée pour cette entreprise.",
            ], 422);
        }

        // Blocage des exercices clôturés
        $exercicesClotures = ExerciceComptable::whereIn('id', $ecritures->pluck('exercices_comptables_id')->filter()->unique())
            ->where('cloturer', 1)
            ->pluck('intitule', 'id');

        if ($exercicesClotures->isNotEmpty()) {
            $bloquees = $ecritures->whereIn('exercices_comptables_id', $exercicesClotures->keys())->count();
            $libelles = implode(', ', array_filter($exercicesClotures->all()));

            return response()->json([
                'success' => false,
                'message' => "Réimputation impossible : {$bloquees} écriture(s) appartiennent à un exercice clôturé"
                    . ($libelles ? " ({$libelles})" : '')
                    . ". Rouvrez l'exercice avant de corriger ces écritures.",
            ], 422);
        }

        // Lignes déjà imputées sur le compte cible : rien à faire
        $aModifier = $ecritures->where('plan_comptable_id', '!=', $newCompte->id);

        if ($aModifier->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => "Les écritures sélectionnées sont déjà imputées sur le compte {$newCompte->numero_de_compte}.",
            ], 422);
        }

        try {
            DB::beginTransaction();

            $updated = EcritureComptable::whereIn('id', $aModifier->pluck('id'))
                ->where('company_id', $activeCompanyId)
                ->update(['plan_comptable_id' => $newCompte->id]);

            // Traçabilité : l'update de masse ne déclenche pas les events Eloquent,
            // le journal d'audit est donc alimenté explicitement.
            $this->logReimputation($request, $activeCompanyId, $aModifier, $newCompte, $updated);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "{$updated} écriture(s) réimputée(s) vers le compte {$newCompte->numero_de_compte} - {$newCompte->intitule}.",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Réimputation error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Enregistre le lot de réimputation dans le journal d'audit.
     * Le payload conserve l'ancien compte de chaque ligne pour permettre un retour arrière.
     */
    private function logReimputation(Request $request, $companyId, $ecritures, PlanComptable $newCompte, $updated)
    {
        $lignes = $ecritures->map(function ($e) {
            return [
                'ecriture_id'      => $e->id,
                'n_saisie'         => $e->n_saisie,
                'date'             => optional($e->date)->format('Y-m-d') ?? (string) $e->date,
                'ancien_compte_id' => $e->plan_comptable_id,
                'ancien_compte'    => $e->planComptable->numero_de_compte ?? null,
                'debit'            => $e->debit,
                'credit'           => $e->credit,
            ];
        })->values()->all();

        $anciensComptes = collect($lignes)->pluck('ancien_compte')->filter()->unique()->sort()->values();

        \App\Models\AuditLog::create([
            'user_id'     => Auth::id(),
            'company_id'  => $companyId,
            'action'      => 'REIMPUTATION',
            'model_type'  => EcritureComptable::class,
            'model_id'    => null,
            'description' => "Réimputation de {$updated} écriture(s) : "
                . ($anciensComptes->isNotEmpty() ? $anciensComptes->implode(', ') : 'compte inconnu')
                . " → {$newCompte->numero_de_compte} - {$newCompte->intitule}",
            'payload'     => [
                'nouveau_compte'  => [
                    'id'       => $newCompte->id,
                    'numero'   => $newCompte->numero_de_compte,
                    'intitule' => $newCompte->intitule,
                ],
                'anciens_comptes' => $anciensComptes->all(),
                'nb_ecritures'    => $updated,
                'lignes'          => $lignes,
            ],
            'ip_address'  => $request->ip(),
            'user_agent'  => $request->userAgent(),
        ]);
    }

    /**
     * Recherche AJAX pour autocomplétion (comptes et tiers)
     */
    public function searchReferences(Request $request)
    {
        $type = $request->input('type'); // 'account' or 'tier'
        $q = $request->input('q', '');
        $companyId = session('current_company_id', Auth::user()->company_id);

        if ($type === 'account') {
            $results = PlanComptable::where('company_id', $companyId)
                ->where(function($query) use ($q) {
                    $query->where('numero_de_compte', 'like', "$q%")
                          ->orWhere('intitule', 'like', "%$q%");
                })
                ->orderBy('numero_de_compte')
                ->limit(20)
                ->get()
                ->map(fn($item) => ['id' => $item->id, 'text' => $item->numero_de_compte . ' - ' . $item->intitule]);
        } else {
            $results = PlanTiers::where('company_id', $companyId)
                ->where(function($query) use ($q) {
                    $query->where('numero_de_tiers', 'like', "$q%")
                          ->orWhere('intitule', 'like', "%$q%");
                })
                ->orderBy('numero_de_tiers')
                ->limit(20)
                ->get()
                ->map(fn($item) => ['id' => $item->id, 'text' => $item->numero_de_tiers . ' - ' . $item->intitule]);
        }

        return response()->json($results);
    }
}
