<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutSociete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConnexionTest extends TestCase
{
    use RefreshDatabase;

    public function test_connexion_reussie_renvoie_un_jeton_l_utilisateur_et_son_hotel(): void
    {
        $this->inscrireHotel('Hotel Soleil', 'gerant.soleil');

        $this->postJson('/api/connexion', ['login' => ' Gerant.Soleil ', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertOk()
            ->assertJsonStructure(['jeton', 'expiration', 'utilisateur', 'hotel'])
            ->assertJsonPath('utilisateur.login', 'gerant.soleil')
            ->assertJsonPath('hotel.designation', 'Hotel Soleil')
            ->assertJsonMissingPath('utilisateur.motDePasse');
    }

    public function test_mauvais_mot_de_passe_et_login_inconnu_donnent_le_meme_message(): void
    {
        $this->inscrireHotel();
        $message = 'Identifiant ou mot de passe incorrect.';

        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => 'Mauvais123'])
            ->assertUnprocessable()->assertJsonPath('errors.login.0', $message);

        $this->postJson('/api/connexion', ['login' => 'inconnu', 'motDePasse' => 'Mauvais123'])
            ->assertUnprocessable()->assertJsonPath('errors.login.0', $message);
    }

    public function test_un_compte_desactive_ne_peut_pas_se_connecter(): void
    {
        $gerant = $this->inscrireHotel();
        $this->ajouterUtilisateur($gerant, 'ancien.employe', RoleUtilisateur::RECEPTIONNISTE, actif: false);

        $this->postJson('/api/connexion', ['login' => 'ancien.employe', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertForbidden()
            ->assertJsonPath('message', 'Ce compte est désactivé. Contactez le gérant de votre hôtel.');
    }

    public function test_un_hotel_suspendu_ne_peut_ni_se_connecter_ni_utiliser_un_jeton_existant(): void
    {
        $gerant = $this->inscrireHotel();
        $entetes = $this->entetesConnecte($gerant);
        $gerant->societe->update(['statut' => StatutSociete::SUSPENDUE]);

        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertForbidden();

        $this->getJson('/api/moi', $entetes)->assertForbidden();
    }

    public function test_la_deconnexion_revoque_le_jeton(): void
    {
        $entetes = $this->entetesConnecte($this->inscrireHotel());

        $this->getJson('/api/moi', $entetes)->assertOk();

        $this->nouvelleRequete();
        $this->postJson('/api/deconnexion', [], $entetes)->assertOk();

        $this->nouvelleRequete();
        $this->getJson('/api/moi', $entetes)
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Vous n\'êtes pas connecté ou votre session a expiré.');
    }

    public function test_un_jeton_expire_est_refuse(): void
    {
        $entetes = $this->entetesConnecte($this->inscrireHotel());

        $this->travel((int) config('sanctum.expiration') + 1)->minutes();

        $this->getJson('/api/moi', $entetes)->assertUnauthorized();
    }

    public function test_les_essais_de_mot_de_passe_en_serie_sont_bloques(): void
    {
        $this->inscrireHotel();

        for ($essai = 1; $essai <= 5; $essai++) {
            $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => 'Mauvais123'])->assertUnprocessable();
        }

        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertTooManyRequests()
            ->assertJsonPath('message', fn (string $message) => str_starts_with($message, 'Trop de tentatives.'));
    }
}
