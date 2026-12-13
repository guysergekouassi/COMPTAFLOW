<?php

namespace Tests\Feature;

use App\Models\AxeAnalytique;
use App\Models\CodeJournal;
use App\Models\Company;
use App\Models\EcritureComptable;
use App\Models\ExerciceComptable;
use App\Models\IaConversation;
use App\Models\IaProposition;
use App\Models\PlanComptable;
use App\Models\PlanTiers;
use App\Models\SectionAnalytique;
use App\Models\User;
use App\Services\IA\ConfigurationIa;
use App\Services\IA\ErreurIa;
use App\Services\IA\FabriqueFournisseurs;
use App\Services\IA\Fournisseurs\Anthropic;
use App\Services\IA\Fournisseurs\Faux;
use App\Services\IA\Fournisseurs\Gemini;
use App\Services\IA\Fournisseurs\OpenAiCompatible;
use App\Services\IA\ReponseIa;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Configuration IA de test : active, sans quota, consignations retenues. */
class ConfigurationIaDeTest extends ConfigurationIa
{
    public static array $consignations = [];
    public static bool $active = true;
    public static ?array $quota = null;

    public static function estActive(int $companyId): bool { return self::$active; }
    public static function pourEntreprise(int $companyId): ?array
    {
        return self::$active ? ['fournisseur' => 'openai', 'modele' => 'modele-test', 'libelle' => 'Modèle de test', 'cle' => 'cle-test'] : null;
    }
    public static function instructions(int $companyId, string $usage): string { return 'CONSIGNE-PLATEFORME-' . $usage; }
    public static function quotaRestant(int $companyId): ?array { return self::$quota; }
    public static function consigner(int $companyId, ?int $userId, string $usage, array $mesure): void
    {
        self::$consignations[] = compact('companyId', 'userId', 'usage', 'mesure');
    }
    // Rien n'est écrit en base : pas d'identifiant de journal à rattacher.
    public static function dernierIdConsigne(): ?int { return null; }
}

/**
 * Assistants IA : outils de lecture et d'action, propositions validées par
 * l'utilisateur, cloisonnement par entreprise, erreurs, formats fournisseurs.
 */
class AssistantIaOutilsTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private Company $entreprise;
    private ExerciceComptable $exercice;
    private Faux $faux;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->entreprise = $this->creerEntreprise('IA TEST', 'ia@test.ci', $this->admin);
        $this->admin->update(['company_id' => $this->entreprise->id]);
        $this->exercice = ExerciceComptable::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'intitule' => 'EXERCICE 2026',
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0,
        ]);
        foreach (['ACH' => 'Achats', 'BQ' => 'Banque'] as $code => $lib) {
            CodeJournal::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'code_journal' => $code, 'intitule' => $lib, 'traitement_analytique' => 0]);
        }
        foreach (['605100' => 'Électricité', '401100' => 'Fournisseurs', '521100' => 'Banque', '445200' => 'TVA récupérable'] as $n => $lib) {
            PlanComptable::create(['company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_compte' => $n, 'intitule' => $lib]);
        }
        PlanTiers::create([
            'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id, 'numero_de_tiers' => 'F0001', 'intitule' => 'CIE',
            'type_de_tiers' => 'Fournisseur', 'compte_general' => $this->compte('401100'),
        ]);

        ConfigurationIaDeTest::$consignations = [];
        ConfigurationIaDeTest::$active = true;
        ConfigurationIaDeTest::$quota = null;
        $this->app->instance(ConfigurationIa::class, new ConfigurationIaDeTest());
        $this->faux = new Faux();
        $fabrique = new FabriqueFournisseurs();
        $fabrique->simuler($this->faux);
        $this->app->instance(FabriqueFournisseurs::class, $fabrique);

        $this->actingAs($this->admin)->withSession(['current_company_id' => $this->entreprise->id, 'current_exercice_id' => $this->exercice->id]);
    }

    private function creerEntreprise(string $nom, string $email, User $u): Company
    {
        return Company::create(['company_name' => $nom, 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => $email, 'user_id' => $u->id, 'account_digits' => 6]);
    }

    private function compte(string $n, ?int $companyId = null): int
    {
        return (int) PlanComptable::where('company_id', $companyId ?? $this->entreprise->id)->where('numero_de_compte', $n)->value('id');
    }

    private function pieceFacture(array $surcharge = []): array
    {
        return array_replace([
            'journal' => 'ACH', 'date' => '2026-03-05', 'reference' => 'FACT 123', 'libelle' => 'Facture électricité CIE',
            'lignes' => [
                ['compte' => '605100', 'libelle' => 'Électricité mars', 'debit' => 100000, 'credit' => 0],
                ['compte' => '445200', 'libelle' => 'TVA', 'debit' => 18000, 'credit' => 0],
                ['compte' => '401100', 'tiers' => 'F0001', 'libelle' => 'CIE', 'debit' => 0, 'credit' => 118000],
            ],
        ], $surcharge);
    }

    private function envoyer(array $donnees = [])
    {
        return $this->postJson(route('ia.messages'), array_merge(['espace' => 'excel_ia', 'message' => 'Bonjour'], $donnees));
    }

    public function test_outil_de_lecture_execute_et_consommation_consignee(): void
    {
        EcritureComptable::create([
            'date' => '2026-02-01', 'n_saisie' => 'X1', 'description_operation' => 'Test', 'plan_comptable_id' => $this->compte('521100'),
            'code_journal_id' => CodeJournal::where('company_id', $this->entreprise->id)->value('id'), 'debit' => 5000, 'credit' => 0,
            'plan_analytique' => 0, 'company_id' => $this->entreprise->id, 'user_id' => $this->admin->id,
            'exercices_comptables_id' => $this->exercice->id, 'statut' => 'approved',
        ]);
        $this->faux->ajouter(new ReponseIa('', [['id' => 'a1', 'nom' => 'lire_balance', 'arguments' => ['prefixe' => '5']]], 100, 10))
            ->ajouter(new ReponseIa('La banque est débitrice de 5 000.', [], 200, 20, 0.004));

        $r = $this->envoyer(['message' => 'Solde banque ?'])->assertOk()->json();

        $this->assertTrue($r['success']);
        $this->assertSame('La banque est débitrice de 5 000.', $r['message']['contenu']);
        $this->assertContains('lire_balance', $r['message']['outils']);
        // Le second appel reçoit le résultat de l'outil.
        $outil = collect($this->faux->recus[1]['messages'])->firstWhere('role', 'outil');
        $this->assertStringContainsString('521100', $outil['resultat']);
        // Consignes de la plateforme dans le système, outils déclarés.
        $this->assertStringContainsString('CONSIGNE-PLATEFORME-chat', $this->faux->recus[0]['systeme']);
        $this->assertContains('proposer_ecriture', array_column($this->faux->recus[0]['outils'], 'nom'));
        // Une consignation, avec jetons et coût cumulés.
        $this->assertCount(1, ConfigurationIaDeTest::$consignations);
        $m = ConfigurationIaDeTest::$consignations[0]['mesure'];
        $this->assertTrue($m['succes']);
        $this->assertSame(300, $m['tokens_entree']);
        $this->assertSame(30, $m['tokens_sortie']);
        $this->assertEqualsWithDelta(0.004, $m['cout'], 0.0001);
    }

    public function test_proposition_puis_validation_enregistre_comme_une_saisie(): void
    {
        $this->faux->ajouter(new ReponseIa('', [['id' => 'p1', 'nom' => 'proposer_ecriture', 'arguments' => ['pieces' => [$this->pieceFacture()]]]]))
            ->ajouter(new ReponseIa('Écriture proposée.'));

        $r = $this->envoyer(['message' => 'Passe la facture CIE'])->assertOk()->json();
        $this->assertCount(1, $r['message']['propositions']);
        $p = $r['message']['propositions'][0];
        $this->assertSame('ecriture', $p['type']);
        $this->assertSame('proposee', $p['statut']);
        // Rien n'est encore en comptabilité.
        $this->assertSame(0, EcritureComptable::where('company_id', $this->entreprise->id)->count());

        $v = $this->postJson(route('ia.propositions.valider', $p['id']))->assertOk()->json();
        $this->assertTrue($v['success']);

        $lignes = EcritureComptable::where('company_id', $this->entreprise->id)->get();
        $this->assertCount(3, $lignes);
        $this->assertCount(1, $lignes->pluck('n_saisie')->unique());
        $this->assertNotEmpty($lignes->first()->n_saisie_user);
        $this->assertEquals(118000, $lignes->sum('credit'));
        $this->assertSame((int) PlanTiers::where('numero_de_tiers', 'F0001')->value('id'), (int) $lignes->firstWhere('credit', 118000)->plan_tiers_id);
        $this->assertSame('validee', IaProposition::find($p['id'])->statut);
        // Déjà traitée : une seconde validation est refusée.
        $this->postJson(route('ia.propositions.valider', $p['id']))->assertStatus(422);
    }

    public function test_correction_avant_validation_et_lignes_corrigees(): void
    {
        $this->faux->ajouter(new ReponseIa('', [['id' => 'p1', 'nom' => 'proposer_ecriture', 'arguments' => ['pieces' => [$this->pieceFacture()]]]]))
            ->ajouter(new ReponseIa('ok'));
        $id = $this->envoyer()->json('message.propositions.0.id');

        $corrigee = $this->pieceFacture();
        $corrigee['lignes'][0]['libelle'] = 'Électricité siège';
        $this->postJson(route('ia.propositions.valider', $id), ['pieces' => [$corrigee]])->assertOk();

        $this->assertSame(1, (int) IaProposition::find($id)->lignes_corrigees);
        $this->assertSame(1, EcritureComptable::where('company_id', $this->entreprise->id)->where('description_operation', 'Électricité siège')->count());
        $derniere = end(ConfigurationIaDeTest::$consignations)['mesure'];
        $this->assertSame(3, $derniere['lignes_proposees']);
        $this->assertSame(1, $derniere['lignes_corrigees']);
    }

    public function test_ventilation_analytique_appliquee_selon_la_regle_du_compte(): void
    {
        $axe = AxeAnalytique::create(['company_id' => $this->entreprise->id, 'code' => 'AX1', 'libelle' => 'Sites', 'type' => 'divers']);
        $s1 = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'ABJ', 'libelle' => 'Abidjan']);
        $s2 = SectionAnalytique::create(['company_id' => $this->entreprise->id, 'axe_id' => $axe->id, 'code' => 'BKE', 'libelle' => 'Bouaké']);
        DB::table('regles_ventilation')->insert([
            ['plan_comptable_id' => $this->compte('605100'), 'section_id' => $s1->id, 'pourcentage_defaut' => 60, 'company_id' => $this->entreprise->id],
            ['plan_comptable_id' => $this->compte('605100'), 'section_id' => $s2->id, 'pourcentage_defaut' => 40, 'company_id' => $this->entreprise->id],
        ]);

        $this->faux->ajouter(new ReponseIa('', [['id' => 'p1', 'nom' => 'proposer_ecriture', 'arguments' => ['pieces' => [$this->pieceFacture()]]]]))
            ->ajouter(new ReponseIa('ok'));
        $p = $this->envoyer()->json('message.propositions.0');
        $ligne = $p['donnees']['pieces'][0]['lignes'][0];
        $this->assertTrue($ligne['analytique']);
        $this->assertEquals([60000, 40000], array_column($ligne['ventilations'], 'montant'));

        $this->postJson(route('ia.propositions.valider', $p['id']))->assertOk();
        $charge = EcritureComptable::where('company_id', $this->entreprise->id)->where('plan_comptable_id', $this->compte('605100'))->first();
        $this->assertEquals(1, $charge->plan_analytique);
        $this->assertSame(2, $charge->ventilations()->count());
    }

    public function test_controles_renvoyes_au_modele_et_cloisonnement(): void
    {
        // Compte d'une autre entreprise : inconnu pour ce dossier.
        $autre = User::factory()->create(['role' => 'admin']);
        $autreSociete = $this->creerEntreprise('AUTRE', 'autre@test.ci', $autre);
        PlanComptable::create(['company_id' => $autreSociete->id, 'user_id' => $autre->id, 'numero_de_compte' => '622100', 'intitule' => 'Loyer']);

        $piece = $this->pieceFacture(['lignes' => [
            ['compte' => '622100', 'debit' => 100, 'credit' => 0],
            ['compte' => '401100', 'debit' => 0, 'credit' => 90],
        ]]);
        $this->faux->ajouter(new ReponseIa('', [['id' => 'p1', 'nom' => 'proposer_ecriture', 'arguments' => ['pieces' => [$piece]]]]))
            ->ajouter(new ReponseIa('Je corrige.'));
        $r = $this->envoyer()->assertOk()->json();

        $this->assertSame([], $r['message']['propositions']);
        $retour = collect($this->faux->recus[1]['messages'])->firstWhere('role', 'outil')['resultat'];
        $this->assertStringContainsString('622100', $retour);
        $this->assertStringContainsString('déséquilibrée', $retour);

        // Proposition d'une autre entreprise : inaccessible.
        $etrangere = IaProposition::create([
            'company_id' => $autreSociete->id, 'user_id' => $this->admin->id, 'type' => 'ecriture', 'statut' => 'proposee',
            'donnees' => ['pieces' => []], 'usage' => 'chat',
        ]);
        $this->postJson(route('ia.propositions.valider', $etrangere->id))->assertNotFound();

        // Les outils de lecture ne voient que le dossier courant.
        $outils = new \App\Services\IA\OutilsComptables($this->entreprise->id, $this->admin, $this->exercice);
        $this->assertSame([], $outils->executer('rechercher_comptes', ['recherche' => '6221'])['comptes']);
    }

    public function test_suppression_proposee_puis_confirmee(): void
    {
        $this->faux->ajouter(new ReponseIa('', [['id' => 'p1', 'nom' => 'proposer_ecriture', 'arguments' => ['pieces' => [$this->pieceFacture()]]]]))
            ->ajouter(new ReponseIa('ok'));
        $id = $this->envoyer()->json('message.propositions.0.id');
        $this->postJson(route('ia.propositions.valider', $id))->assertOk();
        $nSaisie = EcritureComptable::where('company_id', $this->entreprise->id)->value('n_saisie');

        $this->faux->ajouter(new ReponseIa('', [['id' => 's1', 'nom' => 'proposer_suppression', 'arguments' => ['n_saisie' => $nSaisie, 'motif' => 'Doublon']]]))
            ->ajouter(new ReponseIa('Suppression proposée.'));
        $p = $this->envoyer(['message' => 'Supprime-la'])->json('message.propositions.0');
        $this->assertSame('suppression', $p['type']);
        $this->assertSame(3, EcritureComptable::where('company_id', $this->entreprise->id)->count());

        $this->postJson(route('ia.propositions.valider', $p['id']))->assertOk();
        $this->assertSame(0, EcritureComptable::where('company_id', $this->entreprise->id)->count());
    }

    public function test_conversations_separees_par_expert(): void
    {
        $this->faux->ajouter(new ReponseIa('Réponse fiscale'))->ajouter(new ReponseIa('Réponse RH'));
        $this->envoyer(['espace' => 'assistant', 'agent' => 'fiscalite', 'message' => 'TVA ?'])->assertOk();
        $this->envoyer(['espace' => 'assistant', 'agent' => 'rh', 'message' => 'CNPS ?'])->assertOk();

        $fisc = $this->getJson(route('ia.conversation', ['espace' => 'assistant', 'agent' => 'fiscalite']))->json('messages');
        $rh = $this->getJson(route('ia.conversation', ['espace' => 'assistant', 'agent' => 'rh']))->json('messages');
        $this->assertSame(['TVA ?', 'Réponse fiscale'], array_column($fisc, 'contenu'));
        $this->assertSame(['CNPS ?', 'Réponse RH'], array_column($rh, 'contenu'));
        $this->assertSame(2, IaConversation::where('company_id', $this->entreprise->id)->where('espace', 'assistant')->count());
        // Le rôle de l'expert est transmis au modèle.
        $this->assertStringContainsString('fiscaliste', $this->faux->recus[0]['systeme']);
    }

    public function test_messages_d_erreur_explicites(): void
    {
        // IA non activée pour l'entreprise : le middleware « ia.active » répond avant le contrôleur.
        ConfigurationIaDeTest::$active = false;
        $this->envoyer()->assertStatus(403)->assertJson(['error_type' => 'ia_inactive']);

        ConfigurationIaDeTest::$active = true;
        ConfigurationIaDeTest::$quota = ['limite' => 100, 'consomme' => 100, 'restant' => 0, 'atteint' => true];
        $this->envoyer()->assertStatus(429)->assertJson(['error_type' => 'ia_quota']);

        ConfigurationIaDeTest::$quota = null;
        $this->faux->ajouter(ErreurIa::depuisHttp(429, 'Modèle de test'));
        $this->envoyer()->assertStatus(429)->assertJson(['error_type' => 'quota_fournisseur']);
        $this->faux->ajouter(ErreurIa::reseau());
        $r = $this->envoyer()->assertStatus(502)->json();
        $this->assertSame('reseau', $r['error_type']);
        $this->assertStringNotContainsString('DC-KNOWING', $r['error']);
        // Échec consigné.
        $this->assertFalse(end(ConfigurationIaDeTest::$consignations)['mesure']['succes']);
    }

    public function test_formats_natifs_des_fournisseurs(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['choices' => [['message' => ['content' => null, 'tool_calls' => [['id' => 'c1', 'type' => 'function', 'function' => ['name' => 'lire_bilan', 'arguments' => '{"mois":3}']]]]]], 'usage' => ['prompt_tokens' => 11, 'completion_tokens' => 2]]),
            'api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Je regarde.'], ['type' => 'tool_use', 'id' => 'tu1', 'name' => 'lire_tft', 'input' => ['mois' => 1]]], 'usage' => ['input_tokens' => 7, 'output_tokens' => 3]]),
            'generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'lire_balance', 'args' => ['prefixe' => '6']], 'thoughtSignature' => 'sig']]]]], 'usage' => ['promptTokenCount' => 5]]),
            'openrouter.ai/*' => Http::response(['error' => ['message' => 'Clé invalide']], 401),
        ]);
        $outils = [['nom' => 'lire_bilan', 'description' => 'x', 'parametres' => ['type' => 'object', 'properties' => ['mois' => ['type' => 'integer']]]]];
        $msgs = [['role' => 'user', 'texte' => 'Bilan ?', 'pieces' => [['mime' => 'application/pdf', 'base64' => 'QQ==', 'nom' => 'f.pdf']]],
            ['role' => 'assistant', 'texte' => '', 'appels' => [['id' => 'z', 'nom' => 'lire_bilan', 'arguments' => []]]],
            ['role' => 'outil', 'id' => 'z', 'nom' => 'lire_bilan', 'resultat' => '{"ok":true}']];

        $o = (new OpenAiCompatible('m', 'k', 'OpenAI'))->converser('sys', $msgs, $outils);
        $this->assertSame([['id' => 'c1', 'nom' => 'lire_bilan', 'arguments' => ['mois' => 3]]], $o->appels);
        $this->assertSame(11, $o->tokensEntree);

        $a = (new Anthropic('m', 'k', 'Anthropic'))->converser('sys', $msgs, $outils);
        $this->assertSame('lire_tft', $a->appels[0]['nom']);
        $this->assertSame('Je regarde.', $a->texte);

        $g = (new Gemini('m', 'k', 'Gemini'))->converser('sys', $msgs, $outils);
        $this->assertSame('sig', $g->appels[0]['signature']);

        Http::assertSent(function ($req) {
            if (str_contains($req->url(), 'anthropic')) {
                $b = $req->data();
                return $b['tools'][0]['input_schema']['type'] === 'object' && $b['messages'][0]['content'][0]['type'] === 'document'
                    && $b['messages'][2]['content'][0]['type'] === 'tool_result';
            }
            return false;
        });
        Http::assertSent(fn ($req) => str_contains($req->url(), 'openai') && $req->data()['messages'][3]['role'] === 'tool' && $req->data()['messages'][1]['content'][1]['type'] === 'file');

        try {
            (new FabriqueFournisseurs())->pour(['fournisseur' => 'openrouter', 'modele' => 'm', 'cle' => 'k', 'libelle' => 'OR'])->converser('s', [['role' => 'user', 'texte' => 'x']]);
            $this->fail('Erreur attendue');
        } catch (ErreurIa $e) {
            $this->assertSame(ErreurIa::CLE_INVALIDE, $e->type);
        }
    }
}
