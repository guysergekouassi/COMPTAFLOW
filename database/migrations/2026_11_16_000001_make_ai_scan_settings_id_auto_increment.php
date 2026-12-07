<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // MODIFY ... AUTO_INCREMENT est propre à MySQL/MariaDB : ailleurs (SQLite
        // des tests), la colonne id est déjà auto-incrémentée.
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        if (!Schema::hasTable('ai_scan_settings') || !Schema::hasColumn('ai_scan_settings', 'id')) {
            return;
        }

        // Corrige les bases où l'ancienne migration a déjà été exécutée.
        DB::statement('ALTER TABLE ai_scan_settings MODIFY id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
    }

    public function down(): void
    {
        // AUTO_INCREMENT est conservé volontairement pour éviter de bloquer les insertions.
    }
};
