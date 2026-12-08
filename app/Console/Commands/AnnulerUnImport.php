<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\ImportStaging;
use App\Services\Import\AnnulationImport;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Retire les écritures créées par un ou plusieurs imports validés, et leurs
 * ventilations. Même opération que Gouvernance › Annulation d'imports ;
 * voir App\Services\Import\AnnulationImport. Rien n'est écrit sans --appliquer.
 */
class AnnulerUnImport extends Command
{
    protected $signature = 'imports:annuler
                            {imports?* : N° des imports (visible dans l\'adresse : /admin/import/staging/1076) ; plusieurs s\'ils ont été validés en même temps}
                            {--entreprise= : Sans n° d\'import, liste les imports validés de cette entreprise (identifiant ou code)}
                            {--appliquer : Retire les écritures (sans cette option, simple simulation)}';

    protected $description = 'Retire les écritures créées par des imports validés, en laissant intactes celles qui existaient avant';

    public function handle(): int
    {
        $numeros = array_map('intval', (array) $this->argument('imports'));
        if (!$numeros) {
            return $this->lister();
        }

        $imports = ImportStaging::whereIn('id', $numeros)->orderBy('id')->get();
        $manquants = array_diff($numeros, $imports->pluck('id')->all());
        if ($manquants) {
            $this->error('Import n° ' . implode(', ', $manquants) . ' introuvable.');

            return self::FAILURE;
        }

        $apercu = AnnulationImport::apercu($imports);
        $entreprise = Company::withoutGlobalScopes()->withTrashed()->find($imports->first()->company_id);

        $this->info(sprintf('Import n° %s — %s (#%d)', implode(', ', $apercu['imports']), $entreprise?->company_name ?? '?', $imports->first()->company_id));
        $this->table(['', 'Valeur'], [
            ['Validé le', $imports->map(fn ($i) => Carbon::parse($i->updated_at)->format('d/m/Y H:i:s'))->implode(', ')],
            ['Fichier', $imports->pluck('file_name')->implode(', ')],
            ['Écritures déclarées par l\'import', $apercu['annonce']],
            ['Écritures retrouvées', $apercu['trouvees']],
            ['Ventilations analytiques liées', $apercu['ventilations']],
        ]);
        $this->table(['Journal', 'Écritures', 'Débit', 'Crédit'], array_map(fn ($j) => [
            $j['journal'], $j['ecritures'], number_format($j['debit'], 0, ',', ' '), number_format($j['credit'], 0, ',', ' '),
        ], $apercu['journaux']));

        if (!$apercu['possible']) {
            $this->error($apercu['motif']);

            return self::FAILURE;
        }

        if (!$this->option('appliquer')) {
            $this->warn('Simulation : rien n\'est retiré. Relancez avec --appliquer.');

            return self::SUCCESS;
        }

        $fait = AnnulationImport::annuler($imports);
        $this->info("{$fait['retirees']} écritures et {$fait['ventilations']} ventilations retirées. Import n° " . implode(', ', $fait['imports']) . ' marqué(s) « annule ».');

        return self::SUCCESS;
    }

    private function lister(): int
    {
        $saisie = (string) $this->option('entreprise');
        if ($saisie === '') {
            $this->error('Donnez un n° d\'import, ou --entreprise= pour lister ses imports validés.');

            return self::FAILURE;
        }
        $entreprise = Company::withoutGlobalScopes()->where(ctype_digit($saisie) ? 'id' : 'company_code', $saisie)->first();
        if (!$entreprise) {
            $this->error("Entreprise « {$saisie} » introuvable (identifiant ou code).");

            return self::FAILURE;
        }

        $this->info("Imports validés de {$entreprise->company_name} (#{$entreprise->id}) :");
        $this->table(['N°', 'Validé le', 'Type', 'Fichier', 'Écritures'], ImportStaging::where('company_id', $entreprise->id)
            ->where('status', 'committed')->orderByDesc('updated_at')->limit(30)->get()
            ->map(fn ($i) => [$i->id, Carbon::parse($i->updated_at)->format('d/m/Y H:i'), $i->type, $i->file_name, AnnulationImport::annonce($i)])
            ->all());

        return self::SUCCESS;
    }
}
