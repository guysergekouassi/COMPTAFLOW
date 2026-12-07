<?php

namespace App\Services\Hub;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Grand livre et grand livre des tiers pour le Hub, page par page.
 *
 * Une page tient environ 1 000 lignes d'écriture. Un compte (ou un tiers)
 * n'est jamais coupé entre deux pages, sauf s'il dépasse seul cette limite :
 * il occupe alors plusieurs pages, chacune reprenant le solde reporté.
 *
 * Une seule table par page : pour chaque compte, une ligne titre (numéro et
 * intitulé), le solde d'ouverture, les écritures avec leur solde progressif,
 * puis le total du compte. La dernière page finit par le total de la sélection.
 * Les colonnes sont les mêmes à chaque page : le Hub met les pages bout à bout.
 *
 * Tout passe par des agrégats SQL et une requête d'écritures par page : rien
 * n'est chargé au-delà de la page demandée.
 */
class GrandsLivres
{
    public const LIMITE = 1000;

    /** Lignes de mise en page par compte (titre, ouverture, total), comptées dans la limite. */
    private const ENCADREMENT = 3;

    public function grandLivre(ContexteRapport $ctx, ?string $compte, $page): array
    {
        if ($compte !== null && $compte !== '' && !preg_match('/^\d{1,12}$/', $compte)) {
            throw new ErreurRapport('compte invalide : attendu le début d\'un numéro de compte (chiffres).', 422);
        }
        $filtre = fn (Builder $q) => ($compte !== null && $compte !== '') ? $q->where('p.numero_de_compte', 'like', $compte . '%') : $q;

        return $this->construire($ctx, 'compte', $filtre, $this->page($page), [
            'cle' => 'grand-livre', 'titre' => 'Grand livre',
            'options' => ['compte' => $this->optionsClasses()],
            'filtre' => $compte ? "comptes commençant par $compte" : null,
        ]);
    }

    public function grandLivreTiers(ContexteRapport $ctx, ?string $typeTiers, ?string $tiers, $page): array
    {
        $typeTiers = (new EtatsComptables())->typeTiers($typeTiers);
        if ($tiers !== null && $tiers !== '' && !preg_match('/^[A-Za-z0-9._\-]{1,30}$/', $tiers)) {
            throw new ErreurRapport('tiers invalide.', 422);
        }

        $filtre = function (Builder $q) use ($typeTiers, $tiers) {
            if ($typeTiers === 'clients') {
                $q->where(fn ($w) => $w->where('t.type_de_tiers', 'like', 'client%')->orWhere('p.numero_de_compte', 'like', '41%'));
            } elseif ($typeTiers === 'fournisseurs') {
                $q->where(fn ($w) => $w->where('t.type_de_tiers', 'like', 'fournisseur%')->orWhere('p.numero_de_compte', 'like', '40%'));
            }
            if ($tiers !== null && $tiers !== '') {
                $q->where('t.numero_de_tiers', 'like', $tiers . '%');
            }

            return $q;
        };

        return $this->construire($ctx, 'tiers', $filtre, $this->page($page), [
            'cle' => 'grand-livre-tiers', 'titre' => 'Grand livre des tiers',
            'options' => ['type_tiers' => EtatsComptables::OPTIONS_TIERS],
            'filtre' => trim(($typeTiers ? $typeTiers : '') . ($tiers ? " · tiers commençant par $tiers" : '')) ?: null,
        ]);
    }

    // =====================================================================

    private function construire(ContexteRapport $ctx, string $mode, \Closure $filtre, int $page, array $rapport): array
    {
        $parTiers = $mode === 'tiers';
        $cleSql = $parTiers ? 't.numero_de_tiers' : 'p.numero_de_compte';
        $libelleSql = $parTiers ? 'MAX(t.intitule)' : 'MAX(p.intitule)';

        $base = function () use ($ctx, $parTiers, $filtre): Builder {
            $q = $ctx->lignes();
            if ($parTiers) {
                // Les comptes de tiers seulement : la ligne de charge qui porte aussi le tiers ne compte pas.
                $q->join('plan_tiers as t', 'e.plan_tiers_id', '=', 't.id')->where('p.numero_de_compte', 'like', '4%');
            }
            $filtre($q);

            return $q;
        };

        // Mouvements : ceux du mois demandé, sinon tout l'exercice.
        $mouvement = fn (Builder $q) => $ctx->moisDemande() ? $ctx->courant($q, $ctx->debutMois, $ctx->finMois) : $ctx->courant($q);

        // Solde d'ouverture : ce qui précède l'exercice (comptes de bilan seulement),
        // plus, si un mois est demandé, l'exercice avant ce mois.
        $ouvertureBilan = function (Builder $q) use ($ctx, $parTiers) {
            $ctx->ouverture($q);
            if (!$parTiers) {
                $q->where('p.numero_de_compte', 'not like', '6%')->where('p.numero_de_compte', 'not like', '7%')->where('p.numero_de_compte', 'not like', '8%');
            }
            return $q;
        };
        $avantMois = fn (Builder $q) => $ctx->courant($q, $ctx->debutMois, null, true);

        $ensemblesOuverture = [$ouvertureBilan];
        if ($ctx->moisDemande()) {
            $ensemblesOuverture[] = $avantMois;
        }
        $ctx->signalerEnAttente($mouvement, ...$ensemblesOuverture);

        // --- Agrégats par compte / tiers ---
        $stats = [];
        $q = $base();
        $mouvement($q);
        foreach ($q->groupBy($cleSql)->selectRaw("$cleSql as cle, $libelleSql as libelle, COUNT(*) as n, COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c")->get() as $r) {
            $stats[(string) $r->cle] = ['libelle' => (string) $r->libelle, 'n' => (int) $r->n, 'd' => (float) $r->d, 'c' => (float) $r->c, 'ouv' => 0.0];
        }
        foreach ($ensemblesOuverture as $ensemble) {
            $q = $base();
            $ensemble($q);
            foreach ($q->groupBy($cleSql)->selectRaw("$cleSql as cle, $libelleSql as libelle, COALESCE(SUM(e.debit), 0) - COALESCE(SUM(e.credit), 0) as s")->get() as $r) {
                $cle = (string) $r->cle;
                $stats[$cle] ??= ['libelle' => (string) $r->libelle, 'n' => 0, 'd' => 0.0, 'c' => 0.0, 'ouv' => 0.0];
                $stats[$cle]['ouv'] += (float) $r->s;
            }
        }
        $stats = array_filter($stats, fn ($s) => $s['n'] > 0 || abs($s['ouv']) >= 0.005);
        $cles = array_map('strval', array_keys($stats));
        usort($cles, 'strcmp');

        // --- Découpage en pages ---
        $pages = $this->decouper($cles, $stats);
        $nbPages = count($pages);
        if ($page > $nbPages) {
            throw new ErreurRapport("Page {$page} inexistante : le rapport compte {$nbPages} page(s).", 404);
        }
        $segments = $pages[$page - 1];

        // --- Écritures de la page ---
        $entiers = array_values(array_map(fn ($s) => $s['cle'], array_filter($segments, fn ($s) => $s['limit'] === null)));
        $ecritures = [];
        if ($entiers) {
            $q = $this->selectionEcritures($ctx, $base(), $cleSql)->whereIn($cleSql, $entiers);
            $mouvement($q);
            foreach ($q->orderBy($cleSql)->orderBy('e.date')->orderBy('e.id')->get() as $r) {
                $ecritures[(string) $r->cle][] = $r;
            }
        }

        $lignes = [];
        $nbLignesPage = 0;
        foreach ($segments as $seg) {
            $cle = $seg['cle'];
            $s = $stats[$cle];
            $report = $s['ouv'];
            if ($seg['limit'] !== null) {
                $q = $this->selectionEcritures($ctx, $base(), $cleSql)->where($cleSql, $cle);
                $mouvement($q);
                $liste = $q->orderBy('e.date')->orderBy('e.id')->offset($seg['offset'])->limit($seg['limit'])->get()->all();
                if ($seg['offset'] > 0) {
                    $avant = $base()->where($cleSql, $cle);
                    $mouvement($avant);
                    $avant->orderBy('e.date')->orderBy('e.id')->limit($seg['offset'])->select('e.debit', 'e.credit');
                    $cumul = DB::query()->fromSub($avant, 'x')->selectRaw('COALESCE(SUM(x.debit), 0) - COALESCE(SUM(x.credit), 0) as s')->value('s');
                    $report += (float) $cumul;
                }
            } else {
                $liste = $ecritures[$cle] ?? [];
            }

            $lignes[] = Rapport::ligne('titre', 0, ['libelle' => $cle . ' · ' . $s['libelle'] . ($seg['premier'] ? '' : ' (suite)')]);
            $lignes[] = Rapport::ligne('ligne', 1, ['libelle' => $seg['premier'] ? "Solde d'ouverture" : 'Report', 'solde' => Rapport::fcfa($report)]);
            $solde = $report;
            foreach ($liste as $r) {
                $solde += (float) $r->debit - (float) $r->credit;
                $libelle = (string) $r->description_operation;
                if (!empty($r->reference_piece)) {
                    $libelle .= ' (réf. ' . $r->reference_piece . ')';
                }
                $lignes[] = Rapport::ligne('ligne', 1, [
                    'date' => PerimetreComptable::jour($r->date), 'journal' => $r->journal, 'piece' => (string) $r->n_saisie,
                    'libelle' => $libelle,
                    'debit' => (float) $r->debit > 0 ? Rapport::fcfa($r->debit) : null,
                    'credit' => (float) $r->credit > 0 ? Rapport::fcfa($r->credit) : null,
                    'solde' => Rapport::fcfa($solde), 'lettrage' => $r->lettrage,
                ]);
                $nbLignesPage++;
            }
            if ($seg['dernier']) {
                $lignes[] = Rapport::ligne('sous_total', 0, [
                    'libelle' => "Total $cle", 'debit' => Rapport::fcfa($s['d']), 'credit' => Rapport::fcfa($s['c']),
                    'solde' => Rapport::fcfa($s['ouv'] + $s['d'] - $s['c']),
                ]);
            }
        }

        $totD = array_sum(array_column($stats, 'd'));
        $totC = array_sum(array_column($stats, 'c'));
        $totOuv = array_sum(array_column($stats, 'ouv'));
        if ($page === $nbPages && $stats) {
            $lignes[] = Rapport::ligne('total', 0, [
                'libelle' => 'Total de la sélection', 'debit' => Rapport::fcfa($totD), 'credit' => Rapport::fcfa($totC),
                'solde' => Rapport::fcfa($totOuv + $totD - $totC),
            ]);
        }
        if (!$stats) {
            $ctx->avertissements[] = 'Aucune écriture pour cette sélection sur la période.';
        }

        $totalLignes = array_sum(array_column($stats, 'n'));
        $mot = $parTiers ? 'Tiers' : 'Comptes';
        $sousTitre = $ctx->intituleExercice() . ' · '
            . ($ctx->moisDemande() ? 'mouvements de ' . $ctx->libelleMois() : 'du ' . ContexteRapport::date($ctx->debutExercice) . ' au ' . ContexteRapport::date($ctx->finExercice))
            . ($rapport['filtre'] ? ' · ' . $rapport['filtre'] : '');

        return Rapport::reponse($rapport['cle'], $rapport['titre'], $ctx, [
            'sous_titre' => $sousTitre,
            'periode'    => $ctx->moisDemande()
                ? ['debut' => $ctx->debutMois, 'fin' => $ctx->finMois, 'libelle' => 'du ' . ContexteRapport::date($ctx->debutMois) . ' au ' . ContexteRapport::date($ctx->finMois)]
                : ['debut' => $ctx->debutExercice, 'fin' => $ctx->finExercice, 'libelle' => 'du ' . ContexteRapport::date($ctx->debutExercice) . ' au ' . ContexteRapport::date($ctx->finExercice)],
            'indicateurs' => [
                Rapport::indicateur($mot, count($stats), 'nombre'),
                Rapport::indicateur('Écritures', $totalLignes, 'nombre'),
                Rapport::indicateur('Total débit', $totD),
                Rapport::indicateur('Total crédit', $totC),
            ],
            'tableaux' => [[
                'titre'    => $rapport['titre'],
                'colonnes' => [
                    Rapport::colonne('date', 'Date', 'date'), Rapport::colonne('journal', 'Journal'), Rapport::colonne('piece', 'Pièce'),
                    Rapport::colonne('libelle', 'Libellé'), Rapport::colonne('debit', 'Débit', 'montant'), Rapport::colonne('credit', 'Crédit', 'montant'),
                    Rapport::colonne('solde', 'Solde (débiteur + / créditeur −)', 'montant'), Rapport::colonne('lettrage', 'Lettrage'),
                ],
                'lignes' => $lignes,
            ]],
            'pagination' => ['page' => $page, 'pages' => $nbPages, 'lignes_page' => $nbLignesPage, 'total_lignes' => $totalLignes],
            'options'    => $rapport['options'],
        ]);
    }

    /**
     * @return array<int, array<int, array{cle: string, offset: int, limit: ?int, premier: bool, dernier: bool}>>
     */
    private function decouper(array $cles, array $stats): array
    {
        $pages = [];
        $courante = [];
        $taille = 0;

        foreach ($cles as $cle) {
            $n = $stats[$cle]['n'];
            if ($n > self::LIMITE) {
                // Trop gros pour une page : ses propres pages, la dernière restant ouverte aux suivants.
                if ($courante) {
                    $pages[] = $courante;
                }
                $morceaux = (int) ceil($n / self::LIMITE);
                for ($i = 0; $i < $morceaux; $i++) {
                    $seg = ['cle' => $cle, 'offset' => $i * self::LIMITE, 'limit' => self::LIMITE, 'premier' => $i === 0, 'dernier' => $i === $morceaux - 1];
                    if ($i < $morceaux - 1) {
                        $pages[] = [$seg];
                    } else {
                        $courante = [$seg];
                        $taille = $n - $i * self::LIMITE + self::ENCADREMENT;
                    }
                }
                continue;
            }

            $cout = $n + self::ENCADREMENT;
            if ($courante && $taille + $cout > self::LIMITE) {
                $pages[] = $courante;
                $courante = [];
                $taille = 0;
            }
            $courante[] = ['cle' => $cle, 'offset' => 0, 'limit' => null, 'premier' => true, 'dernier' => true];
            $taille += $cout;
        }
        if ($courante) {
            $pages[] = $courante;
        }

        return $pages ?: [[]];
    }

    private function selectionEcritures(ContexteRapport $ctx, Builder $q, string $cleSql): Builder
    {
        $q->leftJoin('code_journals as j', 'j.id', '=', 'e.code_journal_id');
        $colonnes = ["$cleSql as cle", 'e.id', 'e.date', 'e.n_saisie', 'e.reference_piece', 'e.description_operation', 'e.debit', 'e.credit', 'j.code_journal as journal'];
        if ($ctx->perimetre->aColonne('ecriture_comptables', 'lettrage_id')) {
            $q->leftJoin('lettrages as l', 'l.id', '=', 'e.lettrage_id');
            $colonnes[] = 'l.code as lettrage';
        } else {
            $colonnes[] = DB::raw('NULL as lettrage');
        }

        return $q->select($colonnes);
    }

    private function page($page): int
    {
        if ($page === null || $page === '') {
            return 1;
        }
        if (!ctype_digit((string) $page) || (int) $page < 1) {
            throw new ErreurRapport('page invalide.', 422);
        }

        return (int) $page;
    }

    private function optionsClasses(): array
    {
        $classes = [
            '1' => 'Ressources durables', '2' => 'Actif immobilisé', '3' => 'Stocks', '4' => 'Tiers', '5' => 'Trésorerie',
            '6' => 'Charges', '7' => 'Produits', '8' => 'Autres charges et produits (HAO)',
            '40' => 'Fournisseurs', '41' => 'Clients', '52' => 'Banques', '57' => 'Caisse',
        ];

        return array_map(fn ($v, $l) => ['valeur' => (string) $v, 'libelle' => (strlen((string) $v) === 1 ? "Classe $v — " : "$v — ") . $l], array_keys($classes), $classes);
    }
}
