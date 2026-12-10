<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuration de l'IA pilotée par le Super Admin :
 *  - les modèles/clés existants (ai_provider_credentials) reçoivent un libellé
 *    affiché, un nom de clé et des prix (FCFA par million de jetons) ; plusieurs
 *    clés peuvent désormais exister pour un même modèle ;
 *  - les consignes globales rejoignent le réglage IA existant (ai_scan_settings) ;
 *  - ia_entreprises lie chaque entreprise à un modèle, avec quota et consignes ;
 *  - ia_logs (journal existant des appels) mesure durée, coût et précision.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->dropUnique(['provider', 'model']);
        });
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->string('libelle', 160)->nullable()->after('model');
            $table->string('nom_cle', 120)->nullable()->after('libelle');
            $table->decimal('prix_entree', 14, 4)->default(0)->after('api_key');
            $table->decimal('prix_sortie', 14, 4)->default(0)->after('prix_entree');
            $table->index(['provider', 'model']);
        });

        Schema::table('ai_scan_settings', function (Blueprint $table) {
            $table->text('instructions_globales')->nullable()->after('limits');
        });

        Schema::create('ia_entreprises', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->boolean('actif')->default(false);
            $table->foreignId('ai_provider_credential_id')->nullable()->constrained('ai_provider_credentials')->nullOnDelete();
            // scans | tokens | montant ; null = pas de plafond
            $table->string('quota_type', 20)->nullable();
            $table->decimal('quota_mensuel', 16, 2)->nullable();
            $table->text('instructions')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('ia_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
        });
        Schema::table('ia_logs', function (Blueprint $table) {
            // chat | scan | scan_lot
            $table->string('usage', 20)->default('scan')->after('user_id');
            $table->unsignedBigInteger('ai_provider_credential_id')->nullable()->after('usage');
            $table->string('fournisseur', 120)->nullable()->after('ai_provider_credential_id');
            $table->string('modele', 160)->nullable()->after('fournisseur');
            $table->unsignedInteger('duree_ms')->nullable()->after('response_tokens');
            $table->decimal('cout', 14, 2)->default(0)->after('duree_ms');
            $table->unsignedInteger('lignes_proposees')->default(0)->after('cout');
            $table->unsignedInteger('lignes_corrigees')->nullable()->after('lignes_proposees');
            $table->index(['company_id', 'usage', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::table('ia_logs', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'usage', 'created_at']);
            $table->dropColumn(['usage', 'ai_provider_credential_id', 'fournisseur', 'modele', 'duree_ms', 'cout', 'lignes_proposees', 'lignes_corrigees']);
        });
        Schema::dropIfExists('ia_entreprises');
        Schema::table('ai_scan_settings', function (Blueprint $table) {
            $table->dropColumn('instructions_globales');
        });
        Schema::table('ai_provider_credentials', function (Blueprint $table) {
            $table->dropIndex(['provider', 'model']);
            $table->dropColumn(['libelle', 'nom_cle', 'prix_entree', 'prix_sortie']);
            $table->unique(['provider', 'model']);
        });
    }
};
