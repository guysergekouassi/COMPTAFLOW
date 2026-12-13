<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conversations IA persistées (une par expert pour l'assistant), messages, et
 * propositions d'actions (écritures, suppressions) en attente de validation.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ia_conversations')) {
            Schema::create('ia_conversations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('espace', 30);          // excel_ia | assistant
                $table->string('agent', 40)->nullable(); // expert de l'assistant
                $table->string('titre')->nullable();
                $table->unsignedBigInteger('projet_id')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'user_id', 'espace', 'agent']);
            });
        }

        if (!Schema::hasTable('ia_messages')) {
            Schema::create('ia_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('conversation_id')->constrained('ia_conversations')->cascadeOnDelete();
                $table->string('role', 20); // user | assistant | erreur
                $table->longText('contenu')->nullable();
                $table->json('donnees')->nullable(); // pièces jointes, propositions, outils utilisés
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ia_propositions')) {
            Schema::create('ia_propositions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('conversation_id')->nullable();
                $table->unsignedBigInteger('exercice_id')->nullable();
                $table->string('usage', 20)->default('chat');
                $table->string('type', 20); // ecriture | modification | suppression
                $table->string('statut', 20)->default('proposee'); // proposee | validee | rejetee
                $table->json('donnees');
                $table->json('resultat')->nullable();
                $table->unsignedInteger('lignes_proposees')->default(0);
                $table->unsignedInteger('lignes_corrigees')->nullable();
                $table->unsignedBigInteger('ia_log_id')->nullable();
                $table->timestamp('traitee_le')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'statut']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ia_propositions');
        Schema::dropIfExists('ia_messages');
        Schema::dropIfExists('ia_conversations');
    }
};
