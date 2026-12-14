<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fin de la page « Honoraires & abonnements ».
 *
 * Ses abonnements COMPTAFLOW sont repris par la migration précédente dans
 * `abonnements`, et les prix COMPTAFLOW de son catalogue dans
 * `offres_abonnement`. Le reste (honoraires de services, abonnements des
 * autres applications de la suite) n'était lu que par cette page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('service_honoraires');
        Schema::dropIfExists('catalog_prices');
        Schema::dropIfExists('app_subscriptions');
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_subscriptions')) {
            Schema::create('app_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->enum('app_name', ['RHFLOW', 'COMPTAFLOW', 'TASKFLOW', 'SELFLOW', 'LEGALFLOW']);
                $table->string('pack_name');
                $table->decimal('prix_mensuel', 15, 2)->default(0);
                $table->date('date_debut');
                $table->date('date_fin')->nullable();
                $table->enum('statut_paiement', ['paid', 'pending', 'overdue'])->default('pending');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('service_honoraires')) {
            Schema::create('service_honoraires', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->onDelete('cascade');
                $table->string('service_name');
                $table->text('description')->nullable();
                $table->decimal('prix_mensuel', 15, 2)->nullable();
                $table->json('declarations')->nullable();
                $table->date('date_debut');
                $table->date('date_fin')->nullable();
                $table->enum('statut_paiement', ['paid', 'pending', 'overdue'])->default('pending');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('catalog_prices')) {
            Schema::create('catalog_prices', function (Blueprint $table) {
                $table->id();
                $table->enum('type', ['app', 'service']);
                $table->string('app_name')->nullable();
                $table->string('pack_name');
                $table->decimal('prix_mensuel', 15, 2)->nullable();
                $table->boolean('sur_mesure')->default(false);
                $table->boolean('actif')->default(true);
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->unique(['type', 'app_name', 'pack_name']);
            });
        }
    }
};
