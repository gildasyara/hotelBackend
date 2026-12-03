<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompteTest extends TestCase
{
    use RefreshDatabase;

    public function test_changer_son_mot_de_passe_ferme_les_autres_sessions(): void
    {
        $gerant = $this->inscrireHotel();
        $sessionCourante = $this->entetesConnecte($gerant);
        $autreSession = $this->entetesConnecte($gerant);

        $this->putJson('/api/moi/mot-de-passe', [
            'motDePasseActuel' => self::MOT_DE_PASSE,
            'nouveauMotDePasse' => 'Nouveau2026',
            'confirmationMotDePasse' => 'Nouveau2026',
        ], $sessionCourante)
            ->assertOk()
            ->assertJsonPath('message', 'Votre mot de passe a été modifié.');

        $this->nouvelleRequete();
        $this->getJson('/api/moi', $sessionCourante)->assertOk();

        $this->nouvelleRequete();
        $this->getJson('/api/moi', $autreSession)->assertUnauthorized();

        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => 'Nouveau2026'])->assertOk();
    }

    public function test_le_mot_de_passe_actuel_doit_etre_correct(): void
    {
        $this->putJson('/api/moi/mot-de-passe', [
            'motDePasseActuel' => 'Mauvais123',
            'nouveauMotDePasse' => 'Nouveau2026',
            'confirmationMotDePasse' => 'Nouveau2026',
        ], $this->entetesConnecte($this->inscrireHotel()))
            ->assertUnprocessable()
            ->assertJsonPath('errors.motDePasseActuel.0', 'Le mot de passe actuel est incorrect.');
    }
}
