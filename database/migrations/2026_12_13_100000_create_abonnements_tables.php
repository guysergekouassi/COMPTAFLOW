<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Abonnements ComptaFlow : offres, abonnements et périodes réglées.
 *
 * Deux sortes de titulaires, jamais confondues :
 *  - le CABINET souscrit une offre cabinet ; les dossiers créés dans le
 *    cabinet ne souscrivent rien, l'échéance du cabinet les couvre tous ;
 *  - l'ENTREPRISE INDÉPENDANTE (sans cabinet) souscrit sa propre offre.
 *
 * L'échéance passée, le titulaire est bloqué (le cabinet et tous ses
 * dossiers), jusqu'au réabonnement ou à la réactivation par DC-KNOWING.
 *
 * Les abonnements COMPTAFLOW de l'ancienne page « Honoraires » sont repris.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('offres_abonnement')) {
            Schema::create('offres_abonnement', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('nom', 120);
                $table->string('cible', 20)->index();          // cabinet | entreprise
                $table->unsignedSmallInteger('niveau')->default(1);
                $table->decimal('prix_mensuel', 15, 2)->default(0);
                $table->unsignedSmallInteger('duree_mois')->default(1); // durée d'une période mensuelle
                $table->unsignedInteger('max_dossiers')->nullable();     // cabinet : vide = illimité
                $table->unsignedInteger('max_utilisateurs')->nullable(); // vide = illimité
                $table->text('description')->nullable();
                $table->boolean('actif')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('abonnements')) {
            Schema::create('abonnements', function (Blueprint $table) {
                $table->id();
                $table->string('titulaire_type', 20);              // cabinet | entreprise
                $table->unsignedBigInteger('cabinet_id')->nullable()->index();
                $table->unsignedBigInteger('company_id')->nullable()->index();
                $table->unsignedBigInteger('offre_id')->nullable()->index();
                $table->string('periodicite', 10)->default('mensuel'); // mensuel | annuel
                $table->decimal('prix_mensuel', 15, 2)->default(0);    // tarif appliqué
                $table->date('date_debut');
                $table->date('date_echeance')->nullable();             // vide : sans échéance
                $table->string('statut', 20)->default('actif');         // actif | echu
                $table->boolean('bloque_manuellement')->default(false);
                $table->string('motif_blocage')->nullable();
                $table->timestamp('bloque_le')->nullable();
                $table->unsignedBigInteger('bloque_par')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('abonnement_periodes')) {
            Schema::create('abonnement_periodes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('abonnement_id')->index();
                $table->unsignedBigInteger('offre_id')->nullable();
                $table->string('nature', 20);                 // abonnement | reabonnement | reactivation
                $table->string('periodicite', 10)->default('mensuel');
                $table->unsignedSmallInteger('mois')->default(1);
                $table->decimal('montant', 15, 2)->default(0);
                $table->date('du');
                $table->date('au');
                $table->unsignedBigInteger('enregistre_par')->nullable();
                $table->string('reference')->nullable();
                $table->timestamps();
            });
        }

        $this->semerLesOffres();
        $this->reprendreLesAnciensAbonnements();
    }

    /** Les offres de départ : les niveaux du catalogue ComptaFlow existant. */
    private function semerLesOffres(): void
    {
        if (DB::table('offres_abonnement')->exists()) {
            return;
        }

        // Prix déjà paramétrés dans l'ancien catalogue (Honoraires) : ils priment.
        $prixCatalogue = [];
        if (Schema::hasTable('catalog_prices')) {
            $prixCatalogue = DB::table('catalog_prices')
                ->where('type', 'app')->where('app_name', 'COMPTAFLOW')
                ->whereNotNull('prix_mensuel')
                ->pluck('prix_mensuel', 'pack_name')->all();
        }

        $offres = [
            ['ENT_STARTER', 'Starter', 'entreprise', 1, 15000, null, 2, 'Une comptabilité, l\'essentiel de la tenue SYSCOHADA.'],
            ['ENT_PRO', 'Pro', 'entreprise', 2, 30000, null, 5, 'Une comptabilité, équipe comptable et états financiers complets.'],
            ['ENT_ENTERPRISE', 'Enterprise', 'entreprise', 3, 60000, null, null, 'Une comptabilité, utilisateurs illimités, toutes les fonctions.'],
            ['CAB_CABINET', 'Pack Cabinet', 'cabinet', 1, 60000, null, null, 'Dossiers illimités : le cabinet renouvelle pour tous ses dossiers.'],
        ];

        foreach ($offres as [$code, $nom, $cible, $niveau, $prix, $maxDossiers, $maxUtilisateurs, $description]) {
            if ($cible === 'entreprise' && isset($prixCatalogue[$nom])) {
                $prix = (float) $prixCatalogue[$nom];
            }
            DB::table('offres_abonnement')->insert([
                'code' => $code, 'nom' => $nom, 'cible' => $cible, 'niveau' => $niveau,
                'prix_mensuel' => $prix, 'duree_mois' => 1, 'max_dossiers' => $maxDossiers,
                'max_utilisateurs' => $maxUtilisateurs, 'description' => $description,
                'actif' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /**
     * Les abonnements COMPTAFLOW saisis sur l'ancienne page « Honoraires »
     * deviennent des abonnements du nouveau système (entreprises sans cabinet).
     */
    private function reprendreLesAnciensAbonnements(): void
    {
        if (!Schema::hasTable('app_subscriptions') || DB::table('abonnements')->exists()) {
            return;
        }

        $offres = DB::table('offres_abonnement')->where('cible', 'entreprise')->pluck('id', 'nom');

        $anciens = DB::table('app_subscriptions')->where('app_name', 'COMPTAFLOW')->orderBy('id')->get();
        foreach ($anciens as $ancien) {
            $company = DB::table('companies')->where('id', $ancien->company_id)->first();
            if (!$company || $company->cabinet_id) {
                continue; // un dossier de cabinet ne souscrit pas lui-même
            }
            if (DB::table('abonnements')->where('company_id', $company->id)->exists()) {
                continue;
            }

            $id = DB::table('abonnements')->insertGetId([
                'titulaire_type' => 'entreprise',
                'company_id' => $company->id,
                'offre_id' => $offres[$ancien->pack_name] ?? null,
                'periodicite' => 'mensuel',
                'prix_mensuel' => (float) $ancien->prix_mensuel,
                'date_debut' => $ancien->date_debut,
                'date_echeance' => $ancien->date_fin,
                'statut' => 'actif',
                'notes' => trim('Repris de l\'ancienne page Honoraires. ' . ($ancien->notes ?? '')),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            DB::table('abonnement_periodes')->insert([
                'abonnement_id' => $id,
                'offre_id' => $offres[$ancien->pack_name] ?? null,
                'nature' => 'abonnement',
                'periodicite' => 'mensuel',
                'mois' => 1,
                'montant' => (float) $ancien->prix_mensuel,
                'du' => $ancien->date_debut,
                'au' => $ancien->date_fin ?? $ancien->date_debut,
                'reference' => 'REPRISE-HONORAIRES-' . $ancien->id,
                'created_at' => $ancien->created_at ?? now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('abonnement_periodes');
        Schema::dropIfExists('abonnements');
        Schema::dropIfExists('offres_abonnement');
    }
};
