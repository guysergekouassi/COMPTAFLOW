<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class NumeroSaisieSuivantTest extends TestCase
{
    public function test_la_route_du_numero_suivant_n_est_pas_capturee_par_la_fiche_ecriture(): void
    {
        $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/ecriture/get-next-saisie', 'GET'));
        $this->assertSame('ecriture.get-next-saisie', $route->getName());

        $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/ecriture/12', 'GET'));
        $this->assertSame('ecriture.show', $route->getName());
    }
}
