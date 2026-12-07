<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'abrégé d'une section : la deuxième des quatre colonnes du plan
 * analytique importé (N° plan analytique, abrégé, intitulé, N° de compte).
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('sections_analytiques', 'abrege')) {
            Schema::table('sections_analytiques', function (Blueprint $table) {
                $table->string('abrege', 50)->nullable()->after('code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sections_analytiques', 'abrege')) {
            Schema::table('sections_analytiques', function (Blueprint $table) {
                $table->dropColumn('abrege');
            });
        }
    }
};
