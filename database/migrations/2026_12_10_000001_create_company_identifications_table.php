<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identification fiscale de l'entreprise (une ligne par entreprise) : les
 * renseignements DGI qui n'ont pas de colonne sur `companies` (sigle, NTD,
 * code activité, dirigeants, domiciliations bancaires…). Partagée par la
 * liasse fiscale et les paramètres de l'entreprise : saisie une seule fois.
 *
 * Tant que cette migration n'a pas tourné, la liasse lit seulement les
 * colonnes de `companies`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_identifications')) {
            return;
        }
        Schema::create('company_identifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->unique();
            $table->longText('donnees')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_identifications');
    }
};
