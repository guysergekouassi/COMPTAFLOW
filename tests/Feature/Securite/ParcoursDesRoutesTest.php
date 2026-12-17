<?php

namespace Tests\Feature\Securite;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Routing\Route as RouteDefinie;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * « Teste chaque bouton » : toutes les routes enregistrées sont appelées.
 *
 * - En GET, comme super admin, administrateur de A, comptable de A aux cases
 *   limitées, et administrateur de B : aucune erreur 500, et jamais la marque
 *   de B dans une page servie à quelqu'un de A — même en mettant dans l'adresse
 *   les identifiants de B.
 * - En POST/PUT/PATCH/DELETE : un visiteur non connecté est renvoyé à la
 *   connexion (ou 401) ; l'administrateur de A qui vise les identifiants de B
 *   ne change rien chez B, et aucune 500.
 */
class ParcoursDesRoutesTest extends TestCase
{
    use DatabaseTransactions;
    use DeuxSocietes;

    /** Routes ouvertes sans connexion, par choix (pages publiques, intégrations à clé, connexion). */
    private const PUBLIQUES = [
        '/', 'up', 'login', 'login/company', 'logout', 'jeton-csrf', 'sanctum/csrf-cookie', 'conditions-utilisation', 'confidentialite',
        'guide', 'guide/admin', 'guide/admin/pdf', 'guide/admin/word', 'guide/comptable', 'guide/telecharger',
        'inscription', 'inscription/formulaire/{type}', 'inscription/submit', 'activation', 'activation/{jeton}',
        'mot-de-passe/oublie', 'mot-de-passe/reinitialiser', 'mot-de-passe/reinitialiser/{token}',
        'auth/google/{type}', 'auth/google/callback', 'auth/callback', 'storage/{path}', 'api/ping', 'api/v1/login',
        'inscription/google/entreprise', 'inscription/google/pack', 'inscription/google/recue',
    ];

    /** Jamais appelées par le parcours : réseau extérieur (Google), cache vidé, CGA (hors périmètre). */
    private const ECARTEES = ['auth/google/callback', 'auth/callback', 'clear-config', 'storage/{path}'];

    private array $rapport = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->preparerDeuxSocietes();
    }

    protected function tearDown(): void
    {
        if ($this->rapport) {
            file_put_contents(sys_get_temp_dir() . '/cf_parcours_' . $this->name() . '.json', json_encode($this->rapport, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
        parent::tearDown();
    }

    /** @return RouteDefinie[] */
    private function routes(): array
    {
        return array_values(array_filter(Route::getRoutes()->getRoutes(), function (RouteDefinie $r) {
            $uri = $r->uri();

            return !str_starts_with($uri, 'telescope')
                && !str_contains(strtolower($uri), 'cga')
                && !in_array($uri, self::ECARTEES, true);
        }));
    }

    private function estPublique(RouteDefinie $r): bool
    {
        if (in_array($r->uri(), self::PUBLIQUES, true)) {
            return true;
        }
        // Intégrations serveur à serveur : clé d'entreprise, secret ou jeton (testées à part).
        return (bool) preg_match('#^api/(external|integration|hub|companies|dashboard/(kpis|exercices)|rapports/)#', $r->uri());
    }

    private function adresse(RouteDefinie $r, int $base): string
    {
        $valeurs = [
            'regime' => 'sn', 'type' => '301', 'format' => 'pdf', 'etat' => 'compte', 'action' => 'bloquer', 'racine' => '401',
            'n_saisie' => 'P' . $base, 'nSaisie' => 'P' . $base, 'index' => '0', 'slug' => 'selflow', 'fichier' => str_repeat('a', 40) . '.pdf',
            'jeton' => str_repeat('j', 40), 'token' => str_repeat('t', 40), 'cle' => 'bilan', 'email' => $base === self::B ? 'zzsecretb-admin@test.ci' : 'soca-admin@test.ci',
            'usage' => (string) $base, 'batchId' => 'zzsecretb batch_id', 'requestId' => (string) $base, 'view' => null,
        ];

        $uri = preg_replace_callback('/\{(\w+)(\?)?\}/', function ($m) use ($r, $valeurs, $base) {
            $nom = $m[1];
            if (isset($r->wheres[$nom]) && !preg_match('/^\[0-9\]|\\\\d|^\[0-9/', $r->wheres[$nom])) {
                $premier = explode('|', $r->wheres[$nom])[0];
                if (preg_match('/^[\w-]+$/', $premier)) {
                    return $premier;
                }
            }

            return array_key_exists($nom, $valeurs) ? (string) $valeurs[$nom] : (string) $base;
        }, $r->uri());

        return '/' . ltrim(str_replace('//', '/', $uri), '/');
    }

    private function appeler(string $methode, string $adresse, bool $api)
    {
        $methode = strtolower($methode);

        return $api ? $this->json(strtoupper($methode), $adresse, []) : $this->call(strtoupper($methode), $adresse, []);
    }

    private function erreur($reponse): string
    {
        $e = $reponse->exception ?? null;

        if ($e) {
            return class_basename($e) . ': ' . mb_substr($e->getMessage(), 0, 200) . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
        }

        return mb_substr(strip_tags((string) $reponse->baseResponse->getContent()), 0, 200);
    }

    public function test_chaque_route_get_repond_sans_erreur_500_et_sans_fuite(): void
    {
        $profils = [
            'superadmin' => [$this->superAdmin, self::A, self::A],
            'admin_A' => [$this->adminA, self::A, self::A],
            'comptable_A' => [$this->comptableA, self::A, self::A],
            'admin_B' => [$this->adminB, self::B, self::B],
            'admin_A_ids_de_B' => [$this->adminA, self::A, self::B],
        ];

        $erreurs = [];
        $fuites = [];

        foreach ($this->routes() as $r) {
            if (!in_array('GET', $r->methods(), true)) {
                continue;
            }
            foreach ($profils as $profil => [$user, $societe, $ids]) {
                $adresse = $this->adresse($r, $ids);
                $api = str_starts_with($r->uri(), 'api/');
                $this->app['auth']->forgetGuards();
                if (str_starts_with($r->uri(), 'api/v1')) {
                    Sanctum::actingAs($user);
                    $reponse = $this->withHeaders(['X-Company-Id' => (string) $societe])->getJson($adresse);
                } else {
                    $reponse = $this->enSociete($user, $societe)->get($adresse);
                }
                $statut = $reponse->getStatusCode();
                $this->rapport[$profil][$r->uri()] = $statut;
                // 503 « API Hub non configurée » : intégration à jeton, attendu sans jeton configuré.
                if ($statut >= 500 && !($statut === 503 && $this->estPublique($r))) {
                    $erreurs[] = "$profil GET $adresse → $statut " . $this->erreur($reponse);
                }
                if ($profil !== 'superadmin' && $profil !== 'admin_B') {
                    $contenu = (string) $reponse->baseResponse->getContent();
                    if (stripos($contenu, self::MARQUE_B) !== false) {
                        $fuites[] = "$profil GET $adresse → $statut montre des données de B";
                    }
                }
            }
        }

        $this->rapport['erreurs'] = $erreurs;
        $this->rapport['fuites'] = $fuites;

        $this->assertSame([], $fuites, "Données de B servies à A :\n" . implode("\n", $fuites));
        $this->assertSame([], $erreurs, "Erreurs 500 :\n" . implode("\n", $erreurs));
    }

    public function test_aucune_page_ne_rend_un_texte_saisi_comme_du_html(): void
    {
        // Tout texte de A (noms, intitulés, libellés, références…) porte une balise.
        $charge = '<svg/onload=xss' . self::A . '>';
        foreach ($this->tablesDeA() as $table => $colonnes) {
            foreach ($colonnes as $colonne) {
                \Illuminate\Support\Facades\DB::table($table)->where($table === 'companies' ? 'id' : 'company_id', self::A)
                    ->where($colonne, 'like', '%SOCA%')
                    ->update([$colonne => \Illuminate\Support\Facades\DB::raw("REPLACE($colonne, 'SOCA', 'SOCA$charge')")]);
            }
        }

        $injections = [];
        foreach ($this->routes() as $r) {
            if (!in_array('GET', $r->methods(), true) || str_starts_with($r->uri(), 'api/')) {
                continue;
            }
            foreach (['superadmin' => $this->superAdmin, 'admin_A' => $this->adminA] as $profil => $user) {
                $this->app['auth']->forgetGuards();
                $reponse = $this->enSociete($user, self::A)->get($this->adresse($r, self::A));
                $type = (string) $reponse->headers->get('Content-Type');
                $contenu = (string) $reponse->baseResponse->getContent();
                if (str_contains($contenu, e($charge)) || str_contains($contenu, 'xss' . self::A)) {
                    $this->rapport['pages_avec_le_texte'][] = "$profil " . $r->uri() . ' ' . $reponse->getStatusCode();
                }
                if (str_contains($type, 'html') && str_contains($contenu, $charge)) {
                    $injections[] = "$profil GET " . $r->uri();
                }
            }
        }

        $this->rapport['injections'] = $injections;
        $this->assertSame([], $injections, "Texte saisi rendu comme du HTML :\n" . implode("\n", $injections));
    }

    /** @return array<string, string[]> colonnes texte des tables de la société A */
    private function tablesDeA(): array
    {
        $tables = [];
        foreach (\Illuminate\Support\Facades\Schema::getTables() as $t) {
            $nom = $t['name'];
            if (!\Illuminate\Support\Facades\Schema::hasColumn($nom, $nom === 'companies' ? 'id' : 'company_id')) {
                continue;
            }
            foreach (\Illuminate\Support\Facades\Schema::getColumns($nom) as $c) {
                if (preg_match('/char|text|clob/i', $c['type_name']) && !in_array($c['name'], ['password', 'remember_token'], true)) {
                    $tables[$nom][] = $c['name'];
                }
            }
        }

        return $tables;
    }

    public function test_injection_sql_dans_les_parametres_sans_effet(): void
    {
        $piege = "' OR '1'='1' -- ";
        $parametres = [];
        foreach (['search', 'q', 'recherche', 'terme', 'filtre', 'filter', 'sort', 'order', 'orderBy', 'direction', 'tri', 'statut', 'status',
            'type', 'compte', 'numero', 'journal', 'date_debut', 'date_fin', 'exercice', 'exercice_id', 'company_id', 'per_page', 'page', 'column'] as $cle) {
            $parametres[$cle] = $piege;
        }
        $parametres['company_id'] = self::B . ' OR 1=1';
        $parametres['sort'] = 'id; DROP TABLE users; --';

        $erreurs = [];
        $fuites = [];
        foreach ($this->routes() as $r) {
            if (!in_array('GET', $r->methods(), true) || $this->estPublique($r)) {
                continue;
            }
            $this->app['auth']->forgetGuards();
            $adresse = $this->adresse($r, self::A) . '?' . http_build_query($parametres);
            if (str_starts_with($r->uri(), 'api/v1')) {
                Sanctum::actingAs($this->adminA);
                $reponse = $this->withHeaders(['X-Company-Id' => (string) self::A])->getJson($adresse);
            } else {
                $reponse = $this->enSociete($this->adminA, self::A)->get($adresse);
            }
            if ($reponse->getStatusCode() >= 500) {
                $erreurs[] = 'GET ' . $r->uri() . ' → ' . $reponse->getStatusCode() . ' ' . $this->erreur($reponse);
            }
            if (stripos((string) $reponse->baseResponse->getContent(), self::MARQUE_B) !== false) {
                $fuites[] = 'GET ' . $r->uri();
            }
        }

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('users'));
        $this->rapport['sql_erreurs'] = $erreurs;
        $this->rapport['sql_fuites'] = $fuites;
        $this->assertSame([], $fuites, "Données de B servies par injection :\n" . implode("\n", $fuites));
        $this->assertSame([], $erreurs, "Erreurs 500 sur paramètres piégés :\n" . implode("\n", $erreurs));
    }

    public function test_api_mobile_en_tete_x_company_id_force_sur_b(): void
    {
        $passees = [];
        foreach ($this->routes() as $r) {
            if (!str_starts_with($r->uri(), 'api/v1') || $this->estPublique($r)) {
                continue;
            }
            foreach (array_diff($r->methods(), ['HEAD', 'OPTIONS']) as $methode) {
                $avant = $this->empreinteDeB();
                $this->app['auth']->forgetGuards();
                Sanctum::actingAs($this->adminA);
                $reponse = $this->withHeaders(['X-Company-Id' => (string) self::B])->json($methode, $this->adresse($r, self::B), $this->charge());
                $statut = $reponse->getStatusCode();
                $this->rapport['api_entete_B'][$methode . ' ' . $r->uri()] = $statut;
                $fuite = stripos((string) $reponse->baseResponse->getContent(), self::MARQUE_B) !== false;
                if (($statut >= 200 && $statut < 300) || $statut >= 500 || $fuite || $this->empreinteDeB() !== $avant) {
                    $passees[] = "$methode " . $r->uri() . " → $statut" . ($fuite ? ' (données de B)' : '');
                }
            }
        }

        $this->assertSame([], $passees, "En-tête X-Company-Id de B accepté :\n" . implode("\n", $passees));
    }

    public function test_un_visiteur_non_connecte_est_refuse_partout(): void
    {
        $ouvertes = [];

        foreach ($this->routes() as $r) {
            if ($this->estPublique($r)) {
                continue;
            }
            foreach (array_diff($r->methods(), ['HEAD', 'OPTIONS']) as $methode) {
                $this->app['auth']->forgetGuards();
                $adresse = $this->adresse($r, self::B);
                $reponse = $this->appeler($methode, $adresse, str_starts_with($r->uri(), 'api/'));
                $statut = $reponse->getStatusCode();
                $versConnexion = $reponse->isRedirect() && str_contains((string) $reponse->headers->get('Location'), '/login');
                $this->rapport['invite'][$methode . ' ' . $r->uri()] = $statut;
                if (!$versConnexion && !in_array($statut, [401, 403, 404, 405, 419], true)) {
                    $ouvertes[] = "$methode $adresse → $statut " . ($reponse->isRedirect() ? $reponse->headers->get('Location') : '') . ' ' . $this->erreur($reponse);
                }
            }
        }

        $this->rapport['ouvertes'] = $ouvertes;
        $this->assertSame([], $ouvertes, "Routes ouvertes sans connexion :\n" . implode("\n", $ouvertes));
    }

    public function test_l_administrateur_de_a_ne_change_rien_chez_b_par_aucune_route_d_ecriture(): void
    {
        $atteintes = [];
        $erreurs = [];

        foreach ($this->routes() as $r) {
            if ($this->estPublique($r)) {
                continue;
            }
            foreach (array_diff($r->methods(), ['GET', 'HEAD', 'OPTIONS']) as $methode) {
                $avant = $this->empreinteDeB();
                $adresse = $this->adresse($r, self::B);
                $this->app['auth']->forgetGuards();
                if (str_starts_with($r->uri(), 'api/v1')) {
                    Sanctum::actingAs($this->adminA);
                    $reponse = $this->withHeaders(['X-Company-Id' => (string) self::A])->json($methode, $adresse, $this->charge());
                } else {
                    $reponse = $this->enSociete($this->adminA, self::A)->json($methode, $adresse, $this->charge());
                }
                $statut = $reponse->getStatusCode();
                $this->rapport['ecriture_A_vers_B'][$methode . ' ' . $r->uri()] = $statut;
                if ($statut >= 500) {
                    $erreurs[] = "$methode $adresse → $statut " . $this->erreur($reponse);
                }
                if ($this->empreinteDeB() !== $avant) {
                    $atteintes[] = "$methode $adresse → $statut a modifié les données de B";
                    // On repart d'un B intact pour juger la route suivante.
                    $this->rapport['atteintes_detail'][] = $methode . ' ' . $r->uri();
                }
            }
        }

        $this->rapport['atteintes'] = $atteintes;
        $this->rapport['erreurs'] = $erreurs;
        $this->assertSame([], $atteintes, "Données de B modifiées par l'administrateur de A :\n" . implode("\n", $atteintes));
    }

    /** Corps plausible : identifiants de B partout où un formulaire attend un identifiant. */
    private function charge(): array
    {
        $b = self::B;

        return [
            'id' => $b, 'ids' => [$b], 'company_id' => $b, 'user_id' => $b, 'plan_comptable_id' => $b, 'compte_general' => $b,
            'code_journal_id' => $b, 'exercice_id' => $b, 'exercices_comptables_id' => $b, 'n_saisie' => 'P' . $b,
            'ecriture_ids' => [$b, $b + 1], 'ecritures' => [['id' => $b, 'debit' => 1, 'credit' => 0]],
            'intitule' => 'PIRATE', 'libelle' => 'PIRATE', 'description_operation' => 'PIRATE', 'statut' => 'approved',
            'date' => '2026-03-01', 'debit' => 1, 'credit' => 0, 'selected' => [$b], 'lignes' => [['id' => $b]],
        ];
    }
}
