<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\AuditLog;
use App\Models\Cabinet;
use App\Models\Company;
use App\Models\OffreAbonnement;
use App\Services\Abonnements\GestionAbonnements;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;

/**
 * Page « Abonnements » du super admin (Pilotage).
 *
 * Les titulaires sont les cabinets et les entreprises indépendantes. Les
 * dossiers d'un cabinet n'apparaissent pas comme titulaires : ils sont
 * comptés sous leur cabinet, dont l'abonnement les couvre.
 */
class SuperAdminAbonnementController extends Controller
{
    private const FILTRES = ['tous', 'cabinets', 'entreprises', 'essais', 'proches', 'echus', 'sans'];

    private const ETATS_ESSAI = ['essai_indetermine', 'essai'];

    public function __construct(private GestionAbonnements $gestion)
    {
    }

    public function index(Request $request)
    {
        $filtre = in_array($request->input('filtre'), self::FILTRES, true) ? $request->input('filtre') : 'tous';
        $recherche = trim((string) $request->input('q', ''));

        if (!GestionAbonnements::disponible()) {
            return view('superadmin.abonnements.index', [
                'indisponible' => true, 'lignes' => collect(), 'kpi' => $this->gestion->indicateurs(),
                'filtre' => $filtre, 'recherche' => $recherche, 'offres' => collect(), 'compteurs' => [],
                'tousTitulaires' => collect(),
            ]);
        }

        $lignes = $this->titulaires();

        $compteurs = [
            'tous' => $lignes->count(),
            'cabinets' => $lignes->where('type', 'cabinet')->count(),
            'entreprises' => $lignes->where('type', 'entreprise')->count(),
            'essais' => $lignes->whereIn('etat', self::ETATS_ESSAI)->count(),
            'proches' => $lignes->where('etat', 'proche')->count(),
            'echus' => $lignes->whereIn('etat', ['echu', 'bloque'])->count(),
            'sans' => $lignes->where('etat', 'aucun')->count(),
        ];

        // Liste complète (non filtrée) pour la modale « Basculer vers une offre ».
        $tousTitulaires = $lignes->map(fn ($l) => [
            'cle' => $l['type'] . ':' . $l['id'],
            'type' => $l['type'],
            'nom' => $l['nom'],
            'detail' => $l['detail'],
            'etat' => $l['etat'],
            'libelle_etat' => Abonnement::libelleEtat($l['etat']),
            'offre' => $l['abonnement']?->libelleOffre() ?? 'Sans abonnement',
        ])->sortBy(fn ($t) => [$t['type'] === 'cabinet' ? 0 : 1, mb_strtolower($t['nom'])])->values();

        $lignes = $lignes->filter(function ($l) use ($filtre, $recherche) {
            $ok = match ($filtre) {
                'cabinets' => $l['type'] === 'cabinet',
                'entreprises' => $l['type'] === 'entreprise',
                'essais' => in_array($l['etat'], self::ETATS_ESSAI, true),
                'proches' => $l['etat'] === 'proche',
                'echus' => in_array($l['etat'], ['echu', 'bloque'], true),
                'sans' => $l['etat'] === 'aucun',
                default => true,
            };
            if ($ok && $recherche !== '') {
                $ok = str_contains(mb_strtolower($l['nom'] . ' ' . $l['detail']), mb_strtolower($recherche));
            }

            return $ok;
        })->sortBy(fn ($l) => [$l['ordre'], $l['echeance_tri'], mb_strtolower($l['nom'])])->values();

        $parPage = 25;
        $page = max(1, (int) $request->input('page', 1));
        $paginees = new LengthAwarePaginator(
            $lignes->forPage($page, $parPage)->values(), $lignes->count(), $parPage, $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('superadmin.abonnements.index', [
            'indisponible' => false,
            'lignes' => $paginees,
            'kpi' => $this->gestion->indicateurs(),
            'filtre' => $filtre,
            'recherche' => $recherche,
            'compteurs' => $compteurs,
            'tousTitulaires' => $tousTitulaires,
            'offres' => OffreAbonnement::actives()->orderBy('cible')->orderBy('niveau')->get(),
        ]);
    }

    public function activer(Request $request)
    {
        $donnees = $request->validate([
            'titulaire' => ['required', 'regex:/^(cabinet|entreprise):\d+$/'],
            'offre_id' => ['required', 'integer'],
            'periodicite' => ['required', 'in:mensuel,annuel'],
            'date_debut' => ['nullable', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], GestionAbonnements::messagesDeChoix() + ['titulaire.required' => 'Titulaire inconnu.']);

        [$type, $id] = explode(':', $donnees['titulaire']);
        $id = (int) $id;

        if ($type === 'cabinet') {
            $cabinet = Cabinet::find($id);
            if (!$cabinet) {
                return back()->with('error', 'Cabinet introuvable.');
            }
            $abonnement = $this->gestion->souscrireCabinet($cabinet, $donnees);
            $nom = $cabinet->nom;
        } else {
            $company = Company::find($id);
            if (!$company) {
                return back()->with('error', 'Entreprise introuvable.');
            }
            if ($company->cabinet_id) {
                return back()->with('error', $company->company_name . ' est un dossier de cabinet : c\'est le cabinet qui s\'abonne pour elle.');
            }
            $abonnement = $this->gestion->souscrire($company, $donnees + ['date_debut_abonnement' => $donnees['date_debut'] ?? null]);
            $nom = $company->company_name;
        }

        $this->tracer($abonnement, 'Activation de l\'abonnement de ' . $nom);

        return redirect()->route('superadmin.abonnements.index', $request->only('filtre', 'q'))->with('success',
            'Abonnement activé pour ' . $nom . ' : ' . ($abonnement->offre->nom ?? '') . ', '
            . mb_strtolower(Abonnement::PERIODICITES[$abonnement->periodicite]) . ', échéance le '
            . $abonnement->date_echeance->format('d/m/Y') . '.');
    }

    public function renouveler(Request $request, Abonnement $abonnement)
    {
        $donnees = $request->validate([
            'offre_id' => ['required', 'integer'],
            'periodicite' => ['required', 'in:mensuel,annuel'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], GestionAbonnements::messagesDeChoix());

        $reactivation = $abonnement->estBloque();
        $abonnement = $this->gestion->renouveler($abonnement, $donnees);
        $nom = $abonnement->nomTitulaire();

        $this->tracer($abonnement, ($reactivation ? 'Réactivation' : 'Réabonnement') . ' de ' . $nom);

        return redirect()->route('superadmin.abonnements.index', $request->only('filtre', 'q'))->with('success',
            ($reactivation ? 'Abonnement réactivé' : 'Réabonnement enregistré') . ' pour ' . $nom
            . ' : nouvelle échéance le ' . $abonnement->date_echeance->format('d/m/Y') . '.');
    }

    public function bloquer(Request $request, Abonnement $abonnement)
    {
        $donnees = $request->validate(
            ['motif' => ['required', 'string', 'max:255']],
            ['motif.required' => 'Indiquez le motif du blocage : il est affiché au titulaire.']
        );

        $this->gestion->bloquer($abonnement, $donnees['motif']);
        $this->tracer($abonnement, 'Blocage manuel de l\'abonnement de ' . $abonnement->nomTitulaire());

        $portee = $abonnement->estCabinet() ? 'le cabinet et tous ses dossiers sont coupés' : 'l\'entreprise est coupée';

        return redirect()->route('superadmin.abonnements.index', $request->only('filtre', 'q'))
            ->with('success', $abonnement->nomTitulaire() . ' : accès bloqué, ' . $portee . '.');
    }

    public function debloquer(Request $request, Abonnement $abonnement)
    {
        $this->gestion->debloquer($abonnement);
        $this->tracer($abonnement, 'Levée du blocage manuel de ' . $abonnement->nomTitulaire());

        $message = $abonnement->estEchu()
            ? 'Blocage manuel levé, mais l\'échéance est dépassée : réactivez l\'abonnement pour rouvrir l\'accès.'
            : 'Blocage levé : l\'accès est rouvert.';

        return redirect()->route('superadmin.abonnements.index', $request->only('filtre', 'q'))
            ->with($abonnement->estEchu() ? 'info' : 'success', $abonnement->nomTitulaire() . ' : ' . $message);
    }

    /**
     * Bascule groupée : les titulaires cochés (cabinets et/ou entreprises
     * indépendantes) passent sur l'offre choisie pour leur type, avec la
     * même périodicité et la même date de début. Chaque client est prévenu.
     */
    public function basculer(Request $request)
    {
        $donnees = $request->validate([
            'titulaires' => ['required', 'array', 'min:1'],
            'titulaires.*' => ['string', 'regex:/^(cabinet|entreprise):\d+$/'],
            'offre_cabinet_id' => ['nullable', 'integer'],
            'offre_entreprise_id' => ['nullable', 'integer'],
            'periodicite' => ['required', 'in:mensuel,annuel'],
            'date_debut' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
        ], [
            'titulaires.required' => 'Sélectionnez au moins un cabinet ou une entreprise.',
            'titulaires.min' => 'Sélectionnez au moins un cabinet ou une entreprise.',
            'periodicite.required' => 'Choisissez le paiement mensuel ou annuel.',
            'date_debut.required' => 'Indiquez la date de début.',
            'date_debut.date' => 'La date de début n\'est pas valide.',
        ]);

        $cles = collect($donnees['titulaires'])->unique()->map(fn ($c) => explode(':', $c))
            ->map(fn ($p) => ['type' => $p[0], 'id' => (int) $p[1]]);

        $offres = [];
        foreach (['cabinet' => 'offre_cabinet_id', 'entreprise' => 'offre_entreprise_id'] as $type => $champ) {
            if ($cles->where('type', $type)->isEmpty()) {
                continue;
            }
            if (empty($donnees[$champ])) {
                return back()->withInput()->withErrors([$champ => $type === 'cabinet'
                    ? 'Choisissez l\'offre des cabinets sélectionnés.'
                    : 'Choisissez l\'offre des entreprises sélectionnées.']);
            }
            try {
                $offres[$type] = $this->gestion->offreValide($donnees[$champ], $type);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return back()->withInput()->withErrors([$champ => $e->validator->errors()->first()]);
            }
        }

        $faits = [];
        $ignores = [];
        foreach ($cles as $cle) {
            if ($cle['type'] === 'cabinet') {
                $nom = Cabinet::whereKey($cle['id'])->value('nom');
            } else {
                $company = Company::find($cle['id']);
                $nom = $company && !$company->cabinet_id ? $company->company_name : null;
            }
            if (!$nom) {
                $ignores[] = $cle['type'] . ' n°' . $cle['id'];
                continue;
            }

            $abonnement = $this->gestion->basculer($cle['type'], $cle['id'], $offres[$cle['type']], [
                'offre_id' => $offres[$cle['type']]->id,
                'periodicite' => $donnees['periodicite'],
                'date_debut' => $donnees['date_debut'],
                'reference' => $donnees['reference'] ?? null,
            ]);
            $this->tracer($abonnement, 'Bascule de ' . $nom . ' vers l\'offre ' . $offres[$cle['type']]->nom);
            $faits[] = $nom;
        }

        $message = count($faits) . ' compte(s) basculé(s), paiement '
            . mb_strtolower(Abonnement::PERIODICITES[$donnees['periodicite']]) . ' à partir du '
            . \Illuminate\Support\Carbon::parse($donnees['date_debut'])->format('d/m/Y') . ' : '
            . implode(', ', array_slice($faits, 0, 8)) . (count($faits) > 8 ? '…' : '') . '. Chaque client a été prévenu.';
        if ($ignores) {
            $message .= ' Ignoré(s) (introuvable ou dossier de cabinet) : ' . implode(', ', $ignores) . '.';
        }

        return redirect()->route('superadmin.abonnements.index', $request->only('filtre', 'q'))
            ->with($faits ? 'success' : 'error', $message);
    }

    /** Tous les titulaires : cabinets et entreprises indépendantes, abonnés ou non. */
    private function titulaires()
    {
        $abonnements = Abonnement::with(['offre', 'periodes.offre'])->get();
        $parCabinet = $abonnements->where('titulaire_type', 'cabinet')->keyBy('cabinet_id');
        $parCompany = $abonnements->where('titulaire_type', 'entreprise')->keyBy('company_id');

        $dossiersParCabinet = Company::whereNotNull('cabinet_id')
            ->selectRaw('cabinet_id, count(*) as total')->groupBy('cabinet_id')->pluck('total', 'cabinet_id');

        $lignes = collect();

        foreach (Cabinet::with('gerant')->orderBy('nom')->get() as $cabinet) {
            $a = $parCabinet->get($cabinet->id);
            $gerant = $cabinet->gerant;
            $lignes->push($this->ligne('cabinet', $cabinet->id, $cabinet->nom,
                trim(($gerant->name ?? '') . ' ' . ($gerant->last_name ?? '')) . ($gerant ? ' · ' . $gerant->email_adresse : '') . ' · ' . $cabinet->code,
                (int) ($dossiersParCabinet[$cabinet->id] ?? 0), $a));
        }

        foreach (Company::whereNull('cabinet_id')->with('admin')->orderBy('company_name')->get() as $company) {
            $a = $parCompany->get($company->id);
            $lignes->push($this->ligne('entreprise', $company->id, $company->company_name,
                trim(($company->company_code ? $company->company_code . ' · ' : '') . ($company->email_adresse ?? '')),
                null, $a));
        }

        return $lignes;
    }

    private function ligne(string $type, int $id, string $nom, string $detail, ?int $dossiers, ?Abonnement $a): array
    {
        $etat = $a ? $a->etat() : 'aucun';

        return [
            'type' => $type,
            'id' => $id,
            'nom' => $nom,
            'detail' => $detail,
            'dossiers' => $dossiers,
            'abonnement' => $a,
            'etat' => $etat,
            'jours' => $a?->joursRestants(),
            'ordre' => ['echu' => 0, 'bloque' => 1, 'proche' => 2, 'essai' => 3, 'aucun' => 4, 'essai_indetermine' => 5, 'actif' => 6][$etat] ?? 7,
            'echeance_tri' => $a?->date_echeance?->format('Y-m-d') ?? '9999-12-31',
        ];
    }

    private function tracer(?Abonnement $abonnement, string $description): void
    {
        if (!$abonnement) {
            return;
        }
        try {
            AuditLog::create([
                'user_id' => Auth::id(),
                'company_id' => $abonnement->company_id,
                'action' => 'UPDATE',
                'model_type' => Abonnement::class,
                'model_id' => $abonnement->id,
                'description' => $description,
                'payload' => ['new' => $abonnement->only(['offre_id', 'periodicite', 'date_echeance', 'bloque_manuellement'])],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            // La trace ne doit jamais empêcher l'action.
        }
    }
}
