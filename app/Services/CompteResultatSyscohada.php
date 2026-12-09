<?php

namespace App\Services;

use App\Models\ExerciceComptable;
use Illuminate\Support\Facades\DB;

/**
 * Compte de résultat au format officiel SYSCOHADA révisé (Système Normal),
 * lignes TA à XI, tel qu'il figure dans la liasse DGI.
 *
 * Règles reprises de l'outil Excel DGI :
 *  - produits (T…) = crédit − débit, affichés en positif ;
 *  - charges (R…)  = débit − crédit, affichées en négatif ;
 *  - soldes (X…)   = somme algébrique des lignes qui les composent.
 * Chaque compte est rangé sur la ligne dont le préfixe est le plus long.
 */
class CompteResultatSyscohada
{
    /** ref => [libellé, note, type, préfixes | composantes] */
    public const LIGNES = [
        'TA' => ['Ventes de marchandises', '21', 'P', ['701']],
        'RA' => ['Achats de marchandises', '22', 'C', ['601']],
        'RB' => ['Variation de stocks de marchandises', '6', 'C', ['6031']],
        'XA' => ['MARGE COMMERCIALE (Somme TA à RB)', '', 'X', ['TA', 'RA', 'RB']],
        'TB' => ['Ventes de produits fabriqués', '21', 'P', ['702', '703', '704']],
        'TC' => ['Travaux, services vendus', '21', 'P', ['705', '706']],
        'TD' => ['Produits accessoires', '21', 'P', ['707', '708', '709', '70']],
        'XB' => ["CHIFFRE D'AFFAIRES (A + B + C + D)", '', 'X', ['TA', 'TB', 'TC', 'TD']],
        'TE' => ['Production stockée (ou déstockage)', '6', 'P', ['73']],
        'TF' => ['Production immobilisée', '21', 'P', ['72']],
        'TG' => ["Subventions d'exploitation", '21', 'P', ['71']],
        'TH' => ['Autres produits', '21', 'P', ['75', '74', '76', '7']],
        'TI' => ["Transferts de charges d'exploitation", '12', 'P', ['781', '78']],
        'RC' => ['Achats de matières premières et fournitures liées', '22', 'C', ['602']],
        'RD' => ['Variation de stocks de matières premières et fournitures liées', '6', 'C', ['6032']],
        'RE' => ['Autres achats', '22', 'C', ['604', '605', '608', '60']],
        'RF' => ["Variation de stocks d'autres approvisionnements", '6', 'C', ['6033']],
        'RG' => ['Transports', '23', 'C', ['61']],
        'RH' => ['Services extérieurs', '24', 'C', ['62', '63']],
        'RI' => ['Impôts et taxes', '25', 'C', ['64']],
        'RJ' => ['Autres charges', '26', 'C', ['65', '6']],
        'XC' => ['VALEUR AJOUTÉE (XB + RA + RB) + (Somme TE à RJ)', '', 'X', ['XB', 'RA', 'RB', 'TE', 'TF', 'TG', 'TH', 'TI', 'RC', 'RD', 'RE', 'RF', 'RG', 'RH', 'RI', 'RJ']],
        'RK' => ['Charges de personnel', '27', 'C', ['66']],
        'XD' => ["EXCÉDENT BRUT D'EXPLOITATION (XC + RK)", '28', 'X', ['XC', 'RK']],
        'TJ' => ["Reprises d'amortissements, provisions et dépréciations", '28', 'P', ['791', '798', '799', '79']],
        'RL' => ['Dotations aux amortissements, aux provisions et dépréciations', '3C & 28', 'C', ['681', '691', '68', '69']],
        'XE' => ["RÉSULTAT D'EXPLOITATION (XD + TJ + RL)", '', 'X', ['XD', 'TJ', 'RL']],
        'TK' => ['Revenus financiers et assimilés', '29', 'P', ['77']],
        'TL' => ['Reprises de provisions et dépréciations financières', '28', 'P', ['797']],
        'TM' => ['Transferts de charges financières', '12', 'P', ['787']],
        'RM' => ['Frais financiers et charges assimilées', '29', 'C', ['67']],
        'RN' => ['Dotations aux provisions et aux dépréciations financières', '3C & 28', 'C', ['697']],
        'XF' => ['RÉSULTAT FINANCIER (Somme TK à RN)', '', 'X', ['TK', 'TL', 'TM', 'RM', 'RN']],
        'XG' => ['RÉSULTAT DES ACTIVITÉS ORDINAIRES (XE + XF)', '', 'X', ['XE', 'XF']],
        'TN' => ["Produits des cessions d'immobilisations", '3D', 'P', ['82']],
        'TO' => ['Autres produits HAO', '30', 'P', ['84', '86', '88']],
        'RO' => ["Valeurs comptables des cessions d'immobilisations", '3D', 'C', ['81']],
        'RP' => ['Autres charges HAO', '30', 'C', ['83', '85']],
        'XH' => ['RÉSULTAT HORS ACTIVITÉS ORDINAIRES (Somme TN à RP)', '', 'X', ['TN', 'TO', 'RO', 'RP']],
        'RQ' => ['Participation des travailleurs', '30', 'C', ['87']],
        'RS' => ['Impôts sur le résultat', '37', 'C', ['89']],
        'XI' => ['RÉSULTAT NET (XG + XH + RQ + RS)', '', 'X', ['XG', 'XH', 'RQ', 'RS']],
    ];

    /** Lettres A à D affichées devant les composantes du chiffre d'affaires. */
    public const REPERES = ['TA' => 'A', 'TB' => 'B', 'TC' => 'C', 'TD' => 'D'];

    /** Lignes encadrées comme soldes majeurs. */
    public const SOLDES_MAJEURS = ['XB', 'XD', 'XE', 'XG', 'XI'];

    /**
     * @return array{lignes: array<string, array>, comptesNonClasses: array}
     */
    public function calculer(ExerciceComptable $exercice, int $companyId, ?\Carbon\Carbon $debut = null, ?\Carbon\Carbon $fin = null): array
    {
        $soldes = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as p', 'p.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('e.exercices_comptables_id', $exercice->id)
            ->when($debut, fn ($q) => $q->where('e.date', '>=', $debut->toDateString()))
            ->when($fin, fn ($q) => $q->where('e.date', '<=', $fin->toDateString()))
            ->where(function ($w) {
                $w->where('p.numero_de_compte', 'like', '6%')
                    ->orWhere('p.numero_de_compte', 'like', '7%')
                    ->orWhere('p.numero_de_compte', 'like', '8%');
            })
            ->groupBy('p.numero_de_compte', 'p.intitule')
            ->selectRaw('p.numero_de_compte as numero, p.intitule, SUM(e.debit) as debit, SUM(e.credit) as credit')
            ->orderBy('p.numero_de_compte')
            ->get();

        return $this->depuisSoldes($soldes->all());
    }

    /**
     * Classement de soldes déjà calculés (objets numero, intitule, debit, credit).
     *
     * @return array{lignes: array<string, array>, comptesNonClasses: array}
     */
    public function depuisSoldes(array $soldes): array
    {
        $index = $this->indexPrefixes();
        $lignes = [];
        foreach (self::LIGNES as $ref => [$lib, $note, $type]) {
            $lignes[$ref] = ['ref' => $ref, 'libelle' => $lib, 'note' => $note, 'type' => $type, 'montant' => 0.0, 'comptes' => []];
        }

        $nonClasses = [];
        foreach ($soldes as $s) {
            $num = (string) $s->numero;
            if (!in_array($num[0] ?? '', ['6', '7', '8'], true)) {
                continue;
            }
            $ref = $this->refPour($num, $index);
            $d = (float) $s->debit;
            $c = (float) $s->credit;
            if ($ref === null) {
                if (round($d - $c, 2) != 0.0) {
                    $nonClasses[] = ['numero' => $s->numero, 'intitule' => $s->intitule, 'solde' => $d - $c];
                }
                continue;
            }
            // Produits : C − D ; charges : −(D − C). Dans les deux cas : C − D.
            $montant = $c - $d;
            $lignes[$ref]['montant'] += $montant;
            if (round($montant, 2) != 0.0) {
                $lignes[$ref]['comptes'][] = ['numero' => $s->numero, 'intitule' => $s->intitule, 'montant' => $montant];
            }
        }

        foreach (self::LIGNES as $ref => [, , $type, $composantes]) {
            if ($type === 'X') {
                $lignes[$ref]['montant'] = array_sum(array_map(fn ($r) => $lignes[$r]['montant'], $composantes));
            }
        }

        return ['lignes' => $lignes, 'comptesNonClasses' => $nonClasses];
    }

    /** Préfixe → ref, triés du plus long au plus court. */
    private function indexPrefixes(): array
    {
        $index = [];
        foreach (self::LIGNES as $ref => [, , $type, $prefixes]) {
            if ($type === 'X') {
                continue;
            }
            foreach ($prefixes as $p) {
                $index[$p] = $ref;
            }
        }
        // Les comptes 8 non listés (80, 89x…) ne relèvent pas d'une ligne par défaut.
        uksort($index, fn ($a, $b) => strlen((string) $b) <=> strlen((string) $a) ?: strcmp((string) $a, (string) $b));

        return $index;
    }

    private function refPour(string $numero, array $index): ?string
    {
        foreach ($index as $prefixe => $ref) {
            if (str_starts_with($numero, (string) $prefixe)) {
                return $ref;
            }
        }

        return null;
    }
}
