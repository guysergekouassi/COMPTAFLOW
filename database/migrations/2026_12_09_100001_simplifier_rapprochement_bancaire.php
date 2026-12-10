<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rapprochement bancaire simplifié :
 *  - la banque est un journal de trésorerie : le compte de trésorerie
 *    (table compte_tresoreries) devient facultatif ;
 *  - tolérance de date retenue pour le rapprochement automatique ;
 *  - mémorisation, par journal de banque, des colonnes du relevé.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('rapprochements_bancaires')) {
            Schema::table('rapprochements_bancaires', function (Blueprint $table) {
                $table->unsignedBigInteger('compte_tresorerie_id')->nullable()->change();
            });
            if (!Schema::hasColumn('rapprochements_bancaires', 'tolerance_jours')) {
                Schema::table('rapprochements_bancaires', function (Blueprint $table) {
                    $table->unsignedSmallInteger('tolerance_jours')->default(5);
                });
            }
        }

        if (!Schema::hasTable('rapprochement_mappings')) {
            Schema::create('rapprochement_mappings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->foreignId('code_journal_id')->constrained('code_journals')->onDelete('cascade');
                $table->text('mapping');
                $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
                $table->timestamps();
                $table->unique(['company_id', 'code_journal_id'], 'rappro_mapping_journal_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rapprochement_mappings');
        if (Schema::hasColumn('rapprochements_bancaires', 'tolerance_jours')) {
            Schema::table('rapprochements_bancaires', function (Blueprint $table) {
                $table->dropColumn('tolerance_jours');
            });
        }
    }
};
