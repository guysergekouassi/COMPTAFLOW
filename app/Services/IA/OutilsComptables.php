<?php

namespace App\Services\IA;

use App\Models\ExerciceComptable;
use App\Models\IaProposition;
use App\Services\AccountingReportingService;
use App\Services\CompteResultatSyscohada;
use Illuminate\Support\Facades\DB;

/**
 * Outils mis à la disposition des assistants IA.
 *
 * Deux familles :
 *  - lecture (balance, grand livre, états, plans) : exécutée immédiatement ;
 *  - action (proposer une écriture, une modification, une suppression) : ne
 *    fait que créer une proposition. Rien n'est écrit en comptabilité tant que
 *    l'utilisateur n'a pas cliqué « Valider ».
 *
 * Toutes les requêtes sont limitées à l'entreprise et à l'exercice courants.
 */
class OutilsComptables
{
    /** Propositions créées pendant l'échange en cours. */
    public array $propositions = [];

    public function __construct(
        private int $companyId,
        private $user,
        private ?ExerciceComptable $exercice,
        private ?int $conversationId = null,
        private string $usage = 'chat',
    ) {
    }

    public static function exerciceCourant(int $companyId): ?ExerciceComptable
    {
        $base = ExerciceComptable::withoutGlobalScopes()->where('company_id', $companyId);
        $id = session('current_exercice_id');

        return ($id ? (clone $base)->whereKey($id)->first() : null)
            ?? (clone $base)->where('is_active', 1)->first()
            ?? (clone $base)->where('cloturer', 0)->orderByDesc('date_debut')->first();
    }

    /** Définitions envoyées au modèle. */
    public function definitions(): array
    {
        $mois = ['type' => 'integer', 'description' => "Mois (1 à 12) pour limiter la période ; omis = tout l'exercice."];
        $ligne = [
            'type' => 'object',
            'properties' => [
                'compte' => ['type' => 'string', 'description' => 'Numéro du compte général du plan comptable du dossier (ex. 601100).'],
                'tiers' => ['type' => 'string', 'description' => 'Numéro du compte tiers (plan des tiers), pour les lignes fournisseur/client/salarié.'],
                'libelle' => ['type' => 'string', 'description' => 'Libellé de la ligne.'],
                'debit' => ['type' => 'number'],
                'credit' => ['type' => 'number'],
                'ventilations' => [
                    'type' => 'array',
                    'description' => 'Ventilation analytique (obligatoire si le compte est en saisie analytique sans règle). Pourcentages par axe = 100.',
                    'items' => ['type' => 'object', 'properties' => [
                        'section' => ['type' => 'string', 'description' => 'Code de la section analytique.'],
                        'pourcentage' => ['type' => 'number'],
                    ], 'required' => ['section', 'pourcentage']],
                ],
            ],
            'required' => ['compte', 'debit', 'credit'],
        ];
        $piece = [
            'type' => 'object',
            'properties' => [
                'journal' => ['type' => 'string', 'description' => 'Code du journal du dossier (voir lister_journaux).'],
                'date' => ['type' => 'string', 'description' => "Date de l'opération AAAA-MM-JJ, dans l'exercice en cours."],
                'reference' => ['type' => 'string', 'description' => 'Référence de la pièce (n° de facture…).'],
                'libelle' => ['type' => 'string', 'description' => "Libellé de l'opération."],
                'lignes' => ['type' => 'array', 'items' => $ligne],
            ],
            'required' => ['journal', 'date', 'libelle', 'lignes'],
        ];

        return [
            ['nom' => 'lire_balance', 'description' => "Balance générale de l'exercice en cours (totaux débit/crédit et soldes par compte).", 'parametres' => ['type' => 'object', 'properties' => [
                'prefixe' => ['type' => 'string', 'description' => 'Ne garder que les comptes commençant par ce préfixe (ex. 6, 41, 521).'],
                'mois' => $mois,
            ]]],
            ['nom' => 'lire_grand_livre', 'description' => "Mouvements détaillés d'un compte (ou des comptes d'un préfixe) sur l'exercice en cours.", 'parametres' => ['type' => 'object', 'properties' => [
                'compte' => ['type' => 'string', 'description' => 'Numéro ou préfixe du compte.'],
                'mois' => $mois,
                'limite' => ['type' => 'integer', 'description' => 'Nombre maximal de mouvements (200 au plus).'],
            ], 'required' => ['compte']]],
            ['nom' => 'lire_bilan', 'description' => "Bilan SYSCOHADA synthétique de l'exercice en cours (actif, passif, équilibre).", 'parametres' => ['type' => 'object', 'properties' => ['mois' => $mois]]],
            ['nom' => 'lire_compte_resultat', 'description' => "Compte de résultat SYSCOHADA de l'exercice en cours (lignes de référence et soldes XA à XI).", 'parametres' => ['type' => 'object', 'properties' => ['mois' => $mois]]],
            ['nom' => 'lire_tft', 'description' => "Tableau des flux de trésorerie de l'exercice en cours (opérationnel, investissement, financement).", 'parametres' => ['type' => 'object', 'properties' => ['mois' => $mois]]],
            ['nom' => 'rechercher_comptes', 'description' => 'Cherche des comptes dans le plan comptable du dossier, par numéro ou intitulé.', 'parametres' => ['type' => 'object', 'properties' => [
                'recherche' => ['type' => 'string'],
            ], 'required' => ['recherche']]],
            ['nom' => 'rechercher_tiers', 'description' => 'Cherche des tiers (fournisseurs, clients, salariés…) dans le plan des tiers du dossier.', 'parametres' => ['type' => 'object', 'properties' => [
                'recherche' => ['type' => 'string'],
            ], 'required' => ['recherche']]],
            ['nom' => 'lister_journaux', 'description' => 'Liste les journaux du dossier (code, intitulé, type, compte de trésorerie).', 'parametres' => ['type' => 'object', 'properties' => [
                'type' => ['type' => 'string', 'description' => 'Filtre facultatif sur le type (Achats, Ventes, Trésorerie…).'],
            ]]],
            ['nom' => 'lister_sections_analytiques', 'description' => "Axes et sections analytiques du dossier, et comptes en saisie analytique avec leur règle de ventilation.", 'parametres' => ['type' => 'object', 'properties' => [
                'axe' => ['type' => 'string', 'description' => "Filtre facultatif sur le code ou le libellé d'axe."],
            ]]],
            ['nom' => 'lire_ecritures', 'description' => "Cherche des écritures déjà saisies dans l'exercice en cours (par n° de saisie, référence ou libellé).", 'parametres' => ['type' => 'object', 'properties' => [
                'recherche' => ['type' => 'string'],
                'limite' => ['type' => 'integer'],
            ], 'required' => ['recherche']]],
            ['nom' => 'proposer_ecriture', 'description' => "Propose une ou plusieurs pièces comptables à enregistrer. Elles s'affichent à l'utilisateur dans un tableau ; elles ne sont enregistrées que s'il clique « Valider ». Chaque pièce doit être équilibrée.", 'parametres' => ['type' => 'object', 'properties' => [
                'pieces' => ['type' => 'array', 'items' => $piece],
                'commentaire' => ['type' => 'string', 'description' => 'Explication courte du traitement comptable retenu.'],
            ], 'required' => ['pieces']]],
            ['nom' => 'proposer_modification', 'description' => "Propose de remplacer une pièce existante (n° de saisie) par une version corrigée. Rien n'est modifié sans validation de l'utilisateur.", 'parametres' => ['type' => 'object', 'properties' => [
                'n_saisie' => ['type' => 'string'],
                'piece' => $piece,
                'motif' => ['type' => 'string'],
            ], 'required' => ['n_saisie', 'piece', 'motif']]],
            ['nom' => 'proposer_suppression', 'description' => "Propose de supprimer une pièce existante (n° de saisie). Rien n'est supprimé sans validation de l'utilisateur.", 'parametres' => ['type' => 'object', 'properties' => [
                'n_saisie' => ['type' => 'string'],
                'motif' => ['type' => 'string'],
            ], 'required' => ['n_saisie', 'motif']]],
        ];
    }

    /** Exécute un outil ; renvoie toujours un tableau sérialisable (jamais d'exception vers le modèle). */
    public function executer(string $nom, array $args): array
    {
        try {
            if (!$this->exercice && !in_array($nom, ['rechercher_comptes', 'rechercher_tiers', 'lister_journaux', 'lister_sections_analytiques'], true)) {
                return ['erreur' => "Aucun exercice comptable ouvert n'est sélectionné pour ce dossier."];
            }

            return match ($nom) {
                'lire_balance' => $this->balance($args),
                'lire_grand_livre' => $this->grandLivre($args),
                'lire_bilan' => $this->bilan($args),
                'lire_compte_resultat' => $this->compteResultat($args),
                'lire_tft' => $this->tft($args),
                'rechercher_comptes' => $this->rechercherComptes($args),
                'rechercher_tiers' => $this->rechercherTiers($args),
                'lister_journaux' => $this->journaux($args),
                'lister_sections_analytiques' => $this->sections($args),
                'lire_ecritures' => $this->ecritures($args),
                'proposer_ecriture' => $this->proposerEcriture($args),
                'proposer_modification' => $this->proposerModification($args),
                'proposer_suppression' => $this->proposerSuppression($args),
                default => ['erreur' => "Outil inconnu : {$nom}."],
            };
        } catch (\Throwable $e) {
            report($e);
            return ['erreur' => "L'outil {$nom} a échoué. Poursuis sans ces données et signale-le à l'utilisateur."];
        }
    }

    // ── Lecture ───────────────────────────────────────────────────────────

    private function mois(array $args): ?int
    {
        $m = (int) ($args['mois'] ?? 0);
        return $m >= 1 && $m <= 12 ? $m : null;
    }

    private function balance(array $args): array
    {
        $prefixe = trim((string) ($args['prefixe'] ?? ''));
        $lignes = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $this->companyId)
            ->where('p.company_id', $this->companyId)
            ->where('e.exercices_comptables_id', $this->exercice->id)
            ->when($this->bornesMois($args)[0], fn ($q) => $q->whereBetween('e.date', array_map(fn ($d) => $d->toDateString(), $this->bornesMois($args))))
            ->when($prefixe !== '', fn ($q) => $q->where('p.numero_de_compte', 'like', $prefixe . '%'))
            ->groupBy('p.numero_de_compte', 'p.intitule')
            ->orderBy('p.numero_de_compte')
            ->selectRaw('p.numero_de_compte as compte, p.intitule, ROUND(SUM(e.debit),2) as debit, ROUND(SUM(e.credit),2) as credit')
            ->limit(400)
            ->get()
            ->map(fn ($r) => [
                'compte' => $r->compte, 'intitule' => $r->intitule,
                'debit' => (float) $r->debit, 'credit' => (float) $r->credit,
                'solde' => round((float) $r->debit - (float) $r->credit, 2),
            ]);

        return [
            'exercice' => $this->libelleExercice(),
            'comptes' => $lignes->values()->all(),
            'total_debit' => round($lignes->sum('debit'), 2),
            'total_credit' => round($lignes->sum('credit'), 2),
            'note' => 'Solde positif = débiteur, négatif = créditeur.',
        ];
    }

    private function grandLivre(array $args): array
    {
        $compte = trim((string) ($args['compte'] ?? ''));
        if ($compte === '') {
            return ['erreur' => 'Indique le compte à consulter.'];
        }
        $limite = min(200, max(1, (int) ($args['limite'] ?? 100)));

        $mouvements = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
            ->leftJoin('plan_tiers as t', 't.id', '=', 'e.plan_tiers_id')
            ->where('e.company_id', $this->companyId)
            ->where('e.exercices_comptables_id', $this->exercice->id)
            ->where('p.numero_de_compte', 'like', $compte . '%')
            ->when($this->bornesMois($args)[0], fn ($q) => $q->whereBetween('e.date', array_map(fn ($d) => $d->toDateString(), $this->bornesMois($args))))
            ->orderBy('e.date')->orderBy('e.id')
            ->limit($limite)
            ->get(['e.date', 'e.n_saisie', 'j.code_journal as journal', 'p.numero_de_compte as compte', 't.numero_de_tiers as tiers', 'e.description_operation as libelle', 'e.reference_piece as reference', 'e.debit', 'e.credit', 'e.statut']);

        $solde = 0.0;
        $lignes = $mouvements->map(function ($m) use (&$solde) {
            $solde += (float) $m->debit - (float) $m->credit;
            return (array) $m + ['solde_cumule' => round($solde, 2)];
        });

        return ['exercice' => $this->libelleExercice(), 'compte' => $compte, 'mouvements' => $lignes->all(), 'tronque' => $mouvements->count() >= $limite];
    }

    private function bilan(array $args): array
    {
        $b = app(AccountingReportingService::class)->getBilanData($this->exercice->id, $this->companyId, $this->mois($args));
        $resumeActif = [];
        foreach (['immobilise', 'circulant', 'tresorerie'] as $bloc) {
            foreach ($b['actif'][$bloc]['subcategories'] ?? [] as $s) {
                $resumeActif[] = ['poste' => $s['label'], 'brut' => round($s['brut'], 2), 'amort' => round($s['amort'], 2), 'net' => round($s['net'], 2)];
            }
        }
        $resumePassif = [];
        foreach (['capitaux', 'dettes_fin', 'passif_circ', 'tresorerie'] as $bloc) {
            foreach ($b['passif'][$bloc]['subcategories'] ?? [] as $s) {
                $resumePassif[] = ['poste' => $s['label'], 'montant' => round($s['total'], 2)];
            }
        }

        return [
            'exercice' => $this->libelleExercice(),
            'actif' => $resumeActif,
            'total_actif_net' => round($b['actif']['total_net'] ?? 0, 2),
            'passif' => $resumePassif,
            'total_passif' => round($b['passif']['total'] ?? 0, 2),
            'equilibre' => (bool) ($b['equilibre'] ?? false),
        ];
    }

    private function compteResultat(array $args): array
    {
        [$debut, $fin] = $this->bornesMois($args);
        $cr = app(CompteResultatSyscohada::class)->calculer($this->exercice, $this->companyId, $debut, $fin);
        $lignes = [];
        foreach ($cr['lignes'] as $ref => $l) {
            if ($l['type'] === 'X' || round($l['montant'], 2) != 0.0) {
                $lignes[] = ['ref' => $ref, 'libelle' => $l['libelle'], 'montant' => round($l['montant'], 2)];
            }
        }

        return ['exercice' => $this->libelleExercice(), 'lignes' => $lignes, 'comptes_non_classes' => $cr['comptesNonClasses'], 'note' => 'Produits positifs, charges négatives ; XI = résultat net.'];
    }

    private function tft(array $args): array
    {
        $t = app(AccountingReportingService::class)->getTFTData($this->exercice->id, $this->companyId, $this->mois($args));
        $arrondir = function ($v) use (&$arrondir) {
            return is_array($v) ? array_map($arrondir, array_diff_key($v, ['details' => 1])) : (is_numeric($v) ? round((float) $v, 2) : $v);
        };

        return ['exercice' => $this->libelleExercice()] + $arrondir($t);
    }

    private function rechercherComptes(array $args): array
    {
        $r = trim((string) ($args['recherche'] ?? ''));
        $comptes = DB::table('plan_comptables')->where('company_id', $this->companyId)
            ->where(fn ($q) => $q->where('numero_de_compte', 'like', $r . '%')->orWhere('intitule', 'like', '%' . $r . '%'))
            ->orderBy('numero_de_compte')->limit(40)
            ->get(array_merge(['id', 'numero_de_compte', 'intitule'], \App\Services\Analytique\ComptesAnalytiques::colonnePresente() ? ['saisie_analytique'] : []));

        return ['comptes' => $comptes->map(fn ($c) => [
            'compte' => $c->numero_de_compte,
            'intitule' => $c->intitule,
            'saisie_analytique' => (bool) ($c->saisie_analytique ?? false),
        ])->all()];
    }

    private function rechercherTiers(array $args): array
    {
        $r = trim((string) ($args['recherche'] ?? ''));
        $tiers = DB::table('plan_tiers as t')->leftJoin('plan_comptables as p', 'p.id', '=', 't.compte_general')
            ->where('t.company_id', $this->companyId)
            ->where(fn ($q) => $q->where('t.numero_de_tiers', 'like', $r . '%')->orWhere('t.intitule', 'like', '%' . $r . '%'))
            ->orderBy('t.numero_de_tiers')->limit(40)
            ->get(['t.numero_de_tiers', 't.intitule', 't.type_de_tiers', 'p.numero_de_compte as compte_collectif']);

        return ['tiers' => $tiers->map(fn ($t) => (array) $t)->all()];
    }

    private function journaux(array $args): array
    {
        $type = trim((string) ($args['type'] ?? ''));
        $j = DB::table('code_journals as j')->leftJoin('plan_comptables as p', 'p.id', '=', 'j.compte_de_tresorerie')
            ->where('j.company_id', $this->companyId)
            ->when($type !== '', fn ($q) => $q->where('j.type', 'like', '%' . $type . '%'))
            ->orderBy('j.code_journal')
            ->get(['j.code_journal as code', 'j.intitule', 'j.type', 'p.numero_de_compte as compte_tresorerie']);

        return ['journaux' => $j->map(fn ($r) => (array) $r)->all()];
    }

    private function sections(array $args): array
    {
        $filtre = trim((string) ($args['axe'] ?? ''));
        $axes = DB::table('axes_analytiques')->where('company_id', $this->companyId)->whereNull('deleted_at')
            ->when($filtre !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', $filtre)->orWhere('libelle', 'like', '%' . $filtre . '%')))
            ->orderBy('code')->get(['id', 'code', 'libelle']);
        $sections = DB::table('sections_analytiques')->where('company_id', $this->companyId)->whereNull('deleted_at')
            ->whereIn('axe_id', $axes->pluck('id'))->orderBy('code')->get(['axe_id', 'code', 'libelle']);

        $regles = app(\App\Services\Analytique\ComptesAnalytiques::class)->pourSociete($this->companyId);
        $numeros = DB::table('plan_comptables')->where('company_id', $this->companyId)->whereIn('id', array_keys($regles))->pluck('numero_de_compte', 'id');
        $codesSections = DB::table('sections_analytiques')->where('company_id', $this->companyId)->pluck('code', 'id');

        return [
            'axes' => $axes->map(fn ($a) => [
                'code' => $a->code, 'libelle' => $a->libelle,
                'sections' => $sections->where('axe_id', $a->id)->map(fn ($s) => ['code' => $s->code, 'libelle' => $s->libelle])->values()->all(),
            ])->all(),
            'comptes_en_saisie_analytique' => collect($regles)->map(fn ($r, $id) => [
                'compte' => $numeros[$id] ?? null,
                'regle' => array_map(fn ($x) => ['section' => $codesSections[$x['section_id']] ?? null, 'pourcentage' => $x['pourcentage']], $r),
            ])->values()->filter(fn ($c) => $c['compte'])->values()->all(),
        ];
    }

    private function ecritures(array $args): array
    {
        $r = trim((string) ($args['recherche'] ?? ''));
        $limite = min(100, max(1, (int) ($args['limite'] ?? 50)));
        $lignes = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
            ->leftJoin('plan_tiers as t', 't.id', '=', 'e.plan_tiers_id')
            ->where('e.company_id', $this->companyId)
            ->where('e.exercices_comptables_id', $this->exercice->id)
            ->where(fn ($q) => $q->where('e.n_saisie', 'like', '%' . $r . '%')->orWhere('e.n_saisie_user', 'like', '%' . $r . '%')
                ->orWhere('e.reference_piece', 'like', '%' . $r . '%')->orWhere('e.description_operation', 'like', '%' . $r . '%'))
            ->orderByDesc('e.date')->orderBy('e.id')->limit($limite)
            ->get(['e.n_saisie', 'e.date', 'j.code_journal as journal', 'p.numero_de_compte as compte', 't.numero_de_tiers as tiers', 'e.description_operation as libelle', 'e.reference_piece as reference', 'e.debit', 'e.credit', 'e.statut']);

        return ['ecritures' => $lignes->map(fn ($l) => (array) $l)->all()];
    }

    // ── Actions (propositions à valider) ──────────────────────────────────

    private function proposerEcriture(array $args): array
    {
        $controle = (new PiecesProposees($this->companyId, $this->exercice))->normaliser((array) ($args['pieces'] ?? []));
        if ($controle['erreurs']) {
            return ['erreur' => 'Proposition refusée, corrige puis rappelle proposer_ecriture.', 'details' => $controle['erreurs']];
        }

        $proposition = $this->creer('ecriture', [
            'pieces' => $controle['pieces'],
            'commentaire' => (string) ($args['commentaire'] ?? ''),
        ], $this->compterLignes($controle['pieces']));

        return [
            'proposition' => $proposition->id,
            'statut' => "Affichée à l'utilisateur, en attente de sa validation. Ne la répète pas dans ta réponse : résume seulement le traitement retenu.",
        ];
    }

    private function proposerModification(array $args): array
    {
        $existante = $this->pieceExistante((string) ($args['n_saisie'] ?? ''));
        if (isset($existante['erreur'])) {
            return $existante;
        }
        $controle = (new PiecesProposees($this->companyId, $this->exercice))->normaliser([(array) ($args['piece'] ?? [])]);
        if ($controle['erreurs']) {
            return ['erreur' => 'Proposition refusée, corrige puis rappelle proposer_modification.', 'details' => $controle['erreurs']];
        }

        $proposition = $this->creer('modification', [
            'n_saisie' => $existante['n_saisie'],
            'avant' => $existante['lignes'],
            'pieces' => $controle['pieces'],
            'motif' => (string) ($args['motif'] ?? ''),
        ], $this->compterLignes($controle['pieces']));

        return ['proposition' => $proposition->id, 'statut' => "Modification affichée à l'utilisateur, en attente de sa validation."];
    }

    private function proposerSuppression(array $args): array
    {
        $existante = $this->pieceExistante((string) ($args['n_saisie'] ?? ''));
        if (isset($existante['erreur'])) {
            return $existante;
        }

        $proposition = $this->creer('suppression', [
            'n_saisie' => $existante['n_saisie'],
            'avant' => $existante['lignes'],
            'motif' => (string) ($args['motif'] ?? ''),
        ], 0);

        return ['proposition' => $proposition->id, 'statut' => "Suppression affichée à l'utilisateur, en attente de sa confirmation."];
    }

    /** Lignes d'une pièce existante que l'utilisateur a le droit de remplacer ou supprimer. */
    public function pieceExistante(string $nSaisie): array
    {
        if ($nSaisie === '') {
            return ['erreur' => 'Indique le numéro de saisie de la pièce.'];
        }
        $q = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id')
            ->leftJoin('plan_tiers as t', 't.id', '=', 'e.plan_tiers_id')
            ->where('e.company_id', $this->companyId)
            ->where('e.exercices_comptables_id', $this->exercice->id)
            ->where('e.n_saisie', $nSaisie);
        if (!$this->peutToutModifier()) {
            $q->where('e.user_id', $this->user->id);
        }
        $lignes = $q->orderBy('e.id')->get(['e.date', 'j.code_journal as journal', 'p.numero_de_compte as compte', 't.numero_de_tiers as tiers', 'e.description_operation as libelle', 'e.reference_piece as reference', 'e.debit', 'e.credit', 'e.statut', 'e.lettrage_id']);

        if ($lignes->isEmpty()) {
            return ['erreur' => "Aucune pièce {$nSaisie} modifiable par cet utilisateur dans l'exercice en cours."];
        }
        if ($lignes->contains(fn ($l) => !empty($l->lettrage_id))) {
            return ['erreur' => "La pièce {$nSaisie} est lettrée : délettrez-la avant de la modifier ou de la supprimer."];
        }

        return ['n_saisie' => $nSaisie, 'lignes' => $lignes->map(fn ($l) => array_diff_key((array) $l, ['lettrage_id' => 1]))->all()];
    }

    private function peutToutModifier(): bool
    {
        return $this->user->isSuperAdmin() || $this->user->hasPermission('admin.approvals');
    }

    private function creer(string $type, array $donnees, int $lignes): IaProposition
    {
        $p = IaProposition::create([
            'company_id' => $this->companyId,
            'user_id' => $this->user->id,
            'conversation_id' => $this->conversationId,
            'exercice_id' => $this->exercice?->id,
            'usage' => $this->usage,
            'type' => $type,
            'statut' => 'proposee',
            'donnees' => $donnees,
            'lignes_proposees' => $lignes,
        ]);
        $this->propositions[] = $p;

        return $p;
    }

    private function compterLignes(array $pieces): int
    {
        return array_sum(array_map(fn ($p) => count($p['lignes']), $pieces));
    }

    private function bornesMois(array $args): array
    {
        $m = $this->mois($args);
        if (!$m) {
            return [null, null];
        }
        $debut = \Carbon\Carbon::parse($this->exercice->date_debut)->startOfMonth();
        while ($debut->month !== $m && $debut->lte(\Carbon\Carbon::parse($this->exercice->date_fin))) {
            $debut->addMonth();
        }

        return [$debut->copy(), $debut->copy()->endOfMonth()];
    }

    private function libelleExercice(): string
    {
        return ($this->exercice->intitule ?: 'Exercice') . ' (' . \Carbon\Carbon::parse($this->exercice->date_debut)->format('d/m/Y')
            . ' – ' . \Carbon\Carbon::parse($this->exercice->date_fin)->format('d/m/Y') . ')';
    }
}
