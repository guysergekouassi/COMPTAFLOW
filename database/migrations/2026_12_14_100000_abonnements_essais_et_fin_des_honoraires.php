<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. Fin des tables de l'ancienne page « Honoraires & abonnements » :
 *    `service_honoraires`, `catalog_prices`, `app_subscriptions`. Elles ne
 *    nourrissaient que cette page (et un repli du tableau de bord), jamais la
 *    page publique ; les autres applications de la suite n'y figuraient que
 *    comme fausses offres. Les abonnements COMPTAFLOW et ses prix ont été
 *    repris par la migration 2026_12_13_100000.
 *
 * 2. Essais : `abonnements.essai` vaut
 *    - « indetermine » : essai gratuit à durée indéterminée (comptes
 *      existants, jamais bloqués tant qu'on ne les bascule pas) ;
 *    - « 7_jours » : essai gratuit de l'inscription publique, bloqué à la fin.
 *
 * 3. Tous les cabinets et entreprises indépendantes sans abonnement passent
 *    en essai gratuit à durée indéterminée.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('service_honoraires');
        Schema::dropIfExists('catalog_prices');
        Schema::dropIfExists('app_subscriptions');

        if (!Schema::hasTable('abonnements')) {
            return;
        }

        if (!Schema::hasColumn('abonnements', 'essai')) {
            Schema::table('abonnements', function (Blueprint $table) {
                $table->string('essai', 20)->nullable()->after('periodicite');
            });
        }

        $maintenant = now();
        $aujourdhui = $maintenant->toDateString();

        $cabinetsAbonnes = DB::table('abonnements')->where('titulaire_type', 'cabinet')->pluck('cabinet_id')->all();
        foreach (DB::table('cabinets')->whereNotIn('id', $cabinetsAbonnes ?: [0])->pluck('id') as $id) {
            DB::table('abonnements')->insert($this->essai('cabinet', $id, null, $aujourdhui, $maintenant));
        }

        $entreprisesAbonnees = DB::table('abonnements')->where('titulaire_type', 'entreprise')->pluck('company_id')->all();
        $independantes = DB::table('companies')->whereNull('cabinet_id')->whereNull('deleted_at')
            ->whereNotIn('id', $entreprisesAbonnees ?: [0])->pluck('id');
        foreach ($independantes as $id) {
            DB::table('abonnements')->insert($this->essai('entreprise', null, $id, $aujourdhui, $maintenant));
        }
    }

    private function essai(string $type, ?int $cabinetId, ?int $companyId, string $aujourdhui, $maintenant): array
    {
        return [
            'titulaire_type' => $type, 'cabinet_id' => $cabinetId, 'company_id' => $companyId,
            'offre_id' => null, 'periodicite' => 'mensuel', 'essai' => 'indetermine',
            'prix_mensuel' => 0, 'date_debut' => $aujourdhui, 'date_echeance' => null,
            'statut' => 'actif', 'bloque_manuellement' => false,
            'notes' => 'Compte existant : essai gratuit à durée indéterminée.',
            'created_at' => $maintenant, 'updated_at' => $maintenant,
        ];
    }

    public function down(): void
    {
        if (Schema::hasTable('abonnements') && Schema::hasColumn('abonnements', 'essai')) {
            DB::table('abonnements')->where('essai', 'indetermine')->whereNotExists(function ($q) {
                $q->select(DB::raw(1))->from('abonnement_periodes')->whereColumn('abonnement_periodes.abonnement_id', 'abonnements.id');
            })->delete();
            Schema::table('abonnements', function (Blueprint $table) {
                $table->dropColumn('essai');
            });
        }
        // Les tables d'honoraires ne sont pas recréées : leur code n'existe plus.
    }
};
