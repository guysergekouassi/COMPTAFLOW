<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'import qui a créé l'écriture. Il permet de retirer exactement les écritures
 * d'un import validé, même quand plusieurs imports ont été validés en même temps.
 *
 * Tant que cette migration n'a pas tourné, l'application marche comme avant :
 * l'import ne remplit la colonne que si elle existe, et l'annulation retrouve
 * alors les écritures par leur heure d'enregistrement.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('ecriture_comptables', 'import_staging_id')) {
            return;
        }
        Schema::table('ecriture_comptables', function (Blueprint $table) {
            $table->unsignedBigInteger('import_staging_id')->nullable()->index('ecr_import_staging_id');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('ecriture_comptables', 'import_staging_id')) {
            return;
        }
        Schema::table('ecriture_comptables', function (Blueprint $table) {
            $table->dropIndex('ecr_import_staging_id');
            $table->dropColumn('import_staging_id');
        });
    }
};
