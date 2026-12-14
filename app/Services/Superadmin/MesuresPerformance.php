<?php

namespace App\Services\Superadmin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enregistrement et lecture des temps d'exécution agrégés par jour
 * (table `mesures_performance`).
 *
 * Chaque requête incrémente une seule ligne (jour, route, type, entreprise,
 * utilisateur) : compteur, temps cumulé, pire temps et une tranche de
 * l'histogramme. Le 95e centile s'estime ensuite à partir de l'histogramme.
 */
class MesuresPerformance
{
    public const TABLE = 'mesures_performance';

    /** Tranches de l'histogramme : colonne => borne haute en ms (null = au-delà). */
    public const TRANCHES = ['t100' => 100, 't300' => 300, 't1000' => 1000, 't3000' => 3000, 'tplus' => null];

    /** Au-delà, une page ou une action est considérée comme lente. */
    public const SEUIL_LENT_MS = 1000;

    /** Conservation des mesures. */
    public const CONSERVATION_JOURS = 90;

    public static function tableDisponible(): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::hasTable(self::TABLE);
        }

        try {
            return (bool) Cache::store('file')->remember('mesures_performance_table', 600, fn () => Schema::hasTable(self::TABLE));
        } catch (\Throwable $e) {
            return Schema::hasTable(self::TABLE);
        }
    }

    public static function tranche(int $ms): string
    {
        foreach (self::TRANCHES as $colonne => $borne) {
            if ($borne === null || $ms <= $borne) {
                return $colonne;
            }
        }

        return 'tplus';
    }

    /** Ajoute une mesure à l'agrégat du jour. Ne lève jamais d'exception. */
    public static function enregistrer(string $route, string $type, int $companyId, int $userId, int $ms, bool $erreur = false): void
    {
        $ms = max(0, $ms);
        $cle = [
            'jour' => now()->toDateString(),
            'route' => mb_substr($route, 0, 190),
            'type' => $type === 'action' ? 'action' : 'page',
            'company_id' => max(0, $companyId),
            'user_id' => max(0, $userId),
        ];
        $tranche = self::tranche($ms);

        $increment = fn () => DB::table(self::TABLE)->where($cle)->update([
            'nb' => DB::raw('nb + 1'),
            'total_ms' => DB::raw('total_ms + ' . $ms),
            'max_ms' => DB::raw('CASE WHEN max_ms < ' . $ms . ' THEN ' . $ms . ' ELSE max_ms END'),
            $tranche => DB::raw($tranche . ' + 1'),
            'erreurs' => DB::raw('erreurs + ' . ($erreur ? 1 : 0)),
            'updated_at' => now(),
        ]);

        try {
            if ($increment() === 0) {
                try {
                    DB::table(self::TABLE)->insert(array_merge($cle, [
                        'nb' => 1, 'total_ms' => $ms, 'max_ms' => $ms,
                        't100' => 0, 't300' => 0, 't1000' => 0, 't3000' => 0, 'tplus' => 0,
                        'erreurs' => $erreur ? 1 : 0, 'updated_at' => now(),
                    ], [$tranche => 1]));
                } catch (\Illuminate\Database\QueryException $e) {
                    // Une autre requête a créé la ligne entre-temps.
                    $increment();
                }
            }

            // Purge occasionnelle, pour que la table reste petite.
            if (random_int(1, 500) === 1) {
                DB::table(self::TABLE)->where('jour', '<', now()->subDays(self::CONSERVATION_JOURS)->toDateString())->delete();
            }
        } catch (\Throwable $e) {
            // La mesure ne doit jamais gêner la requête.
        }
    }

    /**
     * Estimation du 95e centile à partir des tranches cumulées.
     *
     * @param  array<string,int|float|string|null>|object  $ligne  colonnes t100…tplus et nb
     * @return string libellé (« ≤ 300 ms », « > 3 s »…)
     */
    public static function p95($ligne): string
    {
        $ligne = (array) $ligne;
        $nb = (int) ($ligne['nb'] ?? 0);
        if ($nb === 0) {
            return '—';
        }
        $cumul = 0;
        foreach (self::TRANCHES as $colonne => $borne) {
            $cumul += (int) ($ligne[$colonne] ?? 0);
            if ($cumul >= 0.95 * $nb) {
                return $borne === null ? '> 3 s' : '≤ ' . self::duree($borne);
            }
        }

        return '> 3 s';
    }

    /** Part des requêtes au-delà d'une seconde, en %. */
    public static function partLente($ligne): float
    {
        $ligne = (array) $ligne;
        $nb = (int) ($ligne['nb'] ?? 0);

        return $nb ? round(((int) ($ligne['t3000'] ?? 0) + (int) ($ligne['tplus'] ?? 0)) / $nb * 100, 1) : 0.0;
    }

    public static function duree(int|float|null $ms): string
    {
        if ($ms === null) {
            return '—';
        }
        $ms = (float) $ms;
        if ($ms >= 1000) {
            return number_format($ms / 1000, $ms >= 10000 ? 0 : 1, ',', ' ') . ' s';
        }

        return number_format($ms, 0, ',', ' ') . ' ms';
    }

    /** Colonnes d'agrégation communes (SUM des compteurs, MAX du pire temps). */
    public static function selectAgregat(): array
    {
        return [
            DB::raw('SUM(nb) as nb'),
            DB::raw('SUM(total_ms) as total_ms'),
            DB::raw('MAX(max_ms) as max_ms'),
            DB::raw('SUM(t100) as t100'),
            DB::raw('SUM(t300) as t300'),
            DB::raw('SUM(t1000) as t1000'),
            DB::raw('SUM(t3000) as t3000'),
            DB::raw('SUM(tplus) as tplus'),
            DB::raw('SUM(erreurs) as erreurs'),
        ];
    }
}
