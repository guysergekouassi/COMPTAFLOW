<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table des jetons « Mot de passe oublié » (broker de mots de passe Laravel).
 * Créée seulement si elle manque : une base qui l'a déjà n'est pas touchée.
 * La colonne s'appelle « email » (convention du broker) ; elle reçoit
 * l'adresse `email_adresse` du compte. Le jeton y est stocké haché.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('password_reset_tokens')) {
            return;
        }
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        // Volontairement vide : la table peut préexister à cette migration.
    }
};
