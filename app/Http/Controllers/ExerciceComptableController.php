<?php

namespace App\Http\Controllers;

use App\Models\ExerciceComptable;
use App\Models\JournalSaisi;
use App\Models\CodeJournal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Services\AccountingReportingService;
use App\Services\ComptesDeResultat;
use App\Services\ExerciceActif;
use App\Services\ImmobilisationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\InternalNotification;
use App\Models\PlanComptable;

class ExerciceComptableController extends Controller
{
    protected $reportingService;
    protected $immobilisationService;

    public function __construct(AccountingReportingService $reportingService, ImmobilisationService $immobilisationService)
    {
        $this->middleware('auth');
        $this->reportingService = $reportingService;
        $this->immobilisationService = $immobilisationService;
    }
public function index()
{
    $user = Auth::user();

    if (!$user) {
        return redirect()->route('login');
    }

    // Récupérer l'ID de la société switchée
    $companyId = session('current_company_id', $user->company_id);

    if (!$companyId) {
        return redirect()->route('login')->with('error', 'Aucune entreprise associée.');
    }

    // Vérifier les échéances
    $this->checkUpcomingDeadlines($companyId);

    $exercices = ExerciceComptable::where('company_id', $companyId)
        ->orderBy('date_debut', 'desc')
        ->get()
        ->map(function ($exercice) {
            $exercice->nb_mois = $this->calculerNbMois($exercice->date_debut, $exercice->date_fin);
            return $exercice;
        });

    // RÉCUPÉRATION DES JOURNAUX
    $code_journaux = CodeJournal::withoutGlobalScopes()
        ->where('company_id', $companyId)
        ->get();
    
    // L'année active de la personne, la même que dans la barre latérale
    $exerciceActif = ExerciceActif::pour($companyId, $user);

    // IMPORTANT: On passe bien les 3 variables à la vue
    return view('exercice_comptable', compact('exercices', 'code_journaux', 'exerciceActif'));
}
    public function getData(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        // Utilisation de la session ici aussi pour que le tableau se mette à jour au switch
        $companyId = session('current_company_id', $user->company_id);

        if (!$companyId) {
            return response()->json(['data' => []]);
        }

        $query = ExerciceComptable::where('company_id', $companyId);

        if ($request->filled('date_debut')) {
            try {
                $dateDebut = Carbon::parse($request->input('date_debut'))->startOfDay();
                $query->whereDate('date_debut', '>=', $dateDebut);
            } catch (\Exception $e) {
                // Ignorer un format invalide
            }
        }

        if ($request->filled('date_fin')) {
            try {
                $dateFin = Carbon::parse($request->input('date_fin'))->endOfDay();
                $query->whereDate('date_fin', '<=', $dateFin);
            } catch (\Exception $e) {
                // Ignorer un format invalide
            }
        }

        // « Activé » : l'année sur laquelle la personne travaille, celle que
        // montre la barre latérale. « Par défaut » : celle de l'entreprise.
        $actif = ExerciceActif::pour($companyId, $user)?->id;
        $enEquipe = !ExerciceActif::seuleSurLeDossier($user, $companyId);

        $exercices = $query->orderBy('date_debut', 'desc')
            ->get()
            ->map(function ($exercice) use ($actif, $enEquipe) {
                $dateDebut = Carbon::parse($exercice->date_debut);
                $dateFin = Carbon::parse($exercice->date_fin);

                return [
                    'id' => $exercice->id,
                    // Chaînes "Y-m-d" pures : pas d'horodatage UTC, donc pas de décalage
                    // d'un jour à l'affichage selon le fuseau du navigateur.
                    'date_debut' => $dateDebut->format('Y-m-d'),
                    'date_fin' => $dateFin->format('Y-m-d'),
                    'date_debut_fr' => $dateDebut->format('d/m/Y'),
                    'date_fin_fr' => $dateFin->format('d/m/Y'),
                    // Repli pour les anciens exercices enregistrés sans intitulé
                    'intitule' => $exercice->intitule ?: $this->genererIntitule($dateDebut),
                    'nb_mois' => $this->calculerNbMois($exercice->date_debut, $exercice->date_fin),
                    'is_active' => (int) $exercice->id === (int) $actif,
                    'a_proposer_a_l_equipe' => $enEquipe && !$exercice->is_active && !$exercice->cloturer,
                    'nombre_journaux_saisis' => $exercice->nombre_journaux_saisis ?? 0,
                    'cloturer' => (bool) $exercice->cloturer,
                    'resultat_passe' => $this->resultatEstPasse($exercice)
                ];
            });

        return response()->json(['data' => $exercices]);
    }

    public function store(Request $request)
    {
        if (!Auth::user()->hasPermission('compta.create')) {
            return response()->json(['success' => false, 'message' => 'Action non autorisée : habilitation « Ouvrir un exercice comptable » requise.'], 403);
        }
        try {
            $user = Auth::user();
            $companyId = session('current_company_id', $user->company_id);

            $request->validate([
                'date_debut' => 'required|date',
                'date_fin' => 'required|date|after:date_debut',
            ], [
                'date_debut.required' => 'La date de début est obligatoire.',
                'date_fin.required' => 'La date de fin est obligatoire.',
                'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
            ]);

            // Dates normalisées : on ne garde que la partie calendaire (aucune heure,
            // donc aucun risque de glissement d'un jour au stockage ou à l'affichage).
            $dateDebut = Carbon::parse($request->date_debut)->startOfDay();
            $dateFin = Carbon::parse($request->date_fin)->startOfDay();

            // LOGIQUE DE RESTRICTION : On ne peut pas créer un exercice de plus que celui dans lequel nous sommes (+1 an max)
            $limitYear = Carbon::now()->year + 1;

            if ($dateDebut->year > $limitYear) {
                return response()->json([
                    'success' => false, 
                    'message' => "La logique comptable interdit de créer un exercice au-delà de l'année $limitYear."
                ], 422);
            }

            // VÉRIFICATION DES DOUBLONS
            // VÉRIFICATION DES CHEVAUCHEMENTS DE DATES
            // Logique : (DebutNEW <= FinEXISTING) ET (FinNEW >= DebutEXISTING)
            $overlap = ExerciceComptable::where('company_id', $companyId)
                ->where(function ($query) use ($dateDebut, $dateFin) {
                    $query->where('date_debut', '<=', $dateFin->format('Y-m-d'))
                          ->where('date_fin', '>=', $dateDebut->format('Y-m-d'));
                })
                ->first();

            if ($overlap) {
                return response()->json([
                    'success' => false,
                    'message' => "Impossible de créer cet exercice : Les dates chevauchent l'exercice existant \"{$overlap->intitule}\" ({$overlap->date_debut->format('d/m/Y')} au {$overlap->date_fin->format('d/m/Y')})."
                ], 422);
            }

            DB::beginTransaction();

            // Création de l'exercice
            $exercice = new ExerciceComptable();
            $exercice->date_debut = $dateDebut->format('Y-m-d');
            $exercice->date_fin = $dateFin->format('Y-m-d');

            // Génération automatique de l'intitulé (l'intitulé posté par le formulaire
            // est ignoré : seule l'année de la date de début fait foi)
            $exercice->intitule = $this->genererIntitule($dateDebut);
            $exercice->user_id = $user->id;
            $exercice->company_id = $companyId;
            $exercice->nombre_journaux_saisis = 0;
            $exercice->cloturer = 0;
            $exercice->is_active = 0; // Activé juste après, pour la personne qui le crée
            $exercice->save();

            if (method_exists($exercice, 'syncJournaux')) {
                $exercice->syncJournaux();
            }

            // Rattrapage des amortissements qui attendaient cet exercice
            if ($this->immobilisationService) {
                $this->immobilisationService->syncOrphanAmortissements($exercice);
            }

            // Un exercice créé est activé d'office : aucune étape de plus.
            ExerciceActif::garantirParDefaut($companyId);
            ExerciceActif::activer($exercice->refresh());

            DB::commit();

            $message = 'Exercice « ' . $exercice->intitule . ' » créé du '
                . $dateDebut->format('d/m/Y') . ' au ' . $dateFin->format('d/m/Y')
                . ' et activé : vous travaillez maintenant dessus.';

            if ($request->ajax() || $request->wantsJson()) {
                // La page se recharge (barre latérale comprise) et affiche ce message.
                session()->flash('success', $message);

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'exercice' => [
                        'id' => $exercice->id,
                        'intitule' => $exercice->intitule,
                        'date_debut' => $dateDebut->format('Y-m-d'),
                        'date_fin' => $dateFin->format('Y-m-d'),
                    ]
                ]);
            }

            return redirect()->route('exercice_comptable')->with('success', $message);

        } catch (ValidationException $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'errors' => $e->errors(),
                    'message' => 'Veuillez corriger les erreurs dans le formulaire.'
                ], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur insertion exercice : ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }

            return redirect()->back()->withInput()->with('error', 'Erreur lors de la création : ' . $e->getMessage());
        }
    }

    /**
     * Activer un exercice depuis la page des exercices : pour soi, comme dans
     * la barre latérale, et par défaut pour les personnes de l'entreprise qui
     * n'ont pas encore choisi d'année (sauf exercice clôturé : consultation).
     */
    public function activate($id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée.');
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exercice = ExerciceComptable::where('company_id', $companyId)->findOrFail($id);

        try {
            DB::transaction(function () use ($exercice) {
                if (!$exercice->cloturer) {
                    ExerciceActif::definirParDefaut($exercice);
                }
                ExerciceActif::activer($exercice);
            });
        } catch (\Exception $e) {
            Log::error('Activation exercice : ' . $e->getMessage());

            return back()->with('error', 'Erreur lors de l\'activation.');
        }

        return back()->with('success', $this->annonceActivation($exercice));
    }

    /** Ce que la personne lit après avoir basculé sur une année. */
    private function annonceActivation(ExerciceComptable $exercice): string
    {
        return "L'exercice « {$exercice->intitule} » est activé"
            . ($exercice->cloturer ? ' en consultation : il est clôturé, aucune écriture ne peut y être saisie.' : ' : vous travaillez maintenant dessus.');
    }

    /**
     * Basculer sur une année l'active, pour la personne qui bascule : il n'y a
     * rien à refaire dans la page des exercices (voir ExerciceActif).
     * Si $id = 0, la personne suit de nouveau l'exercice de l'entreprise.
     */
    public function switch($id)
    {
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        // Si l'utilisateur veut quitter le contexte d'exercice
        if ($id == 0 || $id == 'default') {
            ExerciceActif::oublierLeChoix($companyId);
            $exerciceActif = ExerciceActif::parDefaut($companyId);

            $message = $exerciceActif
                ? $this->annonceActivation($exerciceActif)
                : "Aucun exercice dans cette entreprise.";
            
            // Support AJAX
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'exercice' => $exerciceActif
                ]);
            }
            
            return back()->with('success', $message);
        }

        // Sinon, basculer vers l'exercice sélectionné
        $exercice = ExerciceComptable::where('id', $id)
            ->where('company_id', $companyId)
            ->first();

        if (!$exercice) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Exercice introuvable ou non autorisé.'
                ], 404);
            }
            return back()->with('error', 'Exercice introuvable ou non autorisé.');
        }

        ExerciceActif::activer($exercice);

        $message = $this->annonceActivation($exercice);
        
        // Support AJAX
        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'exercice' => $exercice
            ]);
        }

        return back()->with('success', $message);
    }


    /**
     * Passe l'écriture de résultat sans clôturer l'exercice.
     * Une saisie manuelle sur 1301/1309 est reconnue comme un passage déjà effectué.
     */
    public function passerResultat($id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée : habilitation « Exercice comptable » requise.');
        }

        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);
        $exercice = ExerciceComptable::where('company_id', $companyId)->findOrFail($id);

        if ($exercice->cloturer) {
            return back()->with('error', 'Impossible de passer le résultat : cet exercice est déjà clôturé.');
        }

        if (Carbon::parse($exercice->date_debut)->gt(now()->startOfDay())) {
            return back()->with('error', 'Impossible de passer le résultat avant la date de début de l’exercice.');
        }

        if (Carbon::parse($exercice->date_fin)->gt(now()->startOfDay())) {
            $ecrituresFutures = EcritureComptable::where('company_id', $companyId)
                ->where('exercices_comptables_id', $exercice->id)
                ->whereDate('date', '>', now()->toDateString())
                ->where(function ($q) {
                    $q->whereNull('statut')->orWhereNotIn('statut', ['rejected', 'refused']);
                })
                ->where(function ($q) {
                    $q->where('is_ran', false)->orWhereNull('is_ran');
                })
                ->exists();

            if ($ecrituresFutures) {
                return back()->with('error', "Le résultat ne peut pas être passé : des écritures sont datées après aujourd'hui. Corrigez leurs dates avant de calculer le résultat.");
            }
        }

        try {
            $resultat = DB::transaction(function () use ($exercice, $companyId, $user) {
                $exercice = ExerciceComptable::where('company_id', $companyId)
                    ->whereKey($exercice->id)->lockForUpdate()->firstOrFail();

                if ($this->resultatEstPasse($exercice)) {
                    throw new \RuntimeException("L'écriture de résultat a déjà été passée pour cet exercice.");
                }

                $resultatData = $this->reportingService->getSIGData($exercice->id, $companyId);
                $montant = round((float) ($resultatData['resultat_net'] ?? 0), 2);

                // Le passage du résultat est une écriture d'OD, distincte du report à nouveau.
                $journal = CodeJournal::where('company_id', $companyId)
                    ->where('code_journal', 'OD')
                    ->first();

                if (!$journal) {
                    $journal = CodeJournal::create([
                        'company_id' => $companyId,
                        'code_journal' => 'OD',
                        'intitule' => 'OPÉRATIONS DIVERSES',
                        'type' => 'Opérations Diverses',
                        'traitement_analytique' => 0,
                        'user_id' => $user->id,
                    ]);
                }

                $date = Carbon::parse($exercice->date_fin)->startOfDay();
                if ($date->gt(now()->startOfDay())) {
                    $date = now()->startOfDay();
                }
                $journalSaisi = JournalSaisi::firstOrCreate([
                    'annee' => $date->year,
                    'mois' => $date->month,
                    'exercices_comptables_id' => $exercice->id,
                    'code_journals_id' => $journal->id,
                    'company_id' => $companyId,
                ], ['user_id' => $user->id]);

                if (abs($montant) < 0.01) {
                    $exercice->update(['resultat_passe' => true, 'resultat_passe_le' => now()]);
                    return ['montant' => 0.0, 'sans_ligne' => true];
                }

                $compte = ComptesDeResultat::pourOuCreer($companyId, $montant, $user->id);
                $sens = ComptesDeResultat::sens($montant);

                // Numéro spécial identique à la référence, basé sur l'année de l'exercice
                // (et non sur l'année de la date réelle de passage).
                $numeroResultat = 'RESULTAT-' . Carbon::parse($exercice->date_fin)->format('Y');

                EcritureComptable::create([
                    'date' => $date->toDateString(),
                    'n_saisie' => $numeroResultat,
                    'n_saisie_user' => $numeroResultat,
                    'description_operation' => 'AFFECTATION DU RESULTAT ' . $exercice->intitule,
                    'reference_piece' => $numeroResultat,
                    'plan_comptable_id' => $compte->id,
                    'code_journal_id' => $journal->id,
                    'exercices_comptables_id' => $exercice->id,
                    'journaux_saisis_id' => $journalSaisi->id,
                    'debit' => $sens['debit'],
                    'credit' => $sens['credit'],
                    'company_id' => $companyId,
                    'user_id' => $user->id,
                    'is_ran' => false,
                    'plan_analytique' => 0,
                    'statut' => 'approved',
                ]);

                $exercice->update(['resultat_passe' => true, 'resultat_passe_le' => now()]);
                return ['montant' => $montant, 'sans_ligne' => false];
            }, 5);

            $message = $resultat['sans_ligne']
                ? 'Le résultat de cet exercice est nul : aucun mouvement comptable n’était nécessaire. Le passage est enregistré.'
                : ComptesDeResultat::annonce($resultat['montant']) . ' L’exercice reste ouvert.';

            return back()->with('success', $message);
        } catch (\Throwable $e) {
            Log::warning('Passage de résultat refusé', [
                'exercice_id' => $exercice->id,
                'company_id' => $companyId,
                'erreur' => $e->getMessage(),
            ]);
            return back()->with('error', $e->getMessage());
        }
    }

    public function cloturer($id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée : habilitation « Exercice comptable » requise.');
        }

        $exercice = ExerciceComptable::findOrFail($id);
        $companyId = $exercice->company_id;

        if ($exercice->cloturer) {
            return back()->with('error', 'L\'exercice est déjà clôturé.');
        }

        if (Carbon::parse($exercice->date_debut)->gt(now()->startOfDay())) {
            return back()->with('error', 'Impossible de clôturer un exercice avant sa date de début.');
        }

        // La clôture anticipée est autorisée : les écritures en attente restent bloquantes.
        // Vérification des écritures en attente
        $pendingEntries = EcritureComptable::where('exercices_comptables_id', $exercice->id)
            ->where('company_id', $companyId)
            ->where('statut', 'pending')
            ->count();
            
        if ($pendingEntries > 0) {
            return back()->with('error', "Sécurité : Il reste $pendingEntries écritures en attente de validation. Veuillez les traiter avant la clôture.");
        }

        if (!$this->resultatEstPasse($exercice)) {
            return back()->with('error', "Veuillez d'abord passer l'écriture de résultat avec le bouton dédié avant de clôturer l'exercice.");
        }

        try {
            DB::beginTransaction();

            // Si la clôture est anticipée, la date réelle de fin devient aujourd'hui.
            // Aucune écriture future ne doit rester dans l'exercice raccourci.
            $dateCloture = now()->startOfDay();
            $dateFinPrevue = Carbon::parse($exercice->date_fin)->startOfDay();
            $clotureAnticipee = $dateFinPrevue->gt($dateCloture);

            if ($clotureAnticipee) {
                $ecrituresFutures = EcritureComptable::where('company_id', $companyId)
                    ->where('exercices_comptables_id', $exercice->id)
                    ->whereDate('date', '>', $dateCloture->toDateString())
                    ->where(function ($q) {
                        $q->whereNull('statut')->orWhereNotIn('statut', ['rejected', 'refused']);
                    })
                    ->where(function ($q) {
                        $q->where('is_ran', false)->orWhereNull('is_ran');
                    })
                    ->exists();

                if ($ecrituresFutures) {
                    DB::rollBack();
                    return back()->with('error', "La clôture anticipée est impossible : l'exercice contient des écritures datées après aujourd'hui. Corrigez leurs dates ou leur exercice avant de clôturer.");
                }

                $exercice->update(['date_fin' => $dateCloture->toDateString()]);
                $exercice->refresh();
            }

            // Chercher ou créer l'exercice suivant à partir du lendemain réel.
            $debutNext = Carbon::parse($exercice->date_fin)->addDay()->startOfDay();
            $nextExercice = ExerciceComptable::where('company_id', $companyId)
                ->where('date_debut', '>=', $debutNext->toDateString())
                ->orderBy('date_debut', 'asc')
                ->first();

            if ($nextExercice) {
                if ($nextExercice->cloturer) {
                    DB::rollBack();
                    return back()->with('error', "L'exercice suivant est déjà clôturé. Vérifiez sa période avant de clôturer celui-ci.");
                }

                $debutExistant = Carbon::parse($nextExercice->date_debut)->startOfDay();

                if ($clotureAnticipee && $debutExistant->gt($debutNext)) {
                    $aDesEcritures = EcritureComptable::where('company_id', $companyId)
                        ->where('exercices_comptables_id', $nextExercice->id)
                        ->exists();

                    if ($nextExercice->cloturer || $aDesEcritures) {
                        DB::rollBack();
                        return back()->with('error', "Un exercice suivant existe déjà avec des écritures ou est clôturé. Ajustez ses dates avant la clôture anticipée.");
                    }

                    $finExistante = Carbon::parse($nextExercice->date_fin)->startOfDay();
                    $dureePeriodeJours = max(1, $debutExistant->diffInDays($finExistante) + 1);
                    $finNext = $debutNext->copy()->addDays($dureePeriodeJours - 1);
                    $chevauchement = ExerciceComptable::where('company_id', $companyId)
                        ->where('id', '!=', $exercice->id)
                        ->where('id', '!=', $nextExercice->id)
                        ->whereDate('date_debut', '<=', $finNext->toDateString())
                        ->whereDate('date_fin', '>=', $debutNext->toDateString())
                        ->exists();

                    if ($chevauchement) {
                        DB::rollBack();
                        return back()->with('error', "Un autre exercice chevauche les nouvelles dates. Ajustez les périodes avant la clôture anticipée.");
                    }

                    $nextExercice->update([
                        'intitule' => 'EXERCICE ' . $debutNext->year,
                        'date_debut' => $debutNext->toDateString(),
                        'date_fin' => $finNext->toDateString(),
                    ]);
                    $nextExercice->refresh();
                }

                $finNextEffective = Carbon::parse($nextExercice->date_fin)->startOfDay();
                $chevauchementAutre = ExerciceComptable::where('company_id', $companyId)
                    ->where('id', '!=', $exercice->id)
                    ->where('id', '!=', $nextExercice->id)
                    ->whereDate('date_debut', '<=', $finNextEffective->toDateString())
                    ->whereDate('date_fin', '>=', $debutNext->toDateString())
                    ->exists();

                if ($chevauchementAutre) {
                    DB::rollBack();
                    return back()->with('error', "Un autre exercice chevauche la période du nouvel exercice. Ajustez les dates avant la clôture.");
                }
            } else {
                $finNext = $debutNext->copy()->addYear()->subDay();
                $chevauchement = ExerciceComptable::where('company_id', $companyId)
                    ->where('id', '!=', $exercice->id)
                    ->whereDate('date_debut', '<=', $finNext->toDateString())
                    ->whereDate('date_fin', '>=', $debutNext->toDateString())
                    ->exists();

                if ($chevauchement) {
                    DB::rollBack();
                    return back()->with('error', "Un autre exercice chevauche les dates du nouvel exercice. Ajustez les périodes avant de clôturer.");
                }

                $nextExercice = ExerciceComptable::create([
                    'company_id' => $companyId,
                    'intitule' => 'EXERCICE ' . $debutNext->year,
                    'date_debut' => $debutNext,
                    'date_fin' => $finNext,
                    'is_active' => 0,
                    'cloturer' => 0,
                    'user_id' => Auth::id()
                ]);
            }

            // Identifier ou créer le journal RAN
            $journalRan = CodeJournal::where('company_id', $companyId)
                ->where(function($q) {
                    $q->where('code_journal', 'RAN')->orWhere('code_journal', 'REP');
                })->first();

            if (!$journalRan) {
                $journalRan = CodeJournal::create([
                    'company_id' => $companyId,
                    'code_journal' => 'RAN',
                    'intitule' => 'REPORT À NOUVEAU',
                    'type' => 'Opérations Diverses',
                    'traitement_analytique' => 0,
                    'user_id' => Auth::id()
                ]);
            }

            // 6. Récupérer tous les soldes des comptes de bilan (Classes 1 à 5)
            $ecritures = EcritureComptable::where('exercices_comptables_id', $exercice->id)
                ->where('company_id', $companyId)
                ->with('planComptable')
                ->get();

            $soldes = [];
            foreach ($ecritures as $ec) {
                if (!$ec->planComptable) continue;
                $num = $ec->planComptable->numero_de_compte;
                if (in_array($num[0], ['1', '2', '3', '4', '5'])) {
                    $soldes[$ec->plan_comptable_id] = ($soldes[$ec->plan_comptable_id] ?? 0) + ($ec->debit - $ec->credit);
                }
            }

            // L'écriture de résultat a déjà été passée séparément dans l'exercice
            // d'origine. Les soldes 1301/1309 sont reportés comme les autres
            // comptes de bilan, sans créer une seconde écriture.

            // 7. Générer les écritures de RAN dans le nouvel exercice
            $nSaisie = 'RAN-' . $exercice->date_fin->format('Y');
            foreach ($soldes as $planId => $solde) {
                if (abs($solde) < 0.01) continue;

                EcritureComptable::create([
                    'date' => $nextExercice->date_debut,
                    'n_saisie' => $nSaisie,
                    'description_operation' => 'REPORT À NOUVEAU ' . $exercice->intitule,
                    'reference_piece' => 'RAN-' . $exercice->id,
                    'plan_comptable_id' => $planId,
                    'code_journal_id' => $journalRan->id,
                    'exercices_comptables_id' => $nextExercice->id,
                    'debit' => $solde > 0 ? $solde : 0,
                    'credit' => $solde < 0 ? abs($solde) : 0,
                    'company_id' => $companyId,
                    'user_id' => Auth::id(),
                    'is_ran' => true,
                    'plan_analytique' => 0, // Ajouté pour corriger l'erreur SQL (pas de valeur par défaut)
                    'statut' => 'approved' // Directement validé pour le RAN
                ]);
            }

            // 8. Marquer comme clôturé
            $exercice->update(['cloturer' => 1]);

            // L'exercice suivant est activé d'office, sans passer par la page.
            ExerciceActif::apresCloture($exercice, $nextExercice);

            DB::commit();
            return back()->with('success', 'Exercice clôturé avec succès. L\'exercice ' . $nextExercice->intitule . ' a reçu les reports à nouveau et il est maintenant activé.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur clôture exercice : ' . $e->getMessage());
            return back()->with('error', 'Erreur lors de la clôture : ' . $e->getMessage());
        }
    }

    public function reouvrir($id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée.');
        }

        $exercice = ExerciceComptable::findOrFail($id);
        $companyId = $exercice->company_id;

        if (!$exercice->cloturer) {
            return back()->with('error', 'L\'exercice est déjà ouvert.');
        }

        try {
            DB::beginTransaction();

            // 1. Supprimer les écritures de RAN générées dans l'exercice suivant
            $referencePiece = 'RAN-' . $exercice->id;
            EcritureComptable::where('company_id', $companyId)
                ->where('reference_piece', $referencePiece)
                ->where('is_ran', true)
                ->delete();

            // 2. Marquer l'exercice comme ouvert
            $exercice->update(['cloturer' => 0]);

            DB::commit();
            
            // Notification de réouverture (sender_id est obligatoire en base :
            // sans lui l'insertion échoue en mode SQL strict et casse la page)
            InternalNotification::create([
                'title' => 'Réouverture d\'exercice',
                'message' => "L'exercice " . $exercice->intitule . " a été réouvert par " . Auth::user()->name,
                'type' => 'warning',
                'sender_id' => Auth::id(),
                'receiver_id' => Auth::id(), // À adapter selon qui doit recevoir
                'company_id' => $companyId
            ]);

            return back()->with('success', 'Exercice réouvert avec succès. Les reports à nouveau correspondants ont été supprimés.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur réouverture exercice : ' . $e->getMessage());
            return back()->with('error', 'Erreur lors de la réouverture : ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée : habilitation « Exercice comptable » requise.');
        }
        $exercice = ExerciceComptable::findOrFail($id);
        $companyId = $exercice->company_id;
        $exercice->delete();
        ExerciceActif::garantirParDefaut($companyId);

        return redirect()->back()->with('success', 'L\'exercice comptable a été supprimé avec succès.');
    }

    /**
     * Les anciennes pages « détail » et « modification » d'un exercice n'ont
     * plus de vue : tout se fait dans la liste des exercices (fenêtres). Les
     * anciennes adresses y ramènent au lieu d'une erreur serveur.
     */
    public function show($id)
    {
        return redirect()->route('exercice_comptable');
    }

    public function edit($id)
    {
        return redirect()->route('exercice_comptable');
    }

    public function update(Request $request, $id)
    {
        if (!Auth::user()->hasPermission('exercice_comptable')) {
            return back()->with('error', 'Action non autorisée : habilitation « Exercice comptable » requise.');
        }
        $user = Auth::user();
        $companyId = session('current_company_id', $user->company_id);

        $exercice = ExerciceComptable::where('id', $id)
            ->where('company_id', $companyId)
            ->firstOrFail();

        // Empêcher la mise à jour si l'exercice est clôturé
        if ($exercice->cloturer) {
            return back()->with('error', 'Impossible de modifier un exercice clôturé.');
        }

        $request->validate([
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
        ], [
            'date_fin.after' => 'La date de fin doit être postérieure à la date de début.',
        ]);

        $dateDebut = Carbon::parse($request->date_debut)->startOfDay();
        $dateFin = Carbon::parse($request->date_fin)->startOfDay();

        // On ne met à jour que les colonnes maîtrisées ici : l'intitulé reste dérivé
        // de l'année de début, comme à la création.
        $exercice->update([
            'date_debut' => $dateDebut->format('Y-m-d'),
            'date_fin' => $dateFin->format('Y-m-d'),
            'intitule' => $this->genererIntitule($dateDebut),
        ]);

        return redirect()->route('exercice_comptable')
            ->with('success', 'Exercice mis à jour avec succès.');
    }

    /**
     * Durée de l'exercice en mois, bornes incluses.
     * Ex : 01/01/2026 -> 31/12/2026 = 12 mois (et non 11).
     */
    private function calculerNbMois($dateDebut, $dateFin)
    {
        $debut = Carbon::parse($dateDebut)->startOfDay();
        $fin = Carbon::parse($dateFin)->startOfDay()->addDay();

        $mois = (int) $debut->diffInMonths($fin);

        return $mois > 0 ? $mois : 1; // Minimum 1 mois
    }

    /**
     * Intitulé normalisé d'un exercice, toujours basé sur l'année de la date de début.
     * Le calcul est fait ici (côté serveur) et non dans le navigateur, afin qu'aucun
     * fuseau horaire client ne puisse décaler l'année.
     */
    private function genererIntitule($dateDebut)
    {
        return 'EXERCICE ' . Carbon::parse($dateDebut)->year;
    }

    private function checkUpcomingDeadlines($companyId)
    {
        $activeExercice = ExerciceComptable::where('company_id', $companyId)
            ->where('cloturer', 0)
            ->where('is_active', 1)
            ->first();

        if ($activeExercice) {
            $dateFin = Carbon::parse($activeExercice->date_fin);
            $daysRemaining = (int) now()->diffInDays($dateFin, false);

            if ($daysRemaining <= 30 && $daysRemaining >= -1) {
                $exists = InternalNotification::where('company_id', $companyId)
                    ->where('receiver_id', Auth::id())
                    ->where('title', 'Échéance d\'exercice')
                    ->whereDate('created_at', now()->toDateString())
                    ->exists();

                if (!$exists) {
                    $type = 'warning';
                    $msg = "L'exercice '{$activeExercice->intitule}' se termine bientôt (J-{$daysRemaining}).";
                    if ($daysRemaining <= 7) $type = 'danger';
                    if ($daysRemaining < 0) $msg = "L'exercice '{$activeExercice->intitule}' est arrivé à échéance le " . $dateFin->format('d/m/Y') . ".";

                    // sender_id est obligatoire en base : une notification d'échéance
                    // sans expéditeur faisait planter l'affichage de la page.
                    // Un incident sur la notification ne doit jamais empêcher
                    // la consultation des exercices.
                    try {
                        InternalNotification::create([
                            'title' => 'Échéance d\'exercice',
                            'message' => $msg,
                            'type' => $type,
                            'sender_id' => Auth::id(),
                            'receiver_id' => Auth::id(),
                            'company_id' => $companyId
                        ]);
                    } catch (\Exception $e) {
                        Log::warning('Notification échéance exercice non créée : ' . $e->getMessage());
                    }
                }
            }
        }
    }
    /** Le résultat a-t-il déjà été passé manuellement ou par le bouton dédié ? */
    private function resultatEstPasse(ExerciceComptable $exercice): bool
    {
        if ((bool) $exercice->resultat_passe) {
            return true;
        }

        return EcritureComptable::where('company_id', $exercice->company_id)
            ->where('exercices_comptables_id', $exercice->id)
            ->where(function ($q) {
                $q->whereNull('statut')->orWhereNotIn('statut', ['rejected', 'refused']);
            })
            ->where(function ($q) {
                $q->where('is_ran', false)->orWhereNull('is_ran');
            })
            ->whereHas('planComptable', function ($q) {
                $q->where('numero_de_compte', 'like', '1301%')
                    ->orWhere('numero_de_compte', 'like', '1309%');
            })
            ->exists();
    }
}
