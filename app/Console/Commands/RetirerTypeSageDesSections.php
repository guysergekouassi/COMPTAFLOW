<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\SectionAnalytique;
use Illuminate\Console\Command;

/**
 * Retire le type Sage collé au nom des sections analytiques.
 *
 * Un plan analytique exporté de Sage avec le champ « Type » (« AD ») a été
 * importé avant que l'import ne sache le reconnaître : le type s'est collé à
 * l'intitulé — « ADAdministration » pour « Administration ». L'import est
 * corrigé ; cette commande répare les sections déjà créées.
 *
 * Elle ne touche qu'un nom qui commence par le type ET dont la suite reprend
 * l'abrégé : « ADMINISTRATION GENERALE » sans abrégé correspondant reste tel
 * quel. Rien n'est écrit sans --appliquer.
 */
class RetirerTypeSageDesSections extends Command
{
    protected $signature = 'analytique:retirer-type-sage
                            {entreprise : Identifiant, code (NEY-…) ou nom de l\'entreprise}
                            {--type=AD : Le type collé au début du nom}
                            {--appliquer : Enregistre la correction (sans cette option, simple simulation)}';

    protected $description = 'Retire le type Sage (« AD ») collé au nom des sections analytiques importées';

    public function handle(): int
    {
        $saisie = trim((string) $this->argument('entreprise'));
        $entreprises = self::chercher($saisie);

        if ($entreprises->count() !== 1) {
            if ($entreprises->isEmpty()) {
                // Le nom affiché peut différer de celui en base (espaces, casse),
                // et la base du dev n'est pas celle de la production : on montre
                // ce qui y ressemble plutôt que de laisser chercher à l'aveugle.
                $this->error("Aucune entreprise ne correspond à « {$saisie} » dans la base de " . config('app.url') . '.');
                $mot = strtok($saisie, ' ') ?: $saisie;
                $proches = Company::withoutGlobalScopes()->withTrashed()
                    ->where(fn ($q) => $q->where('company_name', 'like', '%' . $mot . '%')->orWhere('company_code', 'like', '%' . $mot . '%'))
                    ->limit(20)->get();
                $this->line($proches->isEmpty() ? "Aucune entreprise ne contient « {$mot} »." : 'Entreprises proches :');
            } else {
                $this->error("Plusieurs entreprises correspondent à « {$saisie} » : relancez avec l'identifiant.");
                $proches = $entreprises;
            }
            $proches->each(fn ($c) => $this->line(sprintf('  %-6s %-14s %s%s', $c->id, $c->company_code, $c->company_name, $c->trashed() ? '  (supprimée)' : '')));

            return self::FAILURE;
        }

        $entreprise = $entreprises->first();
        $type = (string) $this->option('type');
        $appliquer = (bool) $this->option('appliquer');

        $sections = SectionAnalytique::withoutGlobalScopes()->with('axe')
            ->where('company_id', $entreprise->id)
            ->where('libelle', 'like', $type . '%')
            ->orderBy('axe_id')->orderBy('code')
            ->get();

        $lignes = [];
        foreach ($sections as $section) {
            $nouveau = self::nomCorrige((string) $section->libelle, (string) $section->abrege, $type);
            if ($nouveau !== null) {
                $lignes[] = [$section, $nouveau];
            }
        }

        $this->info("{$entreprise->company_name} (#{$entreprise->id}) : " . count($lignes) . ' section(s) à corriger.');
        $this->table(['Plan', 'N°', 'Abrégé', 'Nom actuel', 'Nom corrigé'], array_map(fn ($l) => [
            $l[0]->axe?->code, $l[0]->code, $l[0]->abrege, $l[0]->libelle, $l[1],
        ], $lignes));

        if (!$appliquer) {
            $this->warn('Simulation : rien n\'est modifié. Relancez avec --appliquer pour corriger.');

            return self::SUCCESS;
        }

        foreach ($lignes as [$section, $nouveau]) {
            $section->forceFill(['libelle' => $nouveau])->save();
        }
        $this->info(count($lignes) . ' section(s) corrigée(s).');

        return self::SUCCESS;
    }

    /** Par identifiant, code (« NEY-DRABVT ») ou nom, sans tenir compte des espaces ni de la casse. */
    private static function chercher(string $saisie)
    {
        $base = Company::withoutGlobalScopes();
        if (ctype_digit($saisie)) {
            return (clone $base)->whereKey((int) $saisie)->get();
        }

        $parCode = (clone $base)->where('company_code', $saisie)->get();
        if ($parCode->isNotEmpty()) {
            return $parCode;
        }

        $compact = mb_strtolower(preg_replace('/\s+/u', '', $saisie));

        return (clone $base)->get(['id', 'company_name', 'company_code'])
            ->filter(fn ($c) => str_contains(mb_strtolower(preg_replace('/\s+/u', '', (string) $c->company_name)), $compact))
            ->values()
            ->pipe(fn ($trouvees) => Company::withoutGlobalScopes()->whereKey($trouvees->pluck('id'))->get());
    }

    /** Le nom sans le type, ou null s'il n'y a rien à corriger. */
    public static function nomCorrige(string $libelle, string $abrege, string $type = 'AD'): ?string
    {
        if ($type === '' || !str_starts_with($libelle, $type)) {
            return null;
        }
        $reste = trim(mb_substr($libelle, mb_strlen($type)));
        $abrege = trim($abrege);
        if ($reste === '' || $abrege === '') {
            return null;
        }

        // L'abrégé fait 17 caractères au plus : « Pompiste et autre » pour
        // l'intitulé « Pompiste et autres ».
        $a = mb_strtolower($abrege);
        $r = mb_strtolower($reste);

        return (str_starts_with($r, $a) || str_starts_with($a, $r)) ? $reste : null;
    }
}
