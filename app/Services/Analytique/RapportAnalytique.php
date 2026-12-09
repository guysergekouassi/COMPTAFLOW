<?php

namespace App\Services\Analytique;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rapport analytique : le compte d'exploitation de chaque section, axe par
 * axe, avec les soldes intermédiaires (valeur ajoutée, EBE, résultat
 * d'exploitation, résultat net).
 *
 * Pour chaque axe, la colonne « Non ventilé » reprend ce que la comptabilité
 * générale porte sans section sur cet axe : la colonne Total égale donc
 * toujours le compte de résultat général, ce qui sert de contrôle.
 *
 * Montants signés « produit − charge » : un produit est positif, une charge
 * négative, et chaque solde est la somme des rubriques qui le précèdent.
 */
class RapportAnalytique
{
    /**
     * Rubriques dans l'ordre d'affichage. Un compte va à la première rubrique
     * dont un préfixe lui correspond ; à défaut, à la rubrique de repli de sa
     * classe (6 → autres charges, 7 → autres produits, 8 → HAO).
     */
    public const RUBRIQUES = [
        'ca'              => ['Chiffre d\'affaires', ['70'], 'produits', '70'],
        'autres_produits' => ['Autres produits d\'exploitation', ['71', '72', '73', '75', '78'], 'produits', '71-78'],
        'achats'          => ['Achats consommés', ['60'], 'consommations', '60'],
        'transports'      => ['Transports', ['61'], 'consommations', '61'],
        'services'        => ['Services extérieurs', ['62', '63'], 'consommations', '62-63'],
        'impots'          => ['Impôts et taxes', ['64'], 'consommations', '64'],
        'autres_charges'  => ['Autres charges', ['65'], 'consommations', '65'],
        'personnel'       => ['Charges de personnel', ['66'], 'personnel', '66'],
        'dotations'       => ['Dotations nettes aux amortissements et provisions', ['68', '69', '79'], 'dotations', '68-69 / 79'],
        'produits_fin'    => ['Produits financiers', ['77'], 'financier', '77'],
        'charges_fin'     => ['Frais financiers', ['67'], 'financier', '67'],
        'hao'             => ['Résultat hors activités ordinaires', ['81', '82', '83', '84', '85', '86', '87', '88'], 'hao', '81-88'],
        'impot_resultat'  => ['Impôt sur le résultat', ['89'], 'hao', '89'],
    ];

    /** Soldes intermédiaires : clé => [libellé, rubrique après laquelle il s'affiche, rubriques cumulées]. */
    public const SOLDES = [
        'va'  => ['Valeur ajoutée', 'autres_charges', ['ca', 'autres_produits', 'achats', 'transports', 'services', 'impots', 'autres_charges']],
        'ebe' => ['Excédent brut d\'exploitation (EBE)', 'personnel', ['ca', 'autres_produits', 'achats', 'transports', 'services', 'impots', 'autres_charges', 'personnel']],
        'rex' => ['Résultat d\'exploitation', 'dotations', ['ca', 'autres_produits', 'achats', 'transports', 'services', 'impots', 'autres_charges', 'personnel', 'dotations']],
        'rn'  => ['Résultat net', 'impot_resultat', null],
    ];

    /** Groupes d'affichage (bandeaux) et la rubrique qui les ouvre. */
    public const GROUPES = [
        'ca'           => 'Produits d\'exploitation',
        'achats'       => 'Consommations de l\'exercice',
        'personnel'    => 'Charges de personnel',
        'dotations'    => 'Amortissements et provisions',
        'produits_fin' => 'Activité financière',
        'hao'          => 'Hors activités ordinaires et impôt',
    ];

    public static function rubriqueDuCompte(string $numero): ?string
    {
        foreach (self::RUBRIQUES as $cle => [, $prefixes]) {
            foreach ($prefixes as $p) {
                if (str_starts_with($numero, $p)) {
                    return $cle;
                }
            }
        }
        return match ($numero[0] ?? '') {
            '6' => 'autres_charges',
            '7' => 'autres_produits',
            '8' => 'hao',
            default => null,
        };
    }

    /**
     * @param array{date_debut?:string,date_fin?:string} $filtres
     * @return array{axes: array<int, array>, rubriques: array, soldes: array}
     */
    public function calculer(int $companyId, ?int $exerciceId, array $filtres = []): array
    {
        $general = $this->generalParCompte($companyId, $exerciceId, $filtres);
        $ventile = $this->ventileParSectionEtCompte($companyId, $exerciceId, $filtres);

        $axes = DB::table('axes_analytiques')->where('company_id', $companyId)
            ->whereNull('deleted_at')->orderBy('code')->get(['id', 'code', 'libelle']);
        $sections = DB::table('sections_analytiques')->where('company_id', $companyId)
            ->whereNull('deleted_at')->orderBy('code')->get(['id', 'axe_id', 'code', 'libelle'])
            ->groupBy('axe_id');

        $resultat = [];
        foreach ($axes as $axe) {
            $secs = ($sections[$axe->id] ?? collect())->values();
            $colonnes = $secs->pluck('id')->map(fn ($id) => (int) $id)->all();

            // Rubriques × colonnes (sections, nv, total)
            $valeurs = [];
            foreach (array_keys(self::RUBRIQUES) as $r) {
                $valeurs[$r] = array_fill_keys(array_merge($colonnes, ['nv', 'total']), 0.0);
            }

            $ventileAxe = [];
            foreach ($ventile[$axe->id] ?? [] as $l) {
                $r = self::rubriqueDuCompte($l->numero);
                if (!$r || !in_array((int) $l->section_id, $colonnes, true)) {
                    continue;
                }
                $valeurs[$r][(int) $l->section_id] += $l->net;
                $ventileAxe[$l->numero] = ($ventileAxe[$l->numero] ?? 0) + $l->net;
            }

            foreach ($general as $numero => $net) {
                $r = self::rubriqueDuCompte($numero);
                if (!$r) {
                    continue;
                }
                $valeurs[$r]['total'] += $net;
                $valeurs[$r]['nv'] += $net - ($ventileAxe[$numero] ?? 0);
            }

            $soldes = [];
            foreach (self::SOLDES as $cle => [, , $rubriques]) {
                $rubriques ??= array_keys(self::RUBRIQUES);
                $soldes[$cle] = array_fill_keys(array_merge($colonnes, ['nv', 'total']), 0.0);
                foreach ($rubriques as $r) {
                    foreach ($soldes[$cle] as $col => $_) {
                        $soldes[$cle][$col] += $valeurs[$r][$col];
                    }
                }
            }

            // Charges (montant positif) et structure des charges, pour les vues B et C.
            $charges = array_fill_keys(array_merge($colonnes, ['nv', 'total']), 0.0);
            foreach ($valeurs as $r => $cols) {
                foreach ($cols as $col => $v) {
                    if ($v < 0) {
                        $charges[$col] += -$v;
                    }
                }
            }

            $resultat[] = [
                'id'       => (int) $axe->id,
                'code'     => $axe->code,
                'libelle'  => $axe->libelle,
                'sections' => $secs->map(fn ($s) => ['id' => (int) $s->id, 'code' => $s->code, 'libelle' => $s->libelle])->all(),
                'valeurs'  => $valeurs,
                'soldes'   => $soldes,
                'charges'  => $charges,
                'ventile'  => array_sum(array_map(fn ($c) => abs($c), $ventileAxe)) > 0,
            ];
        }

        return ['axes' => $resultat, 'rubriques' => self::RUBRIQUES, 'soldes' => self::SOLDES];
    }

    /** Solde « crédit − débit » de chaque compte de gestion (classes 6, 7, 8) en comptabilité générale. */
    private function generalParCompte(int $companyId, ?int $exerciceId, array $filtres): array
    {
        $q = DB::table('ecriture_comptables as e')
            ->join('plan_comptables as pc', 'pc.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where(function ($w) {
                $w->where('pc.numero_de_compte', 'like', '6%')
                  ->orWhere('pc.numero_de_compte', 'like', '7%')
                  ->orWhere('pc.numero_de_compte', 'like', '8%');
            });
        $this->filtrer($q, $exerciceId, $filtres);

        return $q->groupBy('pc.numero_de_compte')
            ->selectRaw('pc.numero_de_compte as numero, SUM(e.credit) - SUM(e.debit) as net')
            ->pluck('net', 'numero')->map(fn ($v) => (float) $v)->all();
    }

    /**
     * Ventilations des comptes de gestion, par axe, section et compte. Le
     * montant de ventilation est porté du côté de l'écriture (débit ou
     * crédit) ; un avoir a un montant négatif.
     *
     * @return array<int, Collection>
     */
    private function ventileParSectionEtCompte(int $companyId, ?int $exerciceId, array $filtres): array
    {
        $q = DB::table('ventilations_analytiques as v')
            ->join('ecriture_comptables as e', 'e.id', '=', 'v.ecriture_id')
            ->join('sections_analytiques as s', 's.id', '=', 'v.section_id')
            ->join('plan_comptables as pc', 'pc.id', '=', 'e.plan_comptable_id')
            ->where('e.company_id', $companyId)
            ->where('s.company_id', $companyId);
        $this->filtrer($q, $exerciceId, $filtres);

        return $q->groupBy('s.axe_id', 'v.section_id', 'pc.numero_de_compte')
            ->selectRaw('s.axe_id, v.section_id, pc.numero_de_compte as numero,
                SUM(CASE WHEN e.credit <> 0 THEN v.montant ELSE 0 END)
              - SUM(CASE WHEN e.debit <> 0 THEN v.montant ELSE 0 END) as net')
            ->get()
            ->map(function ($l) { $l->net = (float) $l->net; return $l; })
            ->groupBy('axe_id')->all();
    }

    private function filtrer($q, ?int $exerciceId, array $filtres): void
    {
        if ($exerciceId) {
            $q->where('e.exercices_comptables_id', $exerciceId);
        }
        if (!empty($filtres['date_debut'])) {
            $q->whereDate('e.date', '>=', $filtres['date_debut']);
        }
        if (!empty($filtres['date_fin'])) {
            $q->whereDate('e.date', '<=', $filtres['date_fin']);
        }
    }
}
