<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * ANO-CF-03 : l'exercice ne s'enregistrait pas, en silence.
 *
 * Le calendrier français recopiait « required » sur son champ visible, qui n'a
 * pas de nom : le navigateur bloquait l'envoi avec, en console seulement,
 * « An invalid form control with name='' is not focusable ». Le champ jumeau
 * n'est plus obligatoire ; le contrôle se fait à l'envoi avec un message clair.
 */
class DatesFrancaisesSansObligatoireMuetTest extends TestCase
{
    private function composant(): string
    {
        return file_get_contents(resource_path('views/components/dates_francaises.blade.php'));
    }

    public function test_le_champ_visible_sans_nom_n_est_plus_obligatoire(): void
    {
        $this->assertDoesNotMatchRegularExpression('/visible\.required\s*=\s*true/', $this->composant());
        $this->assertDoesNotMatchRegularExpression('/visible\.setAttribute\(\s*[\'"]required/', $this->composant());
    }

    public function test_l_envoi_est_controle_avec_un_message_clair(): void
    {
        $code = $this->composant();

        // Contrôle en capture : il passe avant les envois AJAX des pages.
        $this->assertStringContainsString("document.addEventListener('submit', controlerAvantEnvoi, true)", $code);
        $this->assertStringContainsString('champ obligatoire (jj/mm/aaaa)', $code);
        $this->assertStringContainsString('date impossible, saisissez-la au format jj/mm/aaaa', $code);
        // Le message est écrit en texte, jamais en HTML.
        $this->assertStringContainsString('msg.textContent = texte', $code);
    }
}
