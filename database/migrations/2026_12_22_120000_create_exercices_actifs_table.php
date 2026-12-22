<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'exercice activé par chaque personne dans chaque entreprise : basculer sur
 * une année l'active, et ce choix se retrouve à la connexion suivante sans
 * déplacer les collègues. Aucune donnée existante n'est modifiée.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('exercices_actifs')) {
            return;
        }

        Schema::create('exercices_actifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('exercice_id')->constrained('exercices_comptables')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'company_id'], 'exercices_actifs_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exercices_actifs');
    }
};
