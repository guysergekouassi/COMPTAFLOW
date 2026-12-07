<?php

namespace App\Services\Hub;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;

/**
 * Balance générale, balance des tiers, bilan, compte de résultat, compte
 * d'exploitation mensuel et tableau des flux de trésorerie, pour le Hub.
 *
 * Tout se calcule en agrégats SQL par compte (GROUP BY), à partir des deux
 * ensembles d'écritures de ContexteRapport (ouverture, courant). Les comptes de
 * bilan sont classés selon leur SOLDE — un compte client créditeur est une
 * avance reçue au passif, pas une créance — et le résultat n'est jamais une
 * différence actif − passif : un bilan déséquilibré est signalé, pas masqué.
 *
 * Ne réutilise pas AccountingReportingService (getBilanData classe chaque ligne
 * d'écriture séparément et force l'équilibre par le résultat), ni les
 * contrôleurs de balance et de grand livre (liés à la session).
 */
class EtatsComptables
{
    private const CLASSES = [
        '1' => 'Comptes de ressources durables',
        '2' => "Comptes d'actif immobilisé",
        '3' => 'Comptes de stocks',
        '4' => 'Comptes de tiers',
        '5' => 'Comptes de trésorerie',
        '6' => 'Comptes de charges des activités ordinaires',
        '7' => 'Comptes de produits des activités ordinaires',
        '8' => 'Comptes des autres charges et des autres produits',
        '9' => 'Comptes des engagements hors bilan et de comptabilité analytique',
    ];

    private const TOLERANCE = 1.0;

    /** Le mois (AAAA-MM) d'une écriture, portable : SQLite stocke les dates en texte, MySQL convertit pour SUBSTR. */
    private const MOIS_SQL = 'substr(e.date, 1, 7)';

    // =====================================================================
    // Balance générale
    // =====================================================================

    public function balance(ContexteRapport $ctx, ?string $classe): array
    {
        if ($classe !== null && $classe !== '' && !preg_match('/^[1-9]$/', $classe)) {
            throw new ErreurRapport('classe invalide : attendu un chiffre de 1 à 9.', 422);
        }
        $classe = $classe ?: null;

        $ouverture = $this->parCompte($ctx, fn (Builder $q) => $ctx->ouverture($q));
        $mouvements = $this->parCompte($ctx, $this->courantPeriode($ctx));
        $ctx->signalerEnAttente(fn (Builder $q) => $ctx->ouverture($q), $this->courantPeriode($ctx));

        // Charges et produits des exercices sans report à nouveau : une ligne de synthèse en classe 1.
        $resultatsAnterieurs = 0.0;
        foreach ($ouverture as $numero => $c) {
            if (in_array(((string) $numero)[0], ['6', '7', '8'], true)) {
                $resultatsAnterieurs += $c['d'] - $c['c'];
                unset($ouverture[$numero]);
            }
        }

        $comptes = [];
        foreach ([$ouverture, $mouvements] as $source) {
            foreach ($source as $numero => $c) {
                $comptes[$numero] ??= ['intitule' => $c['intitule'], 'ouv' => 0.0, 'd' => 0.0, 'c' => 0.0];
            }
        }
        foreach ($ouverture as $numero => $c) {
            $comptes[$numero]['ouv'] = $c['d'] - $c['c'];
        }
        foreach ($mouvements as $numero => $c) {
            $comptes[$numero]['d'] = $c['d'];
            $comptes[$numero]['c'] = $c['c'];
        }
        if (abs($resultatsAnterieurs) > 0.005) {
            $comptes['1~'] = [
                'intitule' => 'Résultats des exercices antérieurs sans report à nouveau (classes 6 à 8)',
                'ouv' => $resultatsAnterieurs, 'd' => 0.0, 'c' => 0.0, 'synthese' => true,
            ];
        }
        uksort($comptes, fn ($a, $b) => strcmp((string) $a, (string) $b));

        $lignes = [];
        $total = array_fill_keys(['od', 'oc', 'md', 'mc', 'sd', 'sc'], 0.0);
        $nombre = 0;
        foreach ($this->groupesParClasse($comptes, $classe) as $chiffre => $groupe) {
            $lignes[] = Rapport::ligne('titre', 0, ['compte' => "Classe $chiffre", 'intitule' => self::CLASSES[$chiffre] ?? '']);
            $sous = array_fill_keys(array_keys($total), 0.0);
            foreach ($groupe as $numero => $c) {
                $solde = $c['ouv'] + $c['d'] - $c['c'];
                [$od, $oc] = Rapport::sens($c['ouv']);
                [$sd, $sc] = Rapport::sens($solde);
                $valeurs = ['od' => $od, 'oc' => $oc, 'md' => Rapport::fcfa($c['d']), 'mc' => Rapport::fcfa($c['c']), 'sd' => $sd, 'sc' => $sc];
                foreach ($valeurs as $k => $v) {
                    $sous[$k] += $v;
                }
                $lignes[] = Rapport::ligne('ligne', 1, [
                    'compte' => empty($c['synthese']) ? (string) $numero : null,
                    'intitule' => $c['intitule'],
                ] + $this->colonnesBalance($valeurs));
                $nombre++;
            }
            $lignes[] = Rapport::ligne('sous_total', 0, ['compte' => null, 'intitule' => "Total classe $chiffre"] + $this->colonnesBalance($sous));
            foreach ($sous as $k => $v) {
                $total[$k] += $v;
            }
        }
        $lignes[] = Rapport::ligne('total', 0, ['compte' => null, 'intitule' => $classe ? "TOTAL CLASSE $classe" : 'TOTAL GÉNÉRAL'] + $this->colonnesBalance($total));

        if (!$classe) {
            foreach ([['od', 'oc', "à l'ouverture"], ['md', 'mc', 'des mouvements'], ['sd', 'sc', 'des soldes']] as [$d, $c, $quoi]) {
                if (abs($total[$d] - $total[$c]) > self::TOLERANCE) {
                    $ctx->avertissements[] = 'La balance n\'est pas équilibrée : écart de ' . $this->fcfaTexte($total[$d] - $total[$c]) . " entre débits et crédits $quoi (écritures déséquilibrées ?).";
                }
            }
        }
        if ($nombre === 0) {
            $ctx->avertissements[] = 'Aucune écriture sur la période.';
        }

        return Rapport::reponse('balance', 'Balance générale', $ctx, [
            'sous_titre'  => $this->sousTitreCumule($ctx),
            'indicateurs' => [
                Rapport::indicateur('Total des mouvements au débit', $total['md']),
                Rapport::indicateur('Total des mouvements au crédit', $total['mc']),
                Rapport::indicateur('Comptes mouvementés', $nombre, 'nombre'),
            ],
            'tableaux' => [[
                'titre'    => 'Balance générale',
                'colonnes' => $this->enTetesBalance('compte', 'Compte'),
                'lignes'   => $lignes,
            ]],
            'options' => ['classe' => array_map(fn ($c, $l) => ['valeur' => (string) $c, 'libelle' => "Classe $c — $l"], array_keys(self::CLASSES), self::CLASSES)],
        ]);
    }

    // =====================================================================
    // Balance des tiers
    // =====================================================================

    public function balanceTiers(ContexteRapport $ctx, ?string $typeTiers): array
    {
        $typeTiers = $this->typeTiers($typeTiers);

        $ouverture = $this->parTiers($ctx, fn (Builder $q) => $ctx->ouverture($q));
        $mouvements = $this->parTiers($ctx, $this->courantPeriode($ctx));
        $ctx->signalerEnAttente(fn (Builder $q) => $ctx->ouverture($q), $this->courantPeriode($ctx));

        $tiers = [];
        foreach ([$ouverture, $mouvements] as $i => $source) {
            foreach ($source as $id => $t) {
                $tiers[$id] ??= $t + ['ouv' => 0.0, 'md' => 0.0, 'mc' => 0.0];
                $tiers[$id]['compte'] = min($tiers[$id]['compte'], $t['compte']);
                if ($i === 0) {
                    $tiers[$id]['ouv'] = $t['d'] - $t['c'];
                } else {
                    $tiers[$id]['md'] = $t['d'];
                    $tiers[$id]['mc'] = $t['c'];
                }
            }
        }

        $sections = ['clients' => [], 'fournisseurs' => [], 'autres' => []];
        foreach ($tiers as $t) {
            $sections[$this->categorieTiers($t['type'], $t['compte'])][] = $t;
        }
        $titres = ['clients' => 'Clients', 'fournisseurs' => 'Fournisseurs', 'autres' => 'Autres tiers'];

        $lignes = [];
        $total = array_fill_keys(['od', 'oc', 'md', 'mc', 'sd', 'sc'], 0.0);
        $soldes = ['clients' => 0.0, 'fournisseurs' => 0.0];
        $nombre = 0;
        foreach ($sections as $cle => $liste) {
            if (!$liste || ($typeTiers && $typeTiers !== $cle)) {
                continue;
            }
            usort($liste, fn ($a, $b) => strcmp((string) $a['numero'], (string) $b['numero']));
            $lignes[] = Rapport::ligne('titre', 0, ['tiers' => $titres[$cle]]);
            $sous = array_fill_keys(array_keys($total), 0.0);
            foreach ($liste as $t) {
                $solde = $t['ouv'] + $t['md'] - $t['mc'];
                if (isset($soldes[$cle])) {
                    $soldes[$cle] += $solde;
                }
                [$od, $oc] = Rapport::sens($t['ouv']);
                [$sd, $sc] = Rapport::sens($solde);
                $valeurs = ['od' => $od, 'oc' => $oc, 'md' => Rapport::fcfa($t['md']), 'mc' => Rapport::fcfa($t['mc']), 'sd' => $sd, 'sc' => $sc];
                foreach ($valeurs as $k => $v) {
                    $sous[$k] += $v;
                }
                $lignes[] = Rapport::ligne('ligne', 1, ['tiers' => (string) $t['numero'], 'intitule' => $t['intitule'], 'compte' => (string) $t['compte']] + $this->colonnesBalance($valeurs));
                $nombre++;
            }
            $lignes[] = Rapport::ligne('sous_total', 0, ['tiers' => null, 'intitule' => 'Total ' . mb_strtolower($titres[$cle]), 'compte' => null] + $this->colonnesBalance($sous));
            foreach ($sous as $k => $v) {
                $total[$k] += $v;
            }
        }
        $lignes[] = Rapport::ligne('total', 0, ['tiers' => null, 'intitule' => 'TOTAL', 'compte' => null] + $this->colonnesBalance($total));

        // Lignes clients / fournisseurs sans tiers : elles manquent à cette balance.
        $sansTiers = $ctx->lignes()->whereNull('e.plan_tiers_id')
            ->where(fn ($w) => $w->where('p.numero_de_compte', 'like', '40%')->orWhere('p.numero_de_compte', 'like', '41%'))
            ->where(function ($w) use ($ctx) {
                $w->where(fn ($o) => $ctx->ouverture($o))->orWhere(fn ($c) => ($this->courantPeriode($ctx))($c));
            })
            ->count();
        if ($sansTiers > 0) {
            $ctx->avertissements[] = "{$sansTiers} ligne(s) sur des comptes clients ou fournisseurs (40, 41) n'ont pas de tiers : elles n'apparaissent pas dans cette balance.";
        }
        if ($nombre === 0) {
            $ctx->avertissements[] = 'Aucun mouvement de tiers sur la période.';
        }

        $indicateurs = [];
        if (!$typeTiers || $typeTiers === 'clients') {
            $indicateurs[] = Rapport::indicateur('Solde des clients', $soldes['clients'], 'montant', 'débiteur : ce que les clients doivent');
        }
        if (!$typeTiers || $typeTiers === 'fournisseurs') {
            $indicateurs[] = Rapport::indicateur('Solde des fournisseurs', -$soldes['fournisseurs'], 'montant', 'créditeur : ce que la société doit');
        }
        $indicateurs[] = Rapport::indicateur('Tiers mouvementés', $nombre, 'nombre');

        return Rapport::reponse('balance-tiers', 'Balance des tiers', $ctx, [
            'sous_titre'  => $this->sousTitreCumule($ctx),
            'indicateurs' => $indicateurs,
            'tableaux'    => [[
                'titre'    => 'Balance des tiers',
                'colonnes' => array_merge(
                    [Rapport::colonne('tiers', 'Tiers'), Rapport::colonne('intitule', 'Intitulé'), Rapport::colonne('compte', 'Compte collectif')],
                    array_slice($this->enTetesBalance('tiers', 'Tiers'), 2)
                ),
                'lignes' => $lignes,
            ]],
            'options' => ['type_tiers' => self::OPTIONS_TIERS],
        ]);
    }

    public const OPTIONS_TIERS = [
        ['valeur' => 'clients', 'libelle' => 'Clients'],
        ['valeur' => 'fournisseurs', 'libelle' => 'Fournisseurs'],
    ];

    // =====================================================================
    // Bilan
    // =====================================================================

    public function bilan(ContexteRapport $ctx): array
    {
        $ouverture = $this->parCompte($ctx, fn (Builder $q) => $ctx->ouverture($q));
        $mouvements = $this->parCompte($ctx, $this->courantPeriode($ctx));
        $ctx->signalerEnAttente(fn (Builder $q) => $ctx->ouverture($q), $this->courantPeriode($ctx));

        $actif = [];   // réf → ['brut' => x, 'amort' => y]
        $passif = [];  // réf → montant (crédit positif)
        $hors = [];
        $resultatAnterieur = 0.0;
        $gestion = [];

        $soldes = [];
        foreach ($ouverture as $n => $c) {
            $n = (string) $n;
            if (in_array($n[0], ['6', '7', '8'], true)) {
                $resultatAnterieur += $c['c'] - $c['d'];
                continue;
            }
            $soldes[$n] = ($soldes[$n] ?? 0.0) + $c['d'] - $c['c'];
        }
        foreach ($mouvements as $n => $c) {
            $n = (string) $n;
            if (in_array($n[0], ['6', '7', '8'], true)) {
                $gestion[$n] = $c['d'] - $c['c'];
                continue;
            }
            $soldes[$n] = ($soldes[$n] ?? 0.0) + $c['d'] - $c['c'];
        }

        foreach ($soldes as $n => $solde) {
            if (abs($solde) < 0.005) {
                continue;
            }
            $place = PlanSyscohada::ligneBilan((string) $n, $solde);
            if ($place === null) {
                $hors[] = (string) $n;
                continue;
            }
            [$cote, $ref, $colonne] = $place;
            if ($cote === 'actif') {
                $actif[$ref] ??= ['brut' => 0.0, 'amort' => 0.0];
                $actif[$ref][$colonne] += $colonne === 'amort' ? -$solde : $solde;
            } else {
                $passif[$ref] = ($passif[$ref] ?? 0.0) - $solde;
            }
        }

        [$resultat, $horsResultat] = PlanSyscohada::compteDeResultat($gestion);
        $passif['CJ'] = ($passif['CJ'] ?? 0.0) + $resultat['XI'];
        if (abs($resultatAnterieur) > 0.005) {
            $passif['CH'] = ($passif['CH'] ?? 0.0) + $resultatAnterieur;
            $ctx->avertissements[] = 'Le résultat des exercices antérieurs, faute de report à nouveau, est porté en « Report à nouveau » ('
                . $this->fcfaTexte($resultatAnterieur) . ').';
        }
        $this->signalerHors($ctx, array_merge($hors, $horsResultat));

        // Montants de chaque ligne, puis groupes et totaux.
        // Deux passes : les lignes d'abord, puis groupes et totaux (un groupe précède ses lignes dans le modèle).
        $valeursActif = [];
        foreach (PlanSyscohada::ACTIF as [$ref, , $type]) {
            if ($ref !== null && $type === 'ligne') {
                $brut = $actif[$ref]['brut'] ?? 0.0;
                $amort = $actif[$ref]['amort'] ?? 0.0;
                $valeursActif[$ref] = ['brut' => $brut, 'amort' => $amort, 'net' => $brut - $amort];
            }
        }
        foreach (PlanSyscohada::ACTIF as [$ref, , $type, , $composantes]) {
            if ($ref !== null && $type !== 'ligne') {
                $brut = array_sum(array_map(fn ($r) => $valeursActif[$r]['brut'], $composantes));
                $amort = array_sum(array_map(fn ($r) => $valeursActif[$r]['amort'], $composantes));
                $valeursActif[$ref] = ['brut' => $brut, 'amort' => $amort, 'net' => $brut - $amort];
            }
        }
        $valeursPassif = [];
        foreach (PlanSyscohada::PASSIF as [$ref, , $type]) {
            if ($ref !== null && $type === 'ligne') {
                $valeursPassif[$ref] = $passif[$ref] ?? 0.0;
            }
        }
        foreach (PlanSyscohada::PASSIF as [$ref, , $type, , $composantes]) {
            if ($ref !== null && $type !== 'ligne') {
                $valeursPassif[$ref] = array_sum(array_map(fn ($r) => $valeursPassif[$r], $composantes));
            }
        }

        $ecart = $valeursActif['BZ']['net'] - $valeursPassif['DZ'];
        if (abs($ecart) > self::TOLERANCE) {
            $ctx->avertissements[] = 'Le bilan n\'est pas équilibré : l\'actif dépasse le passif de ' . $this->fcfaTexte($ecart)
                . ' (écritures déséquilibrées ou comptes hors plan). L\'écart n\'est pas reporté dans le résultat.';
        }
        if (abs($valeursActif['BZ']['net']) < 0.005 && abs($valeursPassif['DZ']) < 0.005) {
            $ctx->avertissements[] = 'Aucun solde de bilan sur la période.';
        }

        $lignesActif = [];
        foreach (PlanSyscohada::ACTIF as [$ref, $libelle, $type, $niveau]) {
            if ($ref === null) {
                $lignesActif[] = Rapport::ligne('titre', 0, ['ref' => null, 'libelle' => $libelle]);
                continue;
            }
            $v = $valeursActif[$ref];
            $lignesActif[] = Rapport::ligne($type === 'groupe' ? 'ligne' : $type, $niveau, [
                'ref' => $ref, 'libelle' => $libelle,
                'brut' => Rapport::fcfa($v['brut']), 'amort' => Rapport::fcfa($v['amort']), 'net' => Rapport::fcfa($v['net']),
            ]);
        }
        $lignesPassif = [];
        foreach (PlanSyscohada::PASSIF as [$ref, $libelle, $type, $niveau]) {
            if ($ref === null) {
                $lignesPassif[] = Rapport::ligne('titre', 0, ['ref' => null, 'libelle' => $libelle]);
                continue;
            }
            $lignesPassif[] = Rapport::ligne($type === 'groupe' ? 'ligne' : $type, $niveau, [
                'ref' => $ref, 'libelle' => $libelle, 'net' => Rapport::fcfa($valeursPassif[$ref]),
            ]);
        }

        $tresorerieNette = $valeursActif['BT']['net'] - $valeursPassif['DT'];

        return Rapport::reponse('bilan', 'Bilan', $ctx, [
            'sous_titre'  => $ctx->intituleExercice() . ' · situation au ' . ContexteRapport::date($ctx->finPeriode()),
            'indicateurs' => [
                Rapport::indicateur('Total du bilan', $valeursActif['BZ']['net']),
                Rapport::indicateur('Capitaux propres', $valeursPassif['CP']),
                Rapport::indicateur('Résultat net', $valeursPassif['CJ']),
                Rapport::indicateur('Trésorerie nette', $tresorerieNette, 'montant', 'trésorerie-actif − trésorerie-passif'),
            ],
            'tableaux' => [
                [
                    'titre'    => 'Actif',
                    'colonnes' => [
                        Rapport::colonne('ref', 'Réf.'), Rapport::colonne('libelle', 'Actif'),
                        Rapport::colonne('brut', 'Brut', 'montant'), Rapport::colonne('amort', 'Amort. et dépréc.', 'montant'),
                        Rapport::colonne('net', 'Net', 'montant'),
                    ],
                    'lignes' => $lignesActif,
                ],
                [
                    'titre'    => 'Passif',
                    'colonnes' => [Rapport::colonne('ref', 'Réf.'), Rapport::colonne('libelle', 'Passif'), Rapport::colonne('net', 'Net', 'montant')],
                    'lignes'   => $lignesPassif,
                ],
            ],
        ]);
    }

    // =====================================================================
    // Compte de résultat
    // =====================================================================

    public function compteResultat(ContexteRapport $ctx): array
    {
        $gestion = $this->gestion($this->parCompte($ctx, $this->courantPeriode($ctx)));
        $ctx->signalerEnAttente($this->courantPeriode($ctx));
        [$m, $hors] = PlanSyscohada::compteDeResultat($gestion);
        $this->signalerHors($ctx, $hors);
        if (!$gestion) {
            $ctx->avertissements[] = 'Aucune charge ni aucun produit comptabilisé sur la période.';
        }

        $ca = $m['XB'];
        $lignes = [];
        foreach (PlanSyscohada::RESULTAT as [$ref, $libelle, $signe, $type]) {
            $estSolde = $type === 'solde';
            $lignes[] = Rapport::ligne($ref === 'XI' ? 'total' : ($estSolde ? 'sous_total' : 'ligne'), $estSolde ? 0 : 1, [
                'ref' => $ref, 'libelle' => $libelle, 'signe' => $signe ?: null,
                'montant' => Rapport::fcfa($m[$ref]),
                'part_ca' => abs($ca) > 0.5 ? round($m[$ref] / $ca * 100, 1) : null,
            ]);
        }

        return Rapport::reponse('compte-resultat', 'Compte de résultat', $ctx, [
            'sous_titre'  => $this->sousTitreCumule($ctx),
            'indicateurs' => [
                Rapport::indicateur("Chiffre d'affaires", $m['XB']),
                Rapport::indicateur('Valeur ajoutée', $m['XC']),
                Rapport::indicateur("Excédent brut d'exploitation", $m['XD']),
                Rapport::indicateur('Résultat net', $m['XI']),
            ],
            'tableaux' => [[
                'titre'    => 'Compte de résultat',
                'colonnes' => [
                    Rapport::colonne('ref', 'Réf.'), Rapport::colonne('libelle', 'Libellé'), Rapport::colonne('signe', '+/−'),
                    Rapport::colonne('montant', 'Montant', 'montant'), Rapport::colonne('part_ca', '% du CA', 'pourcentage'),
                ],
                'lignes' => $lignes,
            ]],
        ]);
    }

    // =====================================================================
    // Compte d'exploitation mensuel
    // =====================================================================

    public function compteExploitation(ContexteRapport $ctx): array
    {
        $mois = [];
        $debut = Carbon::parse($ctx->debutExercice)->startOfMonth();
        $fin = Carbon::parse($ctx->finExercice)->startOfMonth();
        for ($m = $debut->copy(); $m->lte($fin); $m->addMonth()) {
            $mois[$m->format('Y-m')] = $m->copy();
        }
        $maintenant = Carbon::now()->startOfMonth();

        // Tout l'exercice, sans borne de mois (le paramètre month est ignoré ici).
        $courant = fn (Builder $q) => $ctx->courant($q);
        $ctx->signalerEnAttente($courant);

        $q = $ctx->lignes();
        $courant($q);
        $rows = $q->where(fn ($w) => $w->where('p.numero_de_compte', 'like', '6%')
                ->orWhere('p.numero_de_compte', 'like', '7%')->orWhere('p.numero_de_compte', 'like', '8%'))
            ->groupByRaw('p.numero_de_compte, ' . self::MOIS_SQL)
            ->selectRaw('p.numero_de_compte as numero, ' . self::MOIS_SQL . ' as mois, COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c')
            ->get();

        $parMois = array_fill_keys(array_keys($mois), []);
        $total = [];
        $horsBornes = 0.0;
        foreach ($rows as $r) {
            $n = trim((string) $r->numero);
            $s = (float) $r->d - (float) $r->c;
            $total[$n] = ($total[$n] ?? 0.0) + $s;
            if (isset($parMois[$r->mois])) {
                $parMois[$r->mois][$n] = ($parMois[$r->mois][$n] ?? 0.0) + $s;
            } else {
                $horsBornes += abs($s);
            }
        }
        if ($horsBornes > 0.005) {
            $ctx->avertissements[] = "Des écritures de l'exercice sont datées hors de ses mois : elles ne figurent que dans la colonne Total.";
        }

        [$cumul, $hors] = PlanSyscohada::compteDeResultat($total);
        $this->signalerHors($ctx, $hors);
        $colonnesMois = [];
        foreach ($mois as $cle => $d) {
            $avenir = $d->gt($maintenant) && empty($parMois[$cle]);
            $colonnesMois[$cle] = $avenir ? null : PlanSyscohada::compteDeResultat($parMois[$cle])[0];
        }

        $colonnes = [Rapport::colonne('ref', 'Réf.'), Rapport::colonne('libelle', 'Libellé')];
        foreach ($mois as $cle => $d) {
            $colonnes[] = Rapport::colonne('m' . str_replace('-', '_', $cle), self::moisCourt($d), 'montant');
        }
        $colonnes[] = Rapport::colonne('total', 'Total', 'montant');

        $lignes = [];
        foreach (PlanSyscohada::RESULTAT as [$ref, $libelle, , $type]) {
            $estSolde = $type === 'solde';
            $vide = abs($cumul[$ref]) < 0.5;
            foreach ($colonnesMois as $valeurs) {
                if ($valeurs !== null && abs($valeurs[$ref]) >= 0.5) {
                    $vide = false;
                }
            }
            if (!$estSolde && $vide) {
                continue;
            }
            $valeurs = ['ref' => $ref, 'libelle' => $libelle];
            foreach ($colonnesMois as $cle => $m) {
                $valeurs['m' . str_replace('-', '_', $cle)] = $m === null ? null : Rapport::fcfa($m[$ref]);
            }
            $valeurs['total'] = Rapport::fcfa($cumul[$ref]);
            $lignes[] = Rapport::ligne($ref === 'XI' ? 'total' : ($estSolde ? 'sous_total' : 'ligne'), $estSolde ? 0 : 1, $valeurs);
        }

        $etiquettes = array_map(fn ($d) => self::moisCourt($d), array_values($mois));
        $serie = fn ($ref) => array_values(array_map(fn ($m) => $m === null ? null : Rapport::fcfa($m[$ref]), $colonnesMois));

        return Rapport::reponse('compte-exploitation', "Compte d'exploitation mensuel", $ctx, [
            'sous_titre'  => $ctx->intituleExercice() . ' · du ' . ContexteRapport::date($ctx->debutExercice) . ' au ' . ContexteRapport::date($ctx->finExercice),
            'periode'     => [
                'debut' => $ctx->debutExercice, 'fin' => $ctx->finExercice,
                'libelle' => 'du ' . ContexteRapport::date($ctx->debutExercice) . ' au ' . ContexteRapport::date($ctx->finExercice),
            ],
            'indicateurs' => [
                Rapport::indicateur("Chiffre d'affaires", $cumul['XB']),
                Rapport::indicateur("Excédent brut d'exploitation", $cumul['XD']),
                Rapport::indicateur('Résultat net', $cumul['XI']),
            ],
            'tableaux'   => [['titre' => "Compte d'exploitation mensuel", 'colonnes' => $colonnes, 'lignes' => $lignes]],
            'graphiques' => [[
                'titre' => "Chiffre d'affaires et résultat net par mois", 'type' => 'bar', 'etiquettes' => $etiquettes,
                'series' => [['nom' => "Chiffre d'affaires", 'valeurs' => $serie('XB')], ['nom' => 'Résultat net', 'valeurs' => $serie('XI')]],
            ]],
        ]);
    }

    // =====================================================================
    // Tableau des flux de trésorerie
    // =====================================================================

    /**
     * Méthode indirecte (SYSCOHADA révisé), à partir des mouvements de chaque
     * compte sur la période. La variation de trésorerie (ZG) est celle des
     * comptes de classe 5 : exacte par construction. Les rubriques la
     * décomposent ; ce qu'aucune ne peut expliquer (écriture déséquilibrée,
     * transfert d'immobilisation en cours, réévaluation…) apparaît sur une
     * ligne « Mouvements non ventilés », jamais noyé dans une autre.
     *
     *   CAFG = résultat net + dotations (68, 69, 85) − reprises (79, 86)
     *          − produits de cession (82) + valeurs comptables cédées (81)
     *   BFR  : stocks (3) ; classe 4 selon le solde (débiteur → créances,
     *          créditeur → passif circulant), HAO 484/488 à part
     *   Investissement : immobilisations 21 à 27 hors pièces de cession,
     *          fournisseurs d'immobilisations (481, 482), prix de cession (82, 485)
     *   Financement : capital (10 sauf 104), subventions reçues (crédit 14),
     *          prélèvements (104), affectation et dividendes (11, 12, 13, 465),
     *          emprunts (16, 17, 18 : crédits / débits)
     *   Hors flux : amortissements et provisions (28, 29, 15, 19), reprises de
     *          subventions (débit 14).
     */
    public function fluxTresorerie(ContexteRapport $ctx): array
    {
        $borne = $ctx->bornePeriode();
        $courant = $this->courantPeriode($ctx);
        $ouverture = $this->parCompte($ctx, fn (Builder $q) => $ctx->ouverture($q));
        $mouvements = $this->parCompte($ctx, $courant);
        $ctx->signalerEnAttente(fn (Builder $q) => $ctx->ouverture($q), $courant);

        // Immobilisations hors pièces de cession (la sortie d'un bien cédé n'est pas un flux).
        $cessions = $ctx->lignes()->where('p.numero_de_compte', 'like', '81%');
        $ctx->courant($cessions, null, $borne);
        $cessions->select('e.n_saisie');
        $immo = $ctx->lignes()->where('p.numero_de_compte', 'like', '2%')
            ->where('p.numero_de_compte', 'not like', '28%')->where('p.numero_de_compte', 'not like', '29%')
            ->whereNotIn('e.n_saisie', $cessions);
        $ctx->courant($immo, null, $borne);
        $horsCession = [];
        foreach ($immo->groupBy('p.numero_de_compte')->selectRaw('p.numero_de_compte as numero, COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c')->get() as $r) {
            $horsCession[trim((string) $r->numero)] = ['d' => (float) $r->d, 'c' => (float) $r->c];
        }

        $D = fn (array $source, array $prefixes, array $exclus = [], string $sens = 'solde') => $this->somme($source, $prefixes, $exclus, $sens);

        [$resultat] = PlanSyscohada::compteDeResultat($this->gestion($mouvements));
        $f = [];
        $f['FA'] = $resultat['XI'] + $D($mouvements, ['68', '69', '85', '79', '86', '81', '82']);
        $f['FB'] = -$D($mouvements, ['484', '488']);
        $f['FC'] = -$D($mouvements, ['3']);
        $f['FD'] = 0.0;
        $f['FE'] = 0.0;
        foreach ($mouvements as $n => $c) {
            $n = (string) $n;
            if ($n[0] !== '4' || PlanSyscohada::commence($n, ['481', '482', '484', '485', '488', '465'])) {
                continue;
            }
            $variation = -($c['d'] - $c['c']);
            $cloture = ($ouverture[$n]['d'] ?? 0.0) - ($ouverture[$n]['c'] ?? 0.0) + $c['d'] - $c['c'];
            $creance = str_starts_with($n, '49') ? !str_starts_with($n, '499') : $cloture > 0;
            $f[$creance ? 'FD' : 'FE'] += $variation;
        }
        $f['FF'] = -$D($horsCession, ['20', '21']);
        $f['FG'] = -$D($horsCession, ['22', '23', '24', '25']) - $D($mouvements, ['481', '482']);
        $f['FH'] = -$D($horsCession, ['26', '27'], [], 'debit');
        $f['FI'] = -$D($mouvements, ['82'], ['826']) - $D($mouvements, ['485']);
        $f['FJ'] = -$D($mouvements, ['826']) + $D($horsCession, ['26', '27'], [], 'credit');
        $f['FK'] = -$D($mouvements, ['10'], ['104']);
        $f['FL'] = $D($mouvements, ['14'], [], 'credit');
        $f['FM'] = -$D($mouvements, ['104']);
        $f['FN'] = -$D($mouvements, ['11', '12', '13', '465']);
        $f['FO'] = $D($mouvements, ['16'], [], 'credit');
        $f['FP'] = $D($mouvements, ['17', '18'], [], 'credit');
        $f['FQ'] = -$D($mouvements, ['16', '17', '18'], [], 'debit');

        $f['ZA'] = $D($ouverture, ['5']);
        $f['ZG'] = $D($mouvements, ['5']);
        $f['ZH'] = $f['ZA'] + $f['ZG'];
        $f['ZB'] = $f['FA'] + $f['FB'] + $f['FC'] + $f['FD'] + $f['FE'];
        $f['ZC'] = $f['FF'] + $f['FG'] + $f['FH'] + $f['FI'] + $f['FJ'];
        $f['ZD'] = $f['FK'] + $f['FL'] + $f['FM'] + $f['FN'];
        $f['ZE'] = $f['FO'] + $f['FP'] + $f['FQ'];
        $f['ZF'] = $f['ZD'] + $f['ZE'];
        $f['ZX'] = $f['ZG'] - ($f['ZB'] + $f['ZC'] + $f['ZF']);

        if (abs($f['ZX']) > self::TOLERANCE) {
            $ctx->avertissements[] = $this->fcfaTexte($f['ZX']) . " de mouvements n'ont pas pu être rattachés à une rubrique (écritures déséquilibrées, transferts d'immobilisations en cours, réévaluations…) : ils figurent sur la ligne « Mouvements non ventilés ». La variation de trésorerie reste exacte.";
        }
        $this->signalerHors($ctx, array_keys(array_filter($mouvements, fn ($c, $n) => !in_array(((string) $n)[0], ['1', '2', '3', '4', '5', '6', '7', '8'], true), ARRAY_FILTER_USE_BOTH)));

        $lignes = [];
        foreach (PlanSyscohada::FLUX as [$ref, $libelle, $type, $niveau]) {
            if ($ref === null) {
                $lignes[] = Rapport::ligne('titre', 0, ['ref' => null, 'libelle' => $libelle]);
                continue;
            }
            if ($ref === 'ZX' && abs($f['ZX']) <= self::TOLERANCE) {
                continue;
            }
            $lignes[] = Rapport::ligne($type, $niveau, ['ref' => $ref === 'ZX' ? null : $ref, 'libelle' => $libelle, 'montant' => Rapport::fcfa($f[$ref])]);
        }

        return Rapport::reponse('flux-tresorerie', 'Tableau des flux de trésorerie', $ctx, [
            'sous_titre'  => $this->sousTitreCumule($ctx),
            'indicateurs' => [
                Rapport::indicateur('Trésorerie au début', $f['ZA']),
                Rapport::indicateur("Capacité d'autofinancement", $f['FA']),
                Rapport::indicateur('Flux des activités opérationnelles', $f['ZB']),
                Rapport::indicateur('Trésorerie à la fin', $f['ZH']),
            ],
            'tableaux' => [[
                'titre'    => 'Tableau des flux de trésorerie',
                'colonnes' => [Rapport::colonne('ref', 'Réf.'), Rapport::colonne('libelle', 'Libellé'), Rapport::colonne('montant', 'Montant', 'montant')],
                'lignes'   => $lignes,
            ]],
        ]);
    }

    // =====================================================================
    // Outils
    // =====================================================================

    /** Les écritures courantes, bornées à la fin du mois demandé s'il y en a un. */
    private function courantPeriode(ContexteRapport $ctx): \Closure
    {
        return fn (Builder $q) => $ctx->courant($q, null, $ctx->bornePeriode());
    }

    /**
     * Débits et crédits par numéro de compte.
     *
     * @return array<string, array{intitule: string, d: float, c: float}>
     */
    public function parCompte(ContexteRapport $ctx, \Closure $ensemble): array
    {
        $q = $ctx->lignes();
        $ensemble($q);
        $comptes = [];
        foreach ($q->groupBy('p.numero_de_compte')
            ->selectRaw('p.numero_de_compte as numero, MAX(p.intitule) as intitule, COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c')
            ->get() as $r) {
            $n = trim((string) $r->numero);
            if ($n === '') {
                continue;
            }
            $comptes[$n] ??= ['intitule' => (string) $r->intitule, 'd' => 0.0, 'c' => 0.0];
            $comptes[$n]['d'] += (float) $r->d;
            $comptes[$n]['c'] += (float) $r->c;
        }

        // NB : PHP range les numéros de compte comme clés entières ; caster en chaîne à l'usage.
        return $comptes;
    }

    /**
     * Débits et crédits par tiers, sur les comptes de tiers (classe 4) : une
     * ligne de charge qui porte aussi le tiers ne doit pas compter deux fois.
     */
    private function parTiers(ContexteRapport $ctx, \Closure $ensemble): array
    {
        $q = $ctx->lignes()->join('plan_tiers as t', 'e.plan_tiers_id', '=', 't.id')
            ->where('p.numero_de_compte', 'like', '4%');
        $ensemble($q);
        $tiers = [];
        foreach ($q->groupBy('t.id', 't.numero_de_tiers', 't.intitule', 't.type_de_tiers')
            ->selectRaw('t.id as id, t.numero_de_tiers as numero, t.intitule as intitule, t.type_de_tiers as type, MIN(p.numero_de_compte) as compte, COALESCE(SUM(e.debit), 0) as d, COALESCE(SUM(e.credit), 0) as c')
            ->get() as $r) {
            $tiers[(int) $r->id] = [
                'numero' => (string) $r->numero, 'intitule' => (string) $r->intitule, 'type' => (string) $r->type,
                'compte' => trim((string) $r->compte), 'd' => (float) $r->d, 'c' => (float) $r->c,
            ];
        }

        return $tiers;
    }

    public function typeTiers(?string $type): ?string
    {
        if ($type === null || $type === '') {
            return null;
        }
        if (!in_array($type, ['clients', 'fournisseurs'], true)) {
            throw new ErreurRapport('type_tiers invalide : clients ou fournisseurs.', 422);
        }

        return $type;
    }

    public function categorieTiers(string $type, string $compte): string
    {
        $type = mb_strtolower(trim($type));
        return match (true) {
            str_starts_with($type, 'client')      => 'clients',
            str_starts_with($type, 'fournisseur') => 'fournisseurs',
            str_starts_with($compte, '41')        => 'clients',
            str_starts_with($compte, '40')        => 'fournisseurs',
            default                               => 'autres',
        };
    }

    /** Les seuls comptes de gestion (classes 6, 7, 8), solde débit − crédit. */
    private function gestion(array $comptes): array
    {
        $gestion = [];
        foreach ($comptes as $n => $c) {
            if (in_array(((string) $n)[0], ['6', '7', '8'], true)) {
                $gestion[(string) $n] = $c['d'] - $c['c'];
            }
        }

        return $gestion;
    }

    /** Somme sur des préfixes : solde (débit − crédit), débits ou crédits. */
    private function somme(array $source, array $prefixes, array $exclus, string $sens): float
    {
        $total = 0.0;
        foreach ($source as $n => $c) {
            $n = (string) $n;
            if (!PlanSyscohada::commence($n, $prefixes) || ($exclus && PlanSyscohada::commence($n, $exclus))) {
                continue;
            }
            $total += match ($sens) {
                'debit'  => $c['d'],
                'credit' => $c['c'],
                default  => $c['d'] - $c['c'],
            };
        }

        return $total;
    }

    /** @return array<string, array> classe → comptes */
    private function groupesParClasse(array $comptes, ?string $classe): array
    {
        $groupes = [];
        foreach ($comptes as $numero => $c) {
            $chiffre = ((string) $numero)[0];
            if ($classe && $chiffre !== $classe) {
                continue;
            }
            if (abs($c['ouv']) < 0.005 && abs($c['d']) < 0.005 && abs($c['c']) < 0.005) {
                continue;
            }
            $groupes[$chiffre][$numero] = $c;
        }
        ksort($groupes);

        return $groupes;
    }

    private function enTetesBalance(string $cle, string $libelle): array
    {
        return [
            Rapport::colonne($cle, $libelle), Rapport::colonne('intitule', 'Intitulé'),
            Rapport::colonne('ouverture_debit', 'Ouverture débit', 'montant'), Rapport::colonne('ouverture_credit', 'Ouverture crédit', 'montant'),
            Rapport::colonne('mouvements_debit', 'Mouvements débit', 'montant'), Rapport::colonne('mouvements_credit', 'Mouvements crédit', 'montant'),
            Rapport::colonne('solde_debit', 'Solde débiteur', 'montant'), Rapport::colonne('solde_credit', 'Solde créditeur', 'montant'),
        ];
    }

    private function colonnesBalance(array $v): array
    {
        return [
            'ouverture_debit' => Rapport::fcfa($v['od']), 'ouverture_credit' => Rapport::fcfa($v['oc']),
            'mouvements_debit' => Rapport::fcfa($v['md']), 'mouvements_credit' => Rapport::fcfa($v['mc']),
            'solde_debit' => Rapport::fcfa($v['sd']), 'solde_credit' => Rapport::fcfa($v['sc']),
        ];
    }

    private function signalerHors(ContexteRapport $ctx, array $comptes): void
    {
        $comptes = array_values(array_unique(array_map('strval', $comptes)));
        if ($comptes) {
            sort($comptes);
            $ctx->avertissements[] = 'Comptes hors des états SYSCOHADA, non repris : ' . implode(', ', array_slice($comptes, 0, 10))
                . (count($comptes) > 10 ? '…' : '') . '.';
        }
    }

    private function sousTitreCumule(ContexteRapport $ctx): string
    {
        return $ctx->intituleExercice() . ' · du ' . ContexteRapport::date($ctx->debutExercice) . ' au ' . ContexteRapport::date($ctx->finPeriode());
    }

    private function fcfaTexte(float $montant): string
    {
        return number_format(round($montant), 0, ',', ' ') . ' FCFA';
    }

    public static function moisCourt(Carbon $d): string
    {
        $courts = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

        return $courts[$d->month - 1] . ' ' . $d->format('y');
    }
}

