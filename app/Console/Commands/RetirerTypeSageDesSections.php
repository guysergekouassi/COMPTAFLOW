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
                            {entreprise : Identifiant ou nom de l\'entreprise}
                            {--type=AD : Le type collé au début du nom}
                            {--appliquer : Enregistre la correction (sans cette option, simple simulation)}';

    protected $description = 'Retire le type Sage (« AD ») collé au nom des sections analytiques importées';

    public function handle(): int
    {
        $saisie = (string) $this->argument('entreprise');
        $entreprises = ctype_digit($saisie)
            ? Company::whereKey((int) $saisie)->get()
            : Company::where('company_name', 'like', '%' . $saisie . '%')->get();

        if ($entreprises->count() !== 1) {
            $this->error($entreprises->isEmpty()
                ? "Aucune entreprise ne correspond à « {$saisie} »."
                : "Plusieurs entreprises correspondent à « {$saisie} » : précisez l'identifiant.");
            $entreprises->each(fn ($c) => $this->line("  {$c->id}  {$c->company_name}"));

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
