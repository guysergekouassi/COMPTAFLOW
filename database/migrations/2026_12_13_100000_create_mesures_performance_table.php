<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mesure de la vitesse d'exécution, agrégée par jour.
 *
 * Une ligne par (jour, route, type, entreprise, utilisateur) : le nombre de
 * requêtes, le temps cumulé et le pire temps, plus un histogramme en cinq
 * tranches qui permet d'estimer le 95e centile sans garder chaque requête.
 * La table reste donc petite (purgée au-delà de 90 jours), contrairement à un
 * journal ligne à ligne.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mesures_performance')) {
            return;
        }

        Schema::create('mesures_performance', function (Blueprint $table) {
            $table->id();
            $table->date('jour');
            $table->string('route', 190);
            $table->string('type', 10)->default('page'); // page | action
            $table->unsignedBigInteger('company_id')->default(0); // 0 : hors entreprise
            $table->unsignedBigInteger('user_id')->default(0);
            $table->unsignedInteger('nb')->default(0);
            $table->unsignedBigInteger('total_ms')->default(0);
            $table->unsignedInteger('max_ms')->default(0);
            // Histogramme : ≤ 100 ms, ≤ 300 ms, ≤ 1 s, ≤ 3 s, au-delà.
            $table->unsignedInteger('t100')->default(0);
            $table->unsignedInteger('t300')->default(0);
            $table->unsignedInteger('t1000')->default(0);
            $table->unsignedInteger('t3000')->default(0);
            $table->unsignedInteger('tplus')->default(0);
            $table->unsignedInteger('erreurs')->default(0); // réponses 5xx
            $table->timestamp('updated_at')->nullable();

            $table->unique(['jour', 'route', 'type', 'company_id', 'user_id'], 'mesures_perf_unique');
            $table->index(['jour', 'company_id'], 'mesures_perf_jour_entreprise');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesures_performance');
    }
};
