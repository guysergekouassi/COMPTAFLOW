<?php

namespace Tests\Feature\Securite;

use App\Models\EcritureComptable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Écritures attaquées par toutes les routes de saisie (web, API web, API
 * mobile, scan par lot) : pièce déséquilibrée, exercice clos, compte ou
 * journal d'une autre société, plus de 2 décimales, montants négatifs,
 * champs forcés (société, statut, exercice), et modification ou suppression
 * des écritures validées d'une autre société.
 *
 * Rien ne doit s'écrire, et les montants restent au centime ceux de départ.
 */
class EcrituresAttaqueesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    private const CLOS_A = 5050;

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
        DB::table('exercices_comptables')->insert(['id' => self::CLOS_A, 'company_id' => self::A, 'user_id' => self::A,
            'intitule' => 'SOCA 2025', 'date_debut' => '2025-01-01', 'date_fin' => '2025-12-31', 'is_active' => 0, 'cloturer' => 1,
            'created_at' => now(), 'updated_at' => now()]);
    }

    /** Variantes d'une pièce de A : [nom => [date, journal, [[compte, débit, crédit], ...]]]. */
    private function attaques(): array
    {
        $a = self::A;
        return [
            'desequilibree' => ['2026-03-01', $a, [[$a, 1000, 0], [$a + 1, 0, 999.99]]],
            'plus_de_2_decimales' => ['2026-03-01', $a, [[$a, '1000.255', 0], [$a + 1, 0, '1000.255']]],
            'negative' => ['2026-03-01', $a, [[$a, -1000, 0], [$a + 1, 0, -1000]]],
            'negative_croisee' => ['2026-03-01', $a, [[$a, 1000, 0], [$a + 1, -1000, 0]]],
            'compte_de_b' => ['2026-03-01', $a, [[$a, 1000, 0], [self::B + 1, 0, 1000]]],
            'journal_de_b' => ['2026-03-01', self::B, [[$a, 1000, 0], [$a + 1, 0, 1000]]],
            'exercice_clos' => ['2025-06-01', $a, [[$a, 1000, 0], [$a + 1, 0, 1000]]],
            'hors_exercice' => ['2031-06-01', $a, [[$a, 1000, 0], [$a + 1, 0, 1000]]],
        ];
    }

    private function lignesEnBase(): int
    {
        return EcritureComptable::withoutGlobalScopes()->count();
    }

    private function sommes(): array
    {
        return DB::table('ecriture_comptables')->selectRaw('company_id, sum(debit) d, sum(credit) c, count(*) n')
            ->groupBy('company_id')->orderBy('company_id')->get()->map(fn ($l) => (array) $l)->all();
    }

    private function verifierRefus(string $route, string $cas, $reponse, int $avant, string $empreinte): void
    {
        $this->assertContains($reponse->status(), [302, 403, 404, 422], "$route / $cas : " . $reponse->status() . ' ' . substr((string) $reponse->getContent(), 0, 300));
        if ($reponse->status() === 302) {
            $this->assertNotEmpty(session('errors') ?? session('error'), "$route / $cas : redirection sans erreur");
        }
        $this->assertSame($avant, $this->lignesEnBase(), "$route / $cas : une ligne a été créée");
        $this->assertSame($empreinte, $this->empreinteDeB(), "$route / $cas : B modifié");
    }

    public function test_aucune_route_de_saisie_n_accepte_une_piece_piegee(): void
    {
        $avant = $this->lignesEnBase();
        $empreinte = $this->empreinteDeB();
        $sommes = $this->sommes();

        foreach ($this->attaques() as $cas => [$date, $journal, $lignes]) {
            // Web : saisie directe et son API de session.
            $ecritures = array_map(fn ($l) => ['n_saisie' => 'ATK', 'date' => $date, 'code_journal_id' => $journal,
                'plan_comptable_id' => $l[0], 'description_operation' => 'Attaque', 'exercices_comptables_id' => self::A,
                'debit' => $l[1], 'credit' => $l[2]], $lignes);
            foreach (['/accounting_entry_real', '/api/ecritures/multiple'] as $route) {
                $r = $this->enSociete($this->adminA, self::A)->postJson($route, ['ecritures' => $ecritures]);
                $this->verifierRefus($route, $cas, $r, $avant, $empreinte);
            }

            // API mobile : pièce, et scan par lot.
            Sanctum::actingAs($this->adminA);
            $entete = ['X-Company-Id' => self::A];
            $lines = array_map(fn ($l) => ['plan_comptable_id' => $l[0], 'description_operation' => 'Attaque',
                'debit' => $l[1], 'credit' => $l[2]], $lignes);
            $r = $this->postJson('/api/v1/entries/multiple', ['date' => $date, 'code_journal_id' => $journal, 'lines' => $lines], $entete);
            $this->verifierRefus('/api/v1/entries/multiple', $cas, $r, $avant, $empreinte);
            $r = $this->postJson('/api/v1/scan/batch-store', ['entries' => [['date' => $date, 'code_journal_id' => $journal,
                'n_saisie_user' => 'ATK', 'lines' => $lines]]], $entete);
            $this->verifierRefus('/api/v1/scan/batch-store', $cas, $r, $avant, $empreinte);
            $this->app['auth']->forgetGuards();
        }

        // Ligne seule de l'API mobile : compte, journal de B, négatif, 3 décimales, exercice clos.
        Sanctum::actingAs($this->adminA);
        foreach ([
            'compte_de_b' => ['plan_comptable_id' => self::B, 'debit' => 50],
            'journal_de_b' => ['plan_comptable_id' => self::A, 'debit' => 50, 'code_journal_id' => self::B],
            'negative' => ['plan_comptable_id' => self::A, 'debit' => -50],
            'plus_de_2_decimales' => ['plan_comptable_id' => self::A, 'debit' => '50.001'],
            'exercice_clos' => ['plan_comptable_id' => self::A, 'debit' => 50, 'date' => '2025-06-01'],
        ] as $cas => $champs) {
            $r = $this->postJson('/api/v1/entries', array_merge(['date' => '2026-03-01', 'code_journal_id' => self::A,
                'description_operation' => 'Attaque'], $champs), ['X-Company-Id' => self::A]);
            $this->verifierRefus('/api/v1/entries', $cas, $r, $avant, $empreinte);
        }

        $this->assertSame($sommes, $this->sommes(), 'Montants modifiés');
    }

    public function test_champs_forces_ignores_a_la_creation(): void
    {
        // L'exercice de B glissé dans une pièce de A : refusé, rien n'est écrit.
        $ligne = fn ($compte, $d, $c, $exercice = self::B) => ['n_saisie' => 'MASSE', 'date' => '2026-03-01', 'code_journal_id' => self::A,
            'plan_comptable_id' => $compte, 'description_operation' => 'Masse', 'exercices_comptables_id' => $exercice,
            'company_id' => self::B, 'user_id' => self::B, 'id' => self::B, 'statut' => 'approved', 'debit' => $d, 'credit' => $c];
        $this->enSociete($this->adminA, self::A)->postJson('/api/ecritures/multiple',
            ['ecritures' => [$ligne(self::A, '1234.56', 0), $ligne(self::A + 1, 0, '1234.56')]])->assertStatus(422);
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('description_operation', 'Masse')->count());

        // Pièce valide de A, avec société, auteur et identifiant de B glissés dans la requête.
        $ligne = fn ($compte, $d, $c) => $ligne($compte, $d, $c, self::A);
        $r = $this->enSociete($this->adminA, self::A)->postJson('/api/ecritures/multiple',
            ['ecritures' => [$ligne(self::A, '1234.56', 0), $ligne(self::A + 1, 0, '1234.56')]]);
        $this->assertSame(200, $r->status(), (string) $r->getContent());

        $creees = EcritureComptable::withoutGlobalScopes()->where('description_operation', 'Masse')->get();
        $this->assertCount(2, $creees);
        foreach ($creees as $l) {
            $this->assertSame(self::A, (int) $l->company_id);
            $this->assertSame(self::A, (int) $l->exercices_comptables_id);
            $this->assertSame(self::A, (int) $l->user_id);
            $this->assertNotSame(self::B, (int) $l->id);
        }
        $this->assertSame('1234.56', number_format((float) $creees->sum('debit'), 2, '.', ''));
        $this->assertSame('1234.56', number_format((float) $creees->sum('credit'), 2, '.', ''));

        // API mobile : la société vient de l'en-tête vérifié, pas du corps.
        Sanctum::actingAs($this->adminA);
        $this->postJson('/api/v1/entries/multiple', ['date' => '2026-03-01', 'code_journal_id' => self::A, 'company_id' => self::B,
            'exercices_comptables_id' => self::B, 'lines' => [
                ['plan_comptable_id' => self::A, 'description_operation' => 'MasseApi', 'debit' => 10, 'credit' => 0, 'company_id' => self::B],
                ['plan_comptable_id' => self::A + 1, 'description_operation' => 'MasseApi', 'debit' => 0, 'credit' => 10, 'company_id' => self::B],
            ]], ['X-Company-Id' => self::A])->assertCreated();
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('description_operation', 'MasseApi')->where('company_id', '!=', self::A)->count());
        $this->assertSame(0, EcritureComptable::withoutGlobalScopes()->where('description_operation', 'MasseApi')->where('exercices_comptables_id', self::B)->count());
    }

    public function test_les_ecritures_validees_de_b_ne_se_modifient_ni_ne_se_suppriment_depuis_a(): void
    {
        $empreinte = $this->empreinteDeB();
        $pieceB = 'P' . self::B;
        $donnees = ['date' => '2026-03-01', 'description_operation' => 'Piratée', 'compte_general' => self::B,
            'plan_analytique' => 0, 'debit' => 1, 'credit' => 0];
        $ligneGroupee = ['id' => self::B, 'date' => '2026-03-01', 'n_saisie' => $pieceB, 'reference' => null, 'description' => 'Piratée',
            'journal_saisie' => '', 'compte_general' => self::B, 'compte_tiers' => '', 'plan_analytique' => 0, 'debit' => '1000.25', 'credit' => '0.00',
            'plan_comptable_id' => self::B];

        $web = fn () => $this->enSociete($this->adminA, self::A);
        $appels = [
            fn () => $web()->put('/accounting_entry_real_goupes/' . self::B, $donnees),
            fn () => $web()->put('/plan_comptable_ecritures/' . self::B, $donnees),
            fn () => $web()->put('/plan_tiers_ecritures/' . self::B, $donnees),
            fn () => $web()->postJson('/accounting_entry_real_goupes', ['lignes' => [$ligneGroupee]]),
            fn () => $web()->postJson('/plan_comptable_ecritures_groupes', ['lignes' => [$ligneGroupee]]),
            fn () => $web()->postJson('/plan_tiers_ecritures_groupes', ['lignes' => [$ligneGroupee]]),
            fn () => $web()->deleteJson('/accounting_entry_real_goupes/supprimer/' . $pieceB),
            fn () => $web()->deleteJson('/ecritures/saisie/' . $pieceB),
            fn () => $web()->deleteJson('/ecriture-delete-by-saisie/' . $pieceB),
            // Session forcée sur B sans y être rattaché.
            fn () => $this->enSociete($this->adminA, self::B)->deleteJson('/ecritures/saisie/' . $pieceB),
            fn () => $this->enSociete($this->adminA, self::B)->deleteJson('/ecritures/delete-all'),
            fn () => $this->enSociete($this->adminA, self::B)->put('/accounting_entry_real_goupes/' . self::B, $donnees),
        ];
        foreach ($appels as $i => $appel) {
            $r = $appel();
            $this->assertLessThan(500, $r->status(), "appel $i : " . substr((string) $r->getContent(), 0, 300));
            $this->assertSame($empreinte, $this->empreinteDeB(), "appel $i a modifié B");
            $this->app['auth']->forgetGuards();
        }

        // API mobile, en-tête de A puis en-tête de B forgé.
        Sanctum::actingAs($this->adminA);
        foreach ([self::A, self::B] as $entete) {
            $r = $this->deleteJson('/api/v1/entries/' . $pieceB, [], ['X-Company-Id' => $entete]);
            $this->assertLessThan(500, $r->status());
            $this->assertSame($empreinte, $this->empreinteDeB(), "DELETE /api/v1/entries avec X-Company-Id $entete");
        }
        $this->assertSame('1000.25', number_format((float) EcritureComptable::withoutGlobalScopes()->find(self::B)->debit, 2, '.', ''));
    }

    public function test_un_comptable_en_consultation_ne_saisit_ni_ne_supprime(): void
    {
        $avant = $this->lignesEnBase();
        $piece = ['ecritures' => [
            ['n_saisie' => 'C1', 'date' => '2026-03-01', 'code_journal_id' => self::A, 'plan_comptable_id' => self::A,
                'description_operation' => 'X', 'exercices_comptables_id' => self::A, 'debit' => 5, 'credit' => 0],
            ['n_saisie' => 'C1', 'date' => '2026-03-01', 'code_journal_id' => self::A, 'plan_comptable_id' => self::A + 1,
                'description_operation' => 'X', 'exercices_comptables_id' => self::A, 'debit' => 0, 'credit' => 5],
        ]];
        foreach (['/accounting_entry_real', '/api/ecritures/multiple'] as $route) {
            $this->assertContains($this->enSociete($this->comptableA, self::A)->postJson($route, $piece)->status(), [302, 403]);
        }
        $this->assertContains($this->enSociete($this->comptableA, self::A)->deleteJson('/accounting_entry_real_goupes/supprimer/P' . self::A)->status(), [302, 403]);
        $this->assertSame($avant, $this->lignesEnBase());
        $this->assertNotNull(EcritureComptable::withoutGlobalScopes()->find(self::A));
    }

    public function test_un_collaborateur_retire_pendant_sa_session_perd_la_comptabilite(): void
    {
        // Le comptable de A s'est vu confier B, a ouvert B, puis on le retire de B.
        DB::table('company_user')->insert(['company_id' => self::B, 'user_id' => $this->comptableA->id, 'role' => 'admin']);
        $session = $this->enSociete($this->comptableA, self::B);
        DB::table('company_user')->where('company_id', self::B)->where('user_id', $this->comptableA->id)->delete();
        $empreinte = $this->empreinteDeB();

        $session->deleteJson('/ecritures/saisie/P' . self::B)->assertStatus(403);
        $this->assertSame($empreinte, $this->empreinteDeB());
        $this->assertSame(self::A, (int) session('current_company_id'));

        // Une page ouverte ensuite le ramène dans sa propre entreprise, sans rien de B.
        $page = $this->actingAs($this->comptableA)->withSession(['current_company_id' => self::B])->get('/dashboard-compta');
        $this->assertStringNotContainsString(self::MARQUE_B, (string) $page->getContent());
        $this->assertSame(self::A, (int) session('current_company_id'));
    }
}
