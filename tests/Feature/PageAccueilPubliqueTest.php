<?php

namespace Tests\Feature;

use App\Models\OffreAbonnement;
use App\Services\Abonnements\GestionAbonnements;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Page d'accueil publique : offres actives du catalogue du super admin, témoignages,
 * liens vers les vraies pages (connexion, inscription, essai) et pages légales.
 */
class PageAccueilPubliqueTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        GestionAbonnements::oublierLeSchema();
    }

    public function test_la_page_d_accueil_affiche_les_offres_actives_du_catalogue(): void
    {
        OffreAbonnement::where('code', 'ENT_STARTER')->update(['prix_mensuel' => 17500]);
        OffreAbonnement::create([
            'code' => 'ENT_TEST_INACTIVE', 'nom' => 'Offre retirée du catalogue', 'cible' => 'entreprise',
            'niveau' => 9, 'prix_mensuel' => 99000, 'duree_mois' => 1, 'actif' => false,
        ]);
        $cabinet = OffreAbonnement::actives()->where('cible', 'cabinet')->firstOrFail();

        $this->get(route('landing.index'))
            ->assertOk()
            ->assertSee('Pack Entreprise')
            ->assertSee('Starter')
            ->assertSee('17 500')
            ->assertSee('210 000')
            ->assertSee('Pack Cabinet')
            ->assertSee($cabinet->nom)
            ->assertDontSee('Offre retirée du catalogue')
            ->assertDontSee('99 000')
            ->assertDontSee('Offre avec IA');
    }

    public function test_une_cible_sans_offre_active_n_affiche_pas_sa_carte(): void
    {
        OffreAbonnement::where('cible', 'cabinet')->update(['actif' => false]);

        $this->get(route('landing.index'))
            ->assertOk()
            ->assertSee('Pack Entreprise')
            ->assertDontSee('Créer mon espace cabinet');
    }

    public function test_la_page_d_accueil_affiche_les_temoignages_du_cabinet(): void
    {
        $this->get(route('landing.index'))
            ->assertOk()
            ->assertSee('YOLAKO CALISS')
            ->assertSee('Assistant comptable')
            ->assertSee('VANIE ANGELICA')
            ->assertSee('Assistante comptable')
            ->assertSee('YOHOU FULGENCE')
            ->assertSee('KOUAME DJISSA')
            ->assertSee('Comptable')
            ->assertDontSee('Témoignage à fournir');
    }

    public function test_les_boutons_menent_aux_vraies_pages(): void
    {
        $this->get(route('landing.index'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('landing.pricing'), false)
            ->assertSee(route('landing.register_form', 'entreprise'), false)
            ->assertSee(route('landing.register_form', 'cabinet'), false)
            ->assertSee(route('landing.confidentialite'), false)
            ->assertSee(route('landing.conditions'), false)
            ->assertDontSee('connexion.html', false)
            ->assertDontSee('politique.html', false);
    }

    public function test_les_pages_de_politique_repondent(): void
    {
        $this->get(route('landing.confidentialite'))
            ->assertOk()
            ->assertSee('Politique de confidentialité')
            ->assertSee('Conditions générales d')
            ->assertDontSee('À faire relire par un juriste');

        $this->get(route('landing.conditions'))
            ->assertOk()
            ->assertSee('id="cgu"', false);

        $this->get('/confidentialite')->assertOk();
        $this->get('/conditions-utilisation')->assertOk();
    }
}
