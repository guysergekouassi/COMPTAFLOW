<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Supprimer un utilisateur ne supprime plus ce qu'il a saisi.
 *
 * Les clés vers users qui supprimaient en cascade des données métier
 * (écritures, exercices, journaux, plans, tiers, états, lettrages…) passent en
 * « mise à nul » : la saisie reste, elle n'est plus attribuée à personne et
 * s'affiche « Utilisateur supprimé ». Les colonnes deviennent nullable.
 *
 * Restent en cascade ce qui n'a pas de sens sans la personne : ses
 * rattachements (company_user), ses messages privés (chat_messages) et ses
 * conversations avec l'assistant (ia_conversations).
 *
 * MySQL : ALTER classiques. SQLite : Laravel reconstruit la table (copie des
 * lignes) ; la migration tourne hors transaction et contraintes coupées, sinon
 * le DROP TABLE de la reconstruction déclencherait les cascades des tables
 * filles.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    /** table => colonnes vers users à détacher. */
    private const DETACHER = [
        'ecriture_comptables' => ['user_id'],
        'exercices_comptables' => ['user_id'],
        'journaux_saisis' => ['user_id'],
        'code_journals' => ['user_id'],
        'plan_comptables' => ['user_id'],
        'plan_tiers' => ['user_id'],
        'tresorerie' => ['user_id'],
        'lettrages' => ['user_id'],
        'balances' => ['user_id'],
        'balances_tiers' => ['user_id'],
        'grand_livres' => ['user_id'],
        'grand_livres_tiers' => ['user_id'],
        'rapports_balance_analytiques' => ['user_id'],
        'rapports_grand_livre_analytiques' => ['user_id'],
        'excel_ia_projets' => ['user_id'],
        'excel_ia_analyses' => ['user_id'],
        'ia_propositions' => ['user_id'],
        'admin_tasks' => ['assigned_to'],
    ];

    public function up(): void
    {
        $this->appliquer('null');
    }

    public function down(): void
    {
        // Les colonnes restent nullable : des lignes détachées peuvent exister.
        $this->appliquer('cascade');
    }

    private function appliquer(string $regle): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach (self::DETACHER as $table => $colonnes) {
                if (!Schema::hasTable($table)) {
                    continue;
                }
                foreach ($colonnes as $colonne) {
                    if (!Schema::hasColumn($table, $colonne)) {
                        continue;
                    }
                    $this->changer($table, $colonne, $regle);
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    private function changer(string $table, string $colonne, string $regle): void
    {
        $cle = collect(Schema::getForeignKeys($table))->first(fn ($fk) => $fk['columns'] === [$colonne]
            && preg_replace('/^main\./', '', $fk['foreign_table']) === 'users');

        $definition = collect(Schema::getColumns($table))->firstWhere('name', $colonne);
        $type = strtolower((string) ($definition['type_name'] ?? 'bigint'));
        $nonSigne = str_contains(strtolower((string) ($definition['type'] ?? '')), 'unsigned')
            || Schema::getConnection()->getDriverName() === 'sqlite';

        Schema::table($table, function (Blueprint $t) use ($cle, $colonne, $type, $nonSigne) {
            if ($cle) {
                // MySQL a besoin du nom ; SQLite ne connaît que les colonnes.
                $cle['name'] && Schema::getConnection()->getDriverName() !== 'sqlite'
                    ? $t->dropForeign($cle['name'])
                    : $t->dropForeign([$colonne]);
            }

            $col = match (true) {
                $type === 'int' || $type === 'integer' => $t->integer($colonne, false, $nonSigne),
                default => $t->bigInteger($colonne, false, $nonSigne),
            };
            $col->nullable()->change();
        });

        // Lignes dont l'auteur n'existe plus (base importée contraintes
        // coupées) : détachées comme les autres. La clé est posée contraintes
        // coupées et ne les vérifierait pas : elles resteraient orphelines.
        DB::table($table)->whereNotNull($colonne)
            ->whereNotIn($colonne, DB::table('users')->select('id'))
            ->update([$colonne => null]);

        Schema::table($table, function (Blueprint $t) use ($colonne, $regle) {
            $etrangere = $t->foreign($colonne)->references('id')->on('users');
            $regle === 'null' ? $etrangere->nullOnDelete() : $etrangere->cascadeOnDelete();
        });
    }
};
