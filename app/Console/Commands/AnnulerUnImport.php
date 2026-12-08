<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ImportStaging;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Retire les écritures créées par un import validé, et leurs ventilations.
 *
 * Les écritures ne gardent pas le numéro de l'import qui les a créées. On les
 * retrouve par ce que l'import fixe : l'entreprise, l'exercice, la personne
 * qui l'a lancé, et l'heure d'enregistrement, comprise entre la création de
 * l'import et sa validation. Les écritures déjà là avant — les reports à
 * nouveau notamment — sont enregistrées plus tôt et ne sont jamais touchées.
 *
 * Garde-fou : le nombre trouvé doit être exactement celui que l'import a
 * déclaré avoir créé. Sinon rien n'est retiré. Rien n'est écrit sans --appliquer.
 */
class AnnulerUnImport extends Command
{
    protected $signature = 'imports:annuler
                            {import? : N° de l\'import (visible dans l\'adresse : /admin/import/staging/1076)}
                            {--entreprise= : Sans n° d\'import, liste les imports validés de cette entreprise (identifiant ou code)}
                            {--appliquer : Retire les écritures (sans cette option, simple simulation)}';

    protected $description = 'Retire les écritures créées par un import validé, en laissant intactes celles qui existaient avant';

    public function handle(): int
    {
        if (!$this->argument('import')) {
            return $this->lister();
        }

        $import = ImportStaging::find($this->argument('import'));
        if (!$import) {
            $this->error("Import n° {$this->argument('import')} introuvable.");

            return self::FAILURE;
        }
        if ($import->status !== 'committed') {
            $this->error("L'import n° {$import->id} n'est pas validé (statut : {$import->status}) : il n'a créé aucune écriture.");

            return self::FAILURE;
        }

        $annonce = (int) data_get($import->metadata, 'commit_report.processed_g', 0);
        $entreprise = Company::withoutGlobalScopes()->withTrashed()->find($import->company_id);

        // L'import écrit ses écritures pendant sa validation, après sa création.
        $debut = Carbon::parse($import->created_at)->subMinute();
        $fin = Carbon::parse($import->updated_at)->addMinutes(2);

        $requete = EcritureComptable::withoutGlobalScopes()
            ->where('ecriture_comptables.company_id', $import->company_id)
            ->where('ecriture_comptables.user_id', $import->user_id)
            ->whereBetween('ecriture_comptables.created_at', [$debut, $fin]);
        if ($import->exercice_id) {
            $requete->where('ecriture_comptables.exercices_comptables_id', $import->exercice_id);
        }

        $ids = (clone $requete)->pluck('ecriture_comptables.id');
        $ventilations = DB::table('ventilations_analytiques')->whereIn('ecriture_id', $ids)->count();
        $plusAnciennes = EcritureComptable::withoutGlobalScopes()
            ->where('company_id', $import->company_id)
            ->where('created_at', '<', $debut)->count();

        $this->info(sprintf('Import n° %d — %s (#%d), fichier %s', $import->id, $entreprise?->company_name ?? '?', $import->company_id, $import->file_name));
        $this->table(['', 'Valeur'], [
            ['Validé le', Carbon::parse($import->updated_at)->format('d/m/Y H:i:s')],
            ['Écritures déclarées par l\'import', $annonce],
            ['Écritures retrouvées', $ids->count()],
            ['Ventilations analytiques liées', $ventilations],
            ['Écritures antérieures de l\'entreprise (non touchées)', $plusAnciennes],
        ]);
        $this->table(['Journal', 'Écritures', 'Débit', 'Crédit'], (clone $requete)
            ->join('code_journals', 'code_journals.id', '=', 'ecriture_comptables.code_journal_id')
            ->groupBy('code_journals.code_journal')
            ->selectRaw('code_journals.code_journal as j, count(*) as n, sum(ecriture_comptables.debit) as d, sum(ecriture_comptables.credit) as c')
            ->orderBy('j')->get()
            ->map(fn ($l) => [$l->j, $l->n, number_format((float) $l->d, 0, ',', ' '), number_format((float) $l->c, 0, ',', ' ')])
            ->all());

        if ($ids->count() !== $annonce) {
            $this->error("Le nombre retrouvé ({$ids->count()}) n'est pas celui que l'import a créé ({$annonce}) : rien n'est retiré, par prudence.");

            return self::FAILURE;
        }

        if (!$this->option('appliquer')) {
            $this->warn('Simulation : rien n\'est retiré. Relancez avec --appliquer.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($ids, $import) {
            foreach ($ids->chunk(1000) as $lot) {
                DB::table('ventilations_analytiques')->whereIn('ecriture_id', $lot)->delete();
                EcritureComptable::withoutGlobalScopes()->whereIn('id', $lot)->delete();
            }
            $import->update([
                'status' => 'annule',
                'error_log' => trim(($import->error_log ?? '') . "\nAnnulé le " . now()->format('d/m/Y H:i') . ' : ' . $ids->count() . ' écritures retirées.'),
            ]);
        });

        $this->info($ids->count() . ' écritures et ' . $ventilations . ' ventilations retirées. L\'import n° ' . $import->id . ' est marqué « annule ».');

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
            ->map(fn ($i) => [$i->id, Carbon::parse($i->updated_at)->format('d/m/Y H:i'), $i->type, $i->file_name, data_get($i->metadata, 'commit_report.processed_g')])
            ->all());

        return self::SUCCESS;
    }
}
