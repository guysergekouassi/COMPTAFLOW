<?php

namespace App\Services\Rapprochement;

/**
 * Rapprochement automatique relevé ↔ comptabilité, un pour un.
 *
 * Tout est exprimé du point de vue du compte banque :
 *   - ligne de relevé : « entree » = crédit banque, « sortie » = débit banque ;
 *   - écriture du compte 52x : « entree » = débit, « sortie » = crédit.
 * Une ligne et une écriture sont candidates si elles ont le même montant dans
 * le même sens de trésorerie (donc sens comptables opposés) et des dates
 * distantes d'au plus `toleranceJours`. Parmi les candidates, la plus proche en
 * date puis la plus ressemblante (libellé, référence) l'emporte ; chaque ligne
 * et chaque écriture ne servent qu'une fois.
 *
 * Entrées : tableaux de ['id', 'date' (Y-m-d), 'entree', 'sortie', 'libelle', 'reference'].
 */
class RapprochementMatcher
{
    public const TOLERANCE_DEFAUT = 5;

    /**
     * @return array<int|string, int|string> id ligne de relevé => id écriture
     */
    public function apparier(array $banque, array $compta, int $toleranceJours = self::TOLERANCE_DEFAUT): array
    {
        // Index des écritures par montant signé (entrée positive, sortie négative).
        $parMontant = [];
        foreach ($compta as $e) {
            $cle = $this->cleMontant($e);
            if ($cle !== null) {
                $parMontant[$cle][] = $e;
            }
        }

        $candidats = [];
        foreach ($banque as $l) {
            $cle = $this->cleMontant($l);
            if ($cle === null || empty($parMontant[$cle])) {
                continue;
            }
            $jourLigne = $this->jour($l['date']);
            foreach ($parMontant[$cle] as $e) {
                $ecart = abs($jourLigne - $this->jour($e['date']));
                if ($ecart > $toleranceJours) {
                    continue;
                }
                $candidats[] = [
                    'ligne'    => $l['id'],
                    'ecriture' => $e['id'],
                    'score'    => $ecart - 3 * $this->ressemblance($l, $e),
                    'ecart'    => $ecart,
                ];
            }
        }

        usort($candidats, fn ($a, $b) => [$a['score'], $a['ecart'], (string) $a['ligne'], (string) $a['ecriture']]
            <=> [$b['score'], $b['ecart'], (string) $b['ligne'], (string) $b['ecriture']]);

        $paires = [];
        $prises = [];
        foreach ($candidats as $c) {
            if (isset($paires[$c['ligne']]) || isset($prises[$c['ecriture']])) {
                continue;
            }
            $paires[$c['ligne']] = $c['ecriture'];
            $prises[$c['ecriture']] = true;
        }

        return $paires;
    }

    /**
     * Ressemblance entre 0 et 1 : référence retrouvée (1) ou part de mots communs.
     */
    public function ressemblance(array $ligne, array $ecriture): float
    {
        $refL = $this->normaliser($ligne['reference'] ?? '');
        $refE = $this->normaliser($ecriture['reference'] ?? '');
        $libL = $this->normaliser($ligne['libelle'] ?? '');
        $libE = $this->normaliser($ecriture['libelle'] ?? '');

        if ($refL !== '' && strlen($refL) >= 3 && ($refL === $refE || str_contains(" $libE ", " $refL "))) {
            return 1.0;
        }
        if ($refE !== '' && strlen($refE) >= 3 && str_contains(" $libL ", " $refE ")) {
            return 1.0;
        }

        $motsL = $this->mots($libL . ' ' . $refL);
        $motsE = $this->mots($libE . ' ' . $refE);
        if (!$motsL || !$motsE) {
            return 0.0;
        }
        $communs = count(array_intersect($motsL, $motsE));

        return $communs / min(count($motsL), count($motsE));
    }

    private function cleMontant(array $x): ?string
    {
        $net = round((float) ($x['entree'] ?? 0) - (float) ($x['sortie'] ?? 0), 2);

        return abs($net) < 0.005 ? null : number_format($net, 2, '.', '');
    }

    private function jour(string $date): int
    {
        return intdiv((int) strtotime(substr($date, 0, 10) . ' 12:00:00 UTC'), 86400);
    }

    private function normaliser(?string $s): string
    {
        $s = (string) $s;
        $s = \Illuminate\Support\Str::ascii(mb_strtoupper($s));
        $s = preg_replace('/[^A-Z0-9]+/', ' ', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function mots(string $s): array
    {
        $vides = ['LES', 'DES', 'DU', 'DE', 'LA', 'LE', 'ET', 'PAR', 'POUR', 'SUR', 'AU', 'AUX', 'VIR', 'CHQ'];
        $mots = array_filter(explode(' ', $s), fn ($m) => strlen($m) >= 3 && !in_array($m, $vides, true));

        return array_values(array_unique($mots));
    }
}
