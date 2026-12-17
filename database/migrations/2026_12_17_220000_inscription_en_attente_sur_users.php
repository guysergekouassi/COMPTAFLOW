<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inscription par Google en attente de validation par le super administrateur.
 *
 * Tant que la colonne est renseignée, le compte reste inactif ; le super
 * administrateur l'active depuis « Contrôle d'accès », ce qui ouvre l'essai
 * gratuit et envoie le courriel « accès ouvert ».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'inscription_en_attente_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('inscription_en_attente_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'inscription_en_attente_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('inscription_en_attente_at');
            });
        }
    }
};
