<?php
$u = App\Models\User::factory()->create(['role' => 'admin', 'email_adresse' => 'essai@test.ci', 'email_verified_at' => now()]);
$c = App\Models\Company::create(['company_name' => 'Négoce Fictif du Lac SARL', 'activity' => 'Test', 'juridique_form' => 'SARL', 'email_adresse' => 'lac@test.ci', 'user_id' => $u->id, 'account_digits' => 6, 'tier_digits' => 8, 'journal_code_digits' => 4, 'is_active' => 1]);
$u->update(['company_id' => $c->id]);
App\Models\ExerciceComptable::create(['company_id' => $c->id, 'user_id' => $u->id, 'intitule' => 'EXERCICE 2026', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'is_active' => true, 'cloturer' => 0]);
