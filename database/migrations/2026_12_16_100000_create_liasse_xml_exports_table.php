<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Historique des fichiers XML de télédéclaration (EDI e-impots) générés depuis
 * la liasse : une ligne par fichier, par entreprise et par exercice, avec
 * l'empreinte SHA-256 du fichier conservé.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('liasse_xml_exports')) {
            return;
        }
        Schema::create('liasse_xml_exports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('exercice_id')->constrained('exercices_comptables')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('regime', 3);                 // sn | smt
            $table->string('type_liasse', 3);            // balise <type> : NO | SMT
            $table->string('nom_fichier');
            $table->string('empreinte', 64);             // SHA-256 du fichier
            $table->unsignedInteger('taille')->default(0);
            $table->unsignedInteger('nb_champs')->default(0);
            $table->string('chemin')->nullable();        // fichier conservé sur le disque local
            $table->timestamps();

            $table->index(['company_id', 'exercice_id'], 'liasse_xml_exports_ent_ex');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liasse_xml_exports');
    }
};
