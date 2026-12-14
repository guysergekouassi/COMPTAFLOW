<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Liaison d'application à application, dans les deux sens.
 *
 * COMPTAFLOW génère le code que l'application cible colle chez elle
 * (`pairing_code_*`, déjà en place). L'application cible fournit à son tour
 * le code qui autorise COMPTAFLOW à l'appeler (lister ses dossiers) : il est
 * conservé chiffré, car COMPTAFLOW doit le présenter, et son empreinte sert à
 * le reconnaître sans le déchiffrer.
 */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('integration_applications')) {
            return;
        }

        foreach ([
            'partner_code_encrypted' => fn (Blueprint $t) => $t->text('partner_code_encrypted')->nullable(),
            'partner_code_hash' => fn (Blueprint $t) => $t->string('partner_code_hash', 64)->nullable(),
            'partner_code_received_at' => fn (Blueprint $t) => $t->timestamp('partner_code_received_at')->nullable(),
        ] as $column => $definition) {
            if (!Schema::hasColumn('integration_applications', $column)) {
                Schema::table('integration_applications', $definition);
            }
        }
    }

    public function down(): void
    {
        foreach (['partner_code_encrypted', 'partner_code_hash', 'partner_code_received_at'] as $column) {
            if (Schema::hasTable('integration_applications') && Schema::hasColumn('integration_applications', $column)) {
                Schema::table('integration_applications', fn (Blueprint $t) => $t->dropColumn($column));
            }
        }
    }
};
