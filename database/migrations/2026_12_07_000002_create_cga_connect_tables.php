<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CGA Connect : l'application CGA ouvre une session ComptaFlow pour un
 * utilisateur, sans mot de passe, par un lien signé de courte durée.
 *
 * cga_connexions : une seule ligne, la clé que CGA présente pour obtenir ces
 * liens (gardée hachée), et l'état de la liaison (active ou retirée).
 * cga_journal    : chaque lien demandé, chaque connexion, chaque refus.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cga_connexions')) {
            Schema::create('cga_connexions', function (Blueprint $table) {
                $table->id();
                $table->string('cle_hash', 64)->nullable();
                $table->string('cle_fin', 6)->nullable();
                $table->boolean('actif')->default(false);
                $table->timestamp('activee_le')->nullable();
                $table->timestamp('retiree_le')->nullable();
                $table->timestamp('derniere_utilisation')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cga_journal')) {
            Schema::create('cga_journal', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('evenement', 30);
                $table->string('detail')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cga_journal');
        Schema::dropIfExists('cga_connexions');
    }
};
