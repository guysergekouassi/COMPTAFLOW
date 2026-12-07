<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Hub\PerimetreComptable;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DashboardApiController — les indicateurs de ComptaFlow pour le FlowHub.
 *
 * Sécurisé par le middleware VerifyHubToken (en-tête X-Hub-Token).
 *
 *   GET /api/dashboard/kpis?company_id={id}&exercice_id={id}
 *   GET /api/dashboard/exercices?company_id={id}
 *   GET /api/companies
 *
 * Version du 23/11/2026. Ce qui a changé, et pourquoi :
 *
 *  - PLAN SYSCOHADA. Le graphique des charges suivait la numérotation du plan
 *    français (« Impôts (63) », « Personnel (64) »). En SYSCOHADA révisé, 63
 *    est « Autres services extérieurs », 64 « Impôts et taxes », et le
 *    personnel est en 66. Les comptes 66 à 69 n'apparaissaient nulle part.
 *  - RÉSULTAT. Le Hub calculait « revenus − dépenses », sans les comptes HAO
 *    (classe 8) ni l'impôt sur le résultat (89). `resultat_net` est désormais
 *    fourni, avec `resultat_activites_ordinaires` (classe 7 − classe 6).
 *  - PÉRIMÈTRE. Les produits et charges se lisent sur les écritures de
 *    l'exercice (exercices_comptables_id), comme la balance et le bilan de
 *    ComptaFlow, et non plus sur une fourchette de dates.
 *  - SOLDES DE BILAN. Ils cumulaient toutes les écritures jusqu'à la fin de
 *    l'exercice. Après une clôture, l'exercice suivant porte un report à
 *    nouveau (is_ran) qui reprend déjà ces soldes : créances, dettes, banque
 *    et TVA étaient comptées deux fois. On part maintenant du dernier report
 *    à nouveau ; sans report, on cumule les exercices précédents et on le dit.
 *  - FLUX DE TRÉSORERIE. Le graphique portait sur les six derniers mois du
 *    calendrier, quel que soit l'exercice choisi : un exercice passé, ou une
 *    activité saisie en début d'année, donnait six zéros. Il couvre désormais
 *    les mois de l'exercice (douze au plus), sans le report à nouveau ni les
 *    virements internes, comme le tableau des flux de ComptaFlow.
 *  - TVA. Seul le compte 443 était lu. La position vis-à-vis de l'État
 *    combine 443 (collectée), 444 (due ou crédit) et 445 (récupérable).
 *  - Les écritures rejetées sont exclues ; celles en attente sont comptées et
 *    signalées.
 *  - `avertissements` : toujours présent, il dit ce qui rend un chiffre
 *    fragile (exercice introuvable, données manquantes, incohérences).
 *
 * Toutes les clés des versions précédentes sont conservées.
 */
class DashboardApiController extends Controller
{
    private const VERSION = '2026-11-23';

    private const TOLERANCE = 0.01;

    /** Familles de charges, SYSCOHADA révisé. */
    private const FAMILLES_CHARGES = [
        '60' => 'Achats et variations de stocks (60)',
        '61' => 'Transports (61)',
        '62' => 'Services extérieurs (62)',
        '63' => 'Autres services extérieurs (63)',
        '64' => 'Impôts et taxes (64)',
        '65' => 'Autres charges (65)',
        '66' => 'Charges de personnel (66)',
        '67' => 'Frais financiers (67)',
        '68' => 'Dotations aux amortissements (68)',
        '69' => 'Dotations aux provisions (69)',
    ];

    private const MOIS_COURTS = [
        1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr', 5 => 'Mai', 6 => 'Juin',
        7 => 'Juil', 8 => 'Aoû', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc',
    ];

    /** Règles de périmètre partagées avec les rapports du Hub (HubRapportsController). */
    private ?PerimetreComptable $perimetre = null;

    private function perimetre(): PerimetreComptable
    {
        return $this->perimetre ??= new PerimetreComptable();
    }

    /**
     * Liste des exercices d'une entreprise (du plus récent au plus ancien).
     */
    public function getExercices(Request $request)
    {
        try {
            $companyId = $request->input('company_id');
            if (!$companyId) {
                return response()->json(['status' => 'error', 'message' => 'company_id requis'], 400);
            }

            $colonnes = ['id', 'intitule as name', 'date_debut', 'date_fin'];
            if ($this->aColonne('exercices_comptables', 'cloturer')) {
                $colonnes[] = 'cloturer';
            }
            if ($this->aColonne('exercices_comptables', 'is_active')) {
                $colonnes[] = 'is_active';
            }

            $exercices = DB::table('exercices_comptables')
                ->where('company_id', $companyId)
                ->select($colonnes)
                ->orderBy('date_debut', 'desc')
                ->get()
                ->map(function ($e) {
                    $ligne = [
                        'id'         => $e->id,
                        'name'       => $e->name,
                        'date_debut' => $this->jour($e->date_debut),
                        'date_fin'   => $this->jour($e->date_fin),
                    ];
                    if (property_exists($e, 'cloturer')) {
                        $ligne['cloture'] = (bool) $e->cloturer;
                    }
                    if (property_exists($e, 'is_active')) {
                        $ligne['actif'] = (bool) $e->is_active;
                    }

                    return $ligne;
                });

            return response()->json([
                'status' => 'success',
                'data'   => $exercices,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Liste simplifiée des entreprises pour le Hub.
     */
    public function companies(Request $request)
    {
        try {
            $query = DB::table('companies')
                ->select('id', 'company_name as name')
                ->orderBy('company_name');

            // Une entreprise en corbeille ne se propose plus.
            if ($this->aColonne('companies', 'deleted_at')) {
                $query->whereNull('deleted_at');
            }

            return response()->json([
                'status' => 'success',
                'data'   => $query->get(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur lors de la récupération des entreprises : ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tous les indicateurs de l'exercice pour le Hub.
     */
    public function kpis(Request $request)
    {
        try {
            $avertissements = [];

            $companyIdDemande = $request->input('company_id');
            if ($companyIdDemande === null || $companyIdDemande === '') {
                $companyIdDemande = 1;
                $avertissements[] = 'company_id absent : la société n°1 est utilisée par défaut.';
            }

            $company = DB::table('companies')->where('id', $companyIdDemande)->first();
            if (!$company) {
                return response()->json([
                    'status'  => 'error',
                    'message' => "Société introuvable (ID: {$companyIdDemande})",
                ], 404);
            }
            $companyId = (int) $company->id;

            $exercice  = $this->resoudreExercice($companyId, $request->input('exercice_id'), $avertissements);
            $dateDebut = $exercice ? $this->jour($exercice->date_debut) : Carbon::now()->startOfYear()->toDateString();
            $dateFin   = $exercice ? $this->jour($exercice->date_fin) : Carbon::now()->toDateString();

            // Produits, charges et mouvements : les écritures de l'exercice.
            $surExercice = fn (Builder $q) => $this->surExercice($q, $exercice, $dateDebut, $dateFin);
            // Comptes de bilan : le solde à la fin de l'exercice.
            [$surBilan, $exercicesBilan] = $this->perimetreBilan($companyId, $exercice, $dateFin, $avertissements);

            // ---------------------------------------------------------------
            // Trésorerie (classe 5)
            // ---------------------------------------------------------------
            $soldeBanque     = $this->solde($companyId, ['52'], $surBilan);
            $soldeCaisse     = $this->solde($companyId, ['57'], $surBilan);
            $tresorerieNette = $this->solde($companyId, ['5'], $surBilan, ['59']);

            // ---------------------------------------------------------------
            // Résultat (classes 6, 7 et 8)
            // ---------------------------------------------------------------
            $revenus         = -$this->solde($companyId, ['7'], $surExercice);
            $chiffreAffaires = -$this->solde($companyId, ['70'], $surExercice);
            $depenses        = $this->solde($companyId, ['6'], $surExercice);
            $chargesHao      = $this->solde($companyId, ['81', '83', '85'], $surExercice);
            $produitsHao     = -$this->solde($companyId, ['82', '84', '86', '88'], $surExercice);
            $participation   = $this->solde($companyId, ['87'], $surExercice);
            $impotResultat   = $this->solde($companyId, ['89'], $surExercice);

            $resultatAo  = $revenus - $depenses;
            $resultatHao = $produitsHao - $chargesHao;
            $resultatNet = $resultatAo + $resultatHao - $participation - $impotResultat;

            // ---------------------------------------------------------------
            // Tiers (classe 4)
            // ---------------------------------------------------------------
            // 41 sauf 419 (clients créditeurs) ; 40 sauf 409 (fournisseurs débiteurs).
            $creancesClients    = max(0, $this->solde($companyId, ['41'], $surBilan, ['419']));
            $dettesFournisseurs = max(0, -$this->solde($companyId, ['40'], $surBilan, ['409']));

            // TVA : 443 collectée, 444 due ou crédit, 445 récupérable.
            $positionTva  = $this->solde($companyId, ['443', '444', '445'], $surBilan);
            $tvaADeclarer = max(0, -$positionTva);
            $creditDeTva  = max(0, $positionTva);
            [, $tvaCollecteeBrute]  = $this->totaux($companyId, ['443'], $surExercice);
            [$tvaDeductibleBrute, ] = $this->totaux($companyId, ['445'], $surExercice);

            $cnps                = max(0, -$this->solde($companyId, ['431'], $surBilan));
            $autresOrganismes    = max(0, -$this->solde($companyId, ['432', '433', '438'], $surBilan));
            $impotsRetenus       = max(0, -$this->solde($companyId, ['447'], $surBilan));
            $remunerationsDues   = max(0, -$this->solde($companyId, ['422'], $surBilan));

            // ---------------------------------------------------------------
            // Graphiques
            // ---------------------------------------------------------------
            $methodeFlux = null;
            try {
                [$chartFlux, $methodeFlux] = $this->fluxMensuels($companyId, $exercice, $dateDebut, $dateFin);
            } catch (\Throwable $e) {
                Log::warning('[ComptaFlow Hub KPI] flux de trésorerie : ' . $e->getMessage());
                $chartFlux = ['labels' => [], 'encaissements' => [], 'decaissements' => [], 'unite' => 'K FCFA'];
                $avertissements[] = 'Flux de trésorerie indisponibles : ' . $e->getMessage();
            }

            $chartCharges = $this->repartitionCharges($companyId, $surExercice);

            // ---------------------------------------------------------------
            // Contrôles de vraisemblance
            // ---------------------------------------------------------------
            try {
                $this->controler($companyId, $exercice, $dateDebut, $dateFin, $surExercice, [
                    'revenus'           => $revenus,
                    'depenses'          => $depenses,
                    'creances'          => $creancesClients,
                    'tva_collectee'     => $tvaCollecteeBrute,
                    'position_tva'      => $positionTva,
                    'flux_total'        => array_sum($chartFlux['encaissements']) + array_sum($chartFlux['decaissements']),
                ], $avertissements);
            } catch (\Throwable $e) {
                Log::warning('[ComptaFlow Hub KPI] contrôles : ' . $e->getMessage());
            }

            return response()->json([
                'status' => 'success',
                'data'   => [
                    'company_name' => $company->company_name,
                    'exercice'     => $exercice ? $exercice->intitule : 'Exercice courant',
                    'exercice_id'  => $exercice->id ?? null,
                    'periode'      => [
                        'debut' => $dateDebut,
                        'fin'   => $dateFin,
                    ],

                    // Indicateurs historiques (clés conservées)
                    'solde_banque'        => round($soldeBanque, 2),
                    'solde_caisse'        => round($soldeCaisse, 2),
                    'revenus'             => round($revenus, 2),
                    'depenses'            => round($depenses, 2),
                    'creances_clients'    => round($creancesClients, 2),
                    'dettes_fournisseurs' => round($dettesFournisseurs, 2),
                    'tva_a_declarer'      => round($tvaADeclarer, 2),
                    'provisions_sociales' => round($cnps, 2),

                    // Nouveaux indicateurs
                    'chiffre_affaires'              => round($chiffreAffaires, 2),
                    'resultat_activites_ordinaires' => round($resultatAo, 2),
                    'resultat_hao'                  => round($resultatHao, 2),
                    'impot_sur_resultat'            => round($impotResultat, 2),
                    'resultat_net'                  => round($resultatNet, 2),
                    'tresorerie_nette'              => round($tresorerieNette, 2),
                    'fiscalite' => [
                        'tva_a_declarer'       => round($tvaADeclarer, 2),
                        'credit_de_tva'        => round($creditDeTva, 2),
                        'tva_collectee_brute'  => round($tvaCollecteeBrute, 2),
                        'tva_deductible_brute' => round($tvaDeductibleBrute, 2),
                    ],
                    'dettes_sociales' => [
                        'cnps'                    => round($cnps, 2),
                        'autres_organismes'       => round($autresOrganismes, 2),
                        'impots_retenus_salaires' => round($impotsRetenus, 2),
                        'remunerations_dues'      => round($remunerationsDues, 2),
                    ],

                    'chart_flux'    => $chartFlux,
                    'chart_charges' => $chartCharges,

                    'avertissements' => array_values(array_unique($avertissements)),
                ],
                'meta' => [
                    'generated_at'    => Carbon::now()->toIso8601String(),
                    'company_id'      => $request->input('company_id', $companyId),
                    'exercice_id'     => $exercice->id ?? null,
                    'version'         => self::VERSION,
                    'methode_flux'    => $methodeFlux,
                    'exercices_bilan' => $exercicesBilan,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('[ComptaFlow Hub KPI Error] ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'status'  => 'error',
                'message' => 'Erreur lors du calcul des KPIs : ' . $e->getMessage(),
            ], 500);
        }
    }

    // =====================================================================
    // Périmètres
    // =====================================================================

    /**
     * Périmètres : voir App\Services\Hub\PerimetreComptable (règles partagées
     * avec les rapports du Hub).
     */
    private function resoudreExercice(int $companyId, $exerciceId, array &$avertissements): ?object
    {
        return $this->perimetre()->resoudreExercice($companyId, $exerciceId, $avertissements);
    }

    private function surExercice(Builder $q, ?object $exercice, string $dateDebut, string $dateFin): Builder
    {
        return $this->perimetre()->surExercice($q, $exercice, $dateDebut, $dateFin);
    }

    /**
     * @return array{0: \Closure, 1: array<int, int>}
     */
    private function perimetreBilan(int $companyId, ?object $exercice, string $dateFin, array &$avertissements): array
    {
        return $this->perimetre()->perimetreBilan($companyId, $exercice, $dateFin, $avertissements);
    }

    // =====================================================================
    // Calculs
    // =====================================================================

    /**
     * Les lignes d'écriture de la société, rejets exclus.
     */
    private function lignes(int $companyId): Builder
    {
        return $this->perimetre()->lignes($companyId);
    }

    private function surComptes(Builder $q, array $prefixes, array $exclus = []): Builder
    {
        return $this->perimetre()->surComptes($q, $prefixes, $exclus);
    }

    /**
     * Total des débits et des crédits.
     *
     * @return array{0: float, 1: float}
     */
    private function totaux(int $companyId, array $prefixes, \Closure $perimetre, array $exclus = []): array
    {
        $q = $this->surComptes($this->lignes($companyId), $prefixes, $exclus);
        $perimetre($q);

        $r = $q->selectRaw('COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c')->first();

        return [(float) ($r->d ?? 0), (float) ($r->c ?? 0)];
    }

    /**
     * Solde débit − crédit : positif = débiteur, négatif = créditeur.
     */
    private function solde(int $companyId, array $prefixes, \Closure $perimetre, array $exclus = []): float
    {
        [$debit, $credit] = $this->totaux($companyId, $prefixes, $perimetre, $exclus);

        return $debit - $credit;
    }

    /**
     * Charges de l'exercice par famille SYSCOHADA (montant net, familles positives).
     */
    private function repartitionCharges(int $companyId, \Closure $surExercice): array
    {
        $labels = [];
        $codes  = [];
        $data   = [];

        foreach (self::FAMILLES_CHARGES as $code => $libelle) {
            $montant = round($this->solde($companyId, [$code], $surExercice));
            if ($montant > 0) {
                $labels[] = $libelle;
                $codes[]  = $code;
                $data[]   = $montant;
            }
        }

        if (empty($data)) {
            // Même forme qu'avant pour les écrans qui attendent quatre parts.
            return [
                'labels' => [self::FAMILLES_CHARGES['60'], self::FAMILLES_CHARGES['66'], self::FAMILLES_CHARGES['64'], 'Autres charges'],
                'codes'  => ['60', '66', '64', 'autres'],
                'data'   => [0, 0, 0, 0],
            ];
        }

        return ['labels' => $labels, 'codes' => $codes, 'data' => $data];
    }

    /**
     * Encaissements et décaissements par mois de l'exercice (douze derniers mois au plus).
     *
     * Les montants se lisent comme dans le tableau des flux de ComptaFlow
     * (App\Services\AnalyseFluxTresorerie) : brut, ligne par ligne, report à
     * nouveau et virements internes exclus. Si ce service n'existe pas sur le
     * serveur, un calcul simplifié prend le relais : lignes de classe 5, hors
     * pièces qui ne mouvementent que la classe 5.
     *
     * @return array{0: array, 1: string}
     */
    private function fluxMensuels(int $companyId, ?object $exercice, string $dateDebut, string $dateFin, ?bool $avecServiceTft = null): array
    {
        $debut = Carbon::parse($dateDebut)->startOfMonth();
        $fin   = Carbon::parse($dateFin)->startOfMonth();
        $maintenant = Carbon::now()->startOfMonth();

        // Un exercice en cours s'arrête au mois courant.
        if ($maintenant->betweenIncluded($debut, $fin)) {
            $fin = $maintenant->copy();
        }
        if ($debut->diffInMonths($fin) >= 12) {
            $debut = $fin->copy()->subMonths(11);
        }

        $mois = [];
        for ($m = $debut->copy(); $m->lte($fin); $m->addMonth()) {
            $mois[$m->format('Y-m')] = ['label' => self::MOIS_COURTS[$m->month] . ' ' . $m->format('y'), 'enc' => 0.0, 'dec' => 0.0];
        }

        $avecServiceTft ??= class_exists(\App\Services\AnalyseFluxTresorerie::class)
            && class_exists(\App\Models\EcritureComptable::class);

        $mouvements = $avecServiceTft
            ? $this->mouvementsTft($companyId, $exercice, $dateDebut, $dateFin)
            : $this->mouvementsSimplifies($companyId, $exercice, $dateDebut, $dateFin);

        foreach ($mouvements as [$date, $sens, $montant]) {
            $cle = Carbon::parse($date)->format('Y-m');
            if (!isset($mois[$cle])) {
                continue;
            }
            $mois[$cle][$sens === 'encaissements' ? 'enc' : 'dec'] += $montant;
        }

        return [[
            'labels'        => array_column($mois, 'label'),
            'encaissements' => array_map(fn ($m) => round($m['enc'] / 1000, 2), array_values($mois)),
            'decaissements' => array_map(fn ($m) => round($m['dec'] / 1000, 2), array_values($mois)),
            'unite'         => 'K FCFA',
        ], $avecServiceTft ? 'tft' : 'simplifiee'];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: float}>
     */
    private function mouvementsTft(int $companyId, ?object $exercice, string $dateDebut, string $dateFin): array
    {
        $relations = ['planComptable' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'numero_de_compte', 'intitule')];
        // Le service lit le poste de trésorerie de chaque ligne : le charger d'avance
        // évite une requête par mouvement.
        if (method_exists(\App\Models\EcritureComptable::class, 'posteTresorerie')
            && $this->aColonne('ecriture_comptables', 'poste_tresorerie_id')) {
            $relations['posteTresorerie'] = fn ($q) => $q->withoutGlobalScopes();
        }

        $query = \App\Models\EcritureComptable::withoutGlobalScopes()
            ->with($relations)
            ->where('company_id', $companyId);

        if ($exercice) {
            $query->where('exercices_comptables_id', $exercice->id);
        } else {
            $query->whereBetween('date', [$dateDebut, $dateFin]);
        }
        if ($this->aColonne('ecriture_comptables', 'is_ran')) {
            $query->where(fn ($w) => $w->whereNull('is_ran')->orWhere('is_ran', false));
        }
        if ($this->aColonne('ecriture_comptables', 'statut')) {
            $query->where(fn ($w) => $w->whereNull('statut')->orWhere('statut', '!=', 'rejected'));
        }

        // Seules les pièces qui touchent la trésorerie.
        $pieces = $this->lignes($companyId);
        $this->surExercice($pieces, $exercice, $dateDebut, $dateFin);
        $this->surComptes($pieces, ['5']);
        $query->whereIn('n_saisie', $pieces->select('e.n_saisie')->distinct());

        return \App\Services\AnalyseFluxTresorerie::mouvements($query->get())
            ->map(fn ($m) => [(string) $m->date, $m->sens, (float) $m->montant])
            ->all();
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: float}>
     */
    private function mouvementsSimplifies(int $companyId, ?object $exercice, string $dateDebut, string $dateFin): array
    {
        $tresorerie = $this->surComptes($this->lignes($companyId), ['5']);
        $this->surExercice($tresorerie, $exercice, $dateDebut, $dateFin);
        $lignes = $tresorerie->get(['e.date', 'e.n_saisie', 'e.debit', 'e.credit']);

        // Pièces qui touchent autre chose que la classe 5 : les autres sont des virements internes.
        $autres = $this->lignes($companyId)->where('p.numero_de_compte', 'not like', '5%');
        $this->surExercice($autres, $exercice, $dateDebut, $dateFin);
        $avecContrepartie = array_flip($autres->distinct()->pluck('e.n_saisie')->map(fn ($n) => (string) $n)->all());

        $mouvements = [];
        foreach ($lignes as $ligne) {
            if (!isset($avecContrepartie[(string) $ligne->n_saisie])) {
                continue;
            }
            if ((float) $ligne->debit > self::TOLERANCE) {
                $mouvements[] = [(string) $ligne->date, 'encaissements', (float) $ligne->debit];
            }
            if ((float) $ligne->credit > self::TOLERANCE) {
                $mouvements[] = [(string) $ligne->date, 'decaissements', (float) $ligne->credit];
            }
        }

        return $mouvements;
    }

    /**
     * Ce qui rend les chiffres fragiles, dit en clair pour le DG.
     */
    private function controler(int $companyId, ?object $exercice, string $dateDebut, string $dateFin, \Closure $surExercice, array $v, array &$avertissements): void
    {
        $fcfa = fn (float $n) => number_format($n, 0, ',', ' ') . ' FCFA';

        if ($this->aColonne('ecriture_comptables', 'statut')) {
            $q = $this->lignes($companyId)->where('e.statut', 'pending');
            $surExercice($q);
            $enAttente = $q->count();
            if ($enAttente > 0) {
                $avertissements[] = "{$enAttente} ligne(s) d'écriture en attente de validation sont incluses dans les chiffres.";
            }
        }

        if ($exercice) {
            $horsBornes = $this->lignes($companyId)
                ->where('e.exercices_comptables_id', $exercice->id)
                ->where(fn ($w) => $w->where('e.date', '<', $dateDebut)->orWhere('e.date', '>', $dateFin))
                ->count();
            if ($horsBornes > 0) {
                $avertissements[] = "{$horsBornes} ligne(s) rattachée(s) à l'exercice sont datées hors de ses bornes ({$dateDebut} – {$dateFin}).";
            }
        }

        if ($v['revenus'] > self::TOLERANCE && $v['depenses'] == 0.0) {
            $avertissements[] = "Aucune charge comptabilisée sur l'exercice : le résultat n'est pas significatif.";
        }

        if ($v['depenses'] < -self::TOLERANCE) {
            $avertissements[] = 'Total des charges créditeur (' . $fcfa($v['depenses']) . ') : écritures au crédit de comptes de charges (avoirs, variation de stock, extournes) sans les charges correspondantes. À vérifier.';
        }

        if ($v['revenus'] > self::TOLERANCE && $v['tva_collectee'] < self::TOLERANCE && abs($v['position_tva']) < self::TOLERANCE) {
            $avertissements[] = 'Aucune TVA collectée (443) malgré ' . $fcfa($v['revenus']) . " de produits : activité exonérée, ou TVA non comptabilisée.";
        }

        if (($v['revenus'] > self::TOLERANCE || $v['depenses'] > self::TOLERANCE) && $v['flux_total'] == 0.0) {
            $avertissements[] = "Aucun encaissement ni décaissement (classe 5) sur la période affichée : les règlements ne sont peut-être pas saisis, et la trésorerie, les créances et les dettes ne les reflètent pas.";
        }

        if ($v['revenus'] > self::TOLERANCE && $v['creances'] > $v['revenus']) {
            $avertissements[] = 'Créances clients (' . $fcfa($v['creances']) . ') supérieures aux produits de l\'exercice (' . $fcfa($v['revenus']) . ') : règlements clients non saisis, ou créances anciennes à apurer.';
        }

        // Charges recopiées à l'identique d'un exercice à l'autre : doublon d'import probable.
        if ($exercice && abs($v['depenses']) > self::TOLERANCE) {
            $precedent = DB::table('exercices_comptables')
                ->where('company_id', $companyId)
                ->where('date_fin', '<', $exercice->date_debut)
                ->orderBy('date_fin', 'desc')
                ->first();
            if ($precedent) {
                $chargesPrecedentes = $this->solde($companyId, ['6'], fn (Builder $q) => $this->surExercice($q, $precedent, $this->jour($precedent->date_debut), $this->jour($precedent->date_fin)));
                if (abs($chargesPrecedentes - $v['depenses']) < self::TOLERANCE) {
                    $avertissements[] = 'Charges strictement identiques à celles de ' . ($precedent->intitule ?: "l'exercice précédent") . ' (' . $fcfa($v['depenses']) . ') : écritures probablement importées deux fois.';
                }
            }
        }
    }

    // =====================================================================
    // Outils
    // =====================================================================

    private function aColonne(string $table, string $colonne): bool
    {
        return $this->perimetre()->aColonne($table, $colonne);
    }

    /** « 2026-01-01 00:00:00 » ou « 2026-01-01 » → « 2026-01-01 ». */
    private function jour($date): string
    {
        return PerimetreComptable::jour($date);
    }
}
