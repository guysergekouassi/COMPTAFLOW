<?php

namespace App\Services\IA;

use App\Models\IaLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Indicateurs de coût et de performance de l'IA pour UNE entreprise,
 * lus dans le journal des appels (ia_logs). Rendu : gouvernance/controle/_ia.
 */
class AuditIa
{
    public static function indicateurs(int $companyId, ?\Carbon\Carbon $debut = null, ?\Carbon\Carbon $fin = null): array
    {
        $debut = $debut ? Carbon::parse($debut)->startOfDay() : Carbon::now()->subMonths(11)->startOfMonth();
        $fin = $fin ? Carbon::parse($fin)->endOfDay() : Carbon::now()->endOfDay();

        $modele = ConfigurationIa::pourEntreprise($companyId);
        $base = [
            'periode' => ['debut' => $debut, 'fin' => $fin],
            'actif' => $modele !== null,
            'libelle' => $modele['libelle'] ?? null,
            'quota' => ConfigurationIa::quotaRestant($companyId),
        ];

        $logs = Schema::hasColumn('ia_logs', 'usage')
            ? IaLog::where('company_id', $companyId)
                ->whereBetween('created_at', [$debut, $fin])
                ->get(['id', 'user_id', 'usage', 'status', 'duree_ms', 'cout', 'prompt_tokens', 'response_tokens', 'lignes_proposees', 'lignes_corrigees', 'created_at'])
            : collect();

        $scans = $logs->whereIn('usage', ['scan', 'scan_lot']);

        $global = self::agreger($logs);
        $base += [
            'nombre_appels' => $global['appels'],
            'nombre_scans' => $scans->count(),
            'nombre_chats' => $logs->where('usage', 'chat')->count(),
            'cout_total' => $global['cout'],
            'cout_par_scan' => $scans->count() ? round($scans->sum('cout') / $scans->count(), 2) : 0.0,
            'cout_moyen_appel' => $global['appels'] ? round($global['cout'] / $global['appels'], 2) : 0.0,
            'temps_moyen_scan_ms' => self::moyenne($scans->pluck('duree_ms')),
            'temps_moyen_ms' => $global['temps_moyen_ms'],
            'taux_reussite' => $global['taux_reussite'],
            'taux_echec' => $global['taux_echec'],
            'taux_precision' => $global['taux_precision'],
            'lignes_proposees' => $global['lignes_proposees'],
            'lignes_corrigees' => $global['lignes_corrigees'],
            'tokens_entree' => (int) $logs->sum('prompt_tokens'),
            'tokens_sortie' => (int) $logs->sum('response_tokens'),
        ];

        // Évolution mensuelle : tous les mois de la période, même vides.
        $parMois = [];
        $groupes = $logs->groupBy(fn ($l) => Carbon::parse($l->created_at)->format('Y-m'));
        for ($m = $debut->copy()->startOfMonth(); $m->lte($fin); $m->addMonth()) {
            $cle = $m->format('Y-m');
            $parMois[] = ['mois' => $cle, 'libelle' => ucfirst($m->locale('fr')->translatedFormat('M Y'))]
                + self::agreger($groupes->get($cle, collect()));
        }
        $base['par_mois'] = $parMois;

        $noms = User::whereIn('id', $logs->pluck('user_id')->filter()->unique())->get()
            ->mapWithKeys(fn ($u) => [$u->id => trim(($u->name ?? '').' '.($u->last_name ?? '')) ?: ($u->email_adresse ?? 'Utilisateur #'.$u->id)]);
        $base['par_utilisateur'] = $logs->groupBy(fn ($l) => (int) $l->user_id)
            ->map(fn ($g, $uid) => ['user_id' => $uid ?: null, 'nom' => $uid ? ($noms[$uid] ?? 'Utilisateur #'.$uid) : 'Système'] + self::agreger($g))
            ->sortByDesc('appels')->values()->all();

        $base['par_usage'] = collect(ConfigurationIa::USAGES)
            ->map(fn ($libelle, $usage) => ['usage' => $usage, 'libelle' => $libelle] + self::agreger($logs->where('usage', $usage)))
            ->values()->all();

        return $base;
    }

    /** Agrégats communs à toutes les ventilations. */
    private static function agreger(Collection $logs): array
    {
        $appels = $logs->count();
        $echecs = $logs->where('status', 'error')->count();
        $valides = $logs->whereNotNull('lignes_corrigees')->where('lignes_proposees', '>', 0);
        $proposees = (int) $valides->sum('lignes_proposees');
        $corrigees = (int) $valides->sum('lignes_corrigees');

        return [
            'appels' => $appels,
            'scans' => $logs->whereIn('usage', ['scan', 'scan_lot'])->count(),
            'reussis' => $appels - $echecs,
            'echecs' => $echecs,
            'cout' => round((float) $logs->sum('cout'), 2),
            'temps_moyen_ms' => self::moyenne($logs->pluck('duree_ms')),
            'taux_reussite' => $appels ? round(($appels - $echecs) * 100 / $appels, 1) : null,
            'taux_echec' => $appels ? round($echecs * 100 / $appels, 1) : null,
            'lignes_proposees' => $proposees,
            'lignes_corrigees' => $corrigees,
            'taux_precision' => $proposees ? round(($proposees - $corrigees) * 100 / $proposees, 1) : null,
        ];
    }

    private static function moyenne(Collection $valeurs): ?int
    {
        $v = $valeurs->filter(fn ($x) => $x !== null);

        return $v->count() ? (int) round($v->avg()) : null;
    }
}
