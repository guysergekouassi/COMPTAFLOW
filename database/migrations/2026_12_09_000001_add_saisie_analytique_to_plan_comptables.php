<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * « Saisie analytique » sur le compte général, comme dans Sage : quand le
 * compte est choisi en saisie, la ventilation sur les sections est proposée
 * d'office. Les autres comptes restent ventilables à la demande.
 *
 * Tant que cette migration n'a pas tourné, l'application marche comme avant :
 * seuls les comptes qui ont une règle de ventilation sont alors proposés.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('plan_comptables', 'saisie_analytique')) {
            return;
        }
        Schema::table('plan_comptables', function (Blueprint $table) {
            $table->boolean('saisie_analytique')->default(false);
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('plan_comptables', 'saisie_analytique')) {
            return;
        }
        Schema::table('plan_comptables', function (Blueprint $table) {
            $table->dropColumn('saisie_analytique');
        });
    }
};
