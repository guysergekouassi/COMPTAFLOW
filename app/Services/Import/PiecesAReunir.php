<?php

namespace App\Services\Import;

/**
 * Réunit les pièces qui ne s'équilibrent qu'ensemble.
 *
 * Sage n'exige pas qu'une pièce s'équilibre seule : une faute de frappe sur la
 * référence ou le n° de pièce d'une ligne la sépare de ses autres lignes.
 *
 *   BQE 675  CHN°4428086  401000  débit  188 800
 *   BQE 675  CHN°4428085  521001  crédit 188 800   ← référence mal saisie
 *
 * Regroupées par référence, ces deux lignes font deux pièces déséquilibrées ;
 * par n° de pièce, une seule, équilibrée. On réunit donc les pièces
 * déséquilibrées d'un même journal et d'un même mois qui partagent un n° de
 * pièce ou une référence, quand leur réunion s'équilibre. Une pièce que rien
 * ne compense reste en erreur.
 */
class PiecesAReunir
{
    /**
     * @param  array<string, array{groupe: string, solde: float, ns: array, ref: array}>  $pieces
     *         clé de pièce => journal|mois, débit − crédit, n° de pièce et références de ses lignes
     * @return array<string, string> pièce réunie => pièce qui l'accueille (les autres n'y sont pas)
     */
    public static function reunir(array $pieces): array
    {
        $parGroupe = [];
        foreach ($pieces as $cle => $p) {
            if (abs($p['solde']) > 0.01) {
                $parGroupe[$p['groupe']][] = (string) $cle;
            }
        }

        $vers = [];
        foreach ($parGroupe as $cles) {
            if (count($cles) < 2) {
                continue;
            }

            // Composantes : deux pièces se rejoignent si elles partagent un n° ou une référence.
            $parent = array_combine($cles, $cles);
            $racine = function (string $c) use (&$parent, &$racine): string {
                return $parent[$c] === $c ? $c : ($parent[$c] = $racine($parent[$c]));
            };
            $premier = [];
            foreach ($cles as $cle) {
                $valeurs = array_merge(
                    array_map(fn ($v) => 'N:' . $v, array_keys($pieces[$cle]['ns'])),
                    array_map(fn ($v) => 'R:' . $v, array_keys($pieces[$cle]['ref']))
                );
                foreach ($valeurs as $v) {
                    if ($v === 'N:' || $v === 'R:') {
                        continue;
                    }
                    if (isset($premier[$v])) {
                        $parent[$racine($cle)] = $racine($premier[$v]);
                    } else {
                        $premier[$v] = $cle;
                    }
                }
            }

            $composantes = [];
            foreach ($cles as $cle) {
                $composantes[$racine($cle)][] = $cle;
            }
            foreach ($composantes as $membres) {
                if (count($membres) < 2) {
                    continue;
                }
                $solde = array_sum(array_map(fn ($c) => $pieces[$c]['solde'], $membres));
                if (abs($solde) > 0.01) {
                    continue;
                }
                foreach (array_slice($membres, 1) as $c) {
                    $vers[$c] = $membres[0];
                }
            }
        }

        return $vers;
    }

    /** Ajoute une ligne à la description d'une pièce. */
    public static function ajouter(array &$pieces, string $cle, string $groupe, float $debit, float $credit, string $ns, string $ref): void
    {
        $pieces[$cle] ??= ['groupe' => $groupe, 'solde' => 0.0, 'ns' => [], 'ref' => []];
        $pieces[$cle]['solde'] += round($debit, 2) - round($credit, 2);
        $pieces[$cle]['ns'][$ns] = true;
        $pieces[$cle]['ref'][$ref] = true;
    }
}
