<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bilan d'ouverture reconstruit à partir des écritures d'à-nouveaux de
 * l'exercice, quand l'exercice précédent n'existe pas dans l'application :
 * il tient lieu de colonne N-1 du bilan et de trésorerie d'ouverture du TFT.
 * Une ligne par entreprise et par exercice.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('liasse_ouvertures')) {
            return;
        }
        Schema::create('liasse_ouvertures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('exercice_id')->constrained('exercices_comptables')->cascadeOnDelete();
            $table->longText('balance');                       // JSON : numero => [numero, intitule, debit, credit, solde]
            $table->decimal('total_debit', 20, 2)->default(0);
            $table->decimal('total_credit', 20, 2)->default(0);
            $table->unsignedInteger('nb_ecritures')->default(0);
            $table->unsignedInteger('nb_comptes')->default(0);
            $table->decimal('tresorerie', 20, 2)->default(0);  // BT − DT du bilan d'ouverture (ZA du TFT)
            $table->decimal('total_bilan', 20, 2)->default(0); // BZ du bilan d'ouverture
            $table->string('journaux')->nullable();            // codes des journaux d'à-nouveaux lus
            $table->string('empreinte', 64)->nullable();       // empreinte des à-nouveaux lus (détecte une modification ultérieure)
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'exercice_id'], 'liasse_ouvertures_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liasse_ouvertures');
    }
};
