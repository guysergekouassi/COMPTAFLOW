<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des erreurs serveur (Super Admin › Pilotage › Erreurs & maintenance).
 *
 * Une ligne par défaut, reconnu à son empreinte (classe, fichier, ligne) :
 * chaque nouvelle occurrence l'incrémente. Une erreur marquée résolue se
 * rouvre si elle se reproduit. Le contexte (URL, méthode, utilisateur,
 * entreprise, adresse IP) est celui de la dernière occurrence.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('erreurs_serveur')) {
            return;
        }

        Schema::create('erreurs_serveur', function (Blueprint $table) {
            $table->id();
            $table->string('empreinte', 64)->unique();
            $table->string('reference', 32);
            $table->string('classe', 255);
            $table->text('message')->nullable();
            $table->string('fichier', 500)->nullable();
            $table->unsignedInteger('ligne')->default(0);
            $table->string('empreinte_fichier', 40)->nullable(); // sha1 du fichier fautif
            $table->text('url')->nullable();
            $table->string('methode', 10)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->json('contexte')->nullable();
            $table->mediumText('trace')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->timestamp('premiere_occurrence_le')->nullable();
            $table->timestamp('derniere_occurrence_le')->nullable()->index();
            $table->string('statut', 20)->default('a_traiter')->index(); // a_traiter | resolue
            $table->timestamp('resolue_le')->nullable();
            $table->string('resolue_par', 190)->nullable();
            $table->timestamp('derniere_alerte_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erreurs_serveur');
    }
};
