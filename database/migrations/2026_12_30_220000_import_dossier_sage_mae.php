<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Import direct d'un dossier Sage 100 (.mae), qu'on peut déposer de nouveau.
 *
 * - ecriture_comptables.cle_sage : l'exercice et le n° interne de l'écriture
 *   dans Sage. Unique par entreprise : la base elle-même refuse le doublon.
 * - ecriture_comptables.empreinte_sage : ce que l'écriture contenait dans Sage
 *   au dernier dépôt. Empreinte identique = rien n'a changé dans Sage, et ce
 *   qui a été complété dans ComptaFlow n'est pas touché.
 * - sage_correspondances : le compte, tiers, journal, axe ou section de
 *   ComptaFlow qui répond à un code Sage, même renuméroté.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('ecriture_comptables', 'cle_sage')) {
            Schema::table('ecriture_comptables', function (Blueprint $table) {
                $table->string('cle_sage', 48)->nullable();
                $table->string('empreinte_sage', 20)->nullable();
                $table->unique(['company_id', 'cle_sage'], 'ecr_cle_sage_unique');
            });
        }

        if (!Schema::hasTable('sage_correspondances')) {
            Schema::create('sage_correspondances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->string('nature', 10); // compte, tiers, journal, axe, section
                $code = $table->string('code', 40);
                if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                    // Sage distingue « CLE » et « CLÉ » : la base aussi.
                    $code->collation('utf8mb4_bin');
                }
                $table->unsignedBigInteger('cible_id');
                $table->string('empreinte', 20)->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'nature', 'code'], 'sage_corr_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sage_correspondances');
        if (Schema::hasColumn('ecriture_comptables', 'cle_sage')) {
            Schema::table('ecriture_comptables', function (Blueprint $table) {
                $table->dropUnique('ecr_cle_sage_unique');
            });
            Schema::table('ecriture_comptables', function (Blueprint $table) {
                $table->dropColumn(['cle_sage', 'empreinte_sage']);
            });
        }
    }
};
