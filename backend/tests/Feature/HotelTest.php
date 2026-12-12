<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * M2 : informations et logo de l'hotel.
 */
class HotelTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel La Paix', 'gerant.paix');
    }

    private function infos(array $surcharge = []): array
    {
        return [
            'designation' => 'Hôtel La Paix',
            'telephone' => '25 30 00 00',
            'email' => 'contact@lapaix.bf',
            'adresse' => 'Avenue Kwame Nkrumah, Ouagadougou',
            'entete' => "Hôtel La Paix\nOuagadougou - Burkina Faso",
            ...$surcharge,
        ];
    }

    public function test_tous_les_roles_lisent_les_informations_de_leur_hotel(): void
    {
        $receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);

        $this->getJson('/api/hotel', $this->entetesConnecte($receptionniste))
            ->assertOk()
            ->assertJsonPath('designation', 'Hotel La Paix')
            ->assertJsonPath('possedeLogo', false)
            ->assertJsonMissingPath('nomBase')
            ->assertJsonMissingPath('logo');
    }

    public function test_le_gerant_modifie_les_informations(): void
    {
        $this->putJson('/api/hotel', $this->infos(), $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('designation', 'Hôtel La Paix')
            ->assertJsonPath('entete', "Hôtel La Paix\nOuagadougou - Burkina Faso");

        $this->assertSame('contact@lapaix.bf', $this->gerant->societe->fresh()->email);
    }

    public function test_les_informations_sont_validees(): void
    {
        $this->putJson('/api/hotel', $this->infos(['designation' => '  ', 'email' => 'pas-un-email']), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['designation', 'email']);
    }

    public function test_seul_le_gerant_modifie_l_hotel_et_son_logo(): void
    {
        foreach ([RoleUtilisateur::RECEPTIONNISTE, RoleUtilisateur::COMPTABLE] as $role) {
            $utilisateur = $this->ajouterUtilisateur($this->gerant, strtolower($role->value), $role);
            $entetes = $this->entetesConnecte($utilisateur);

            $this->nouvelleRequete();
            $this->putJson('/api/hotel', $this->infos(), $entetes)->assertForbidden();

            $this->nouvelleRequete();
            $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->image('logo.png')], $entetes)->assertForbidden();
        }
    }

    public function test_le_gerant_envoie_remplace_et_supprime_le_logo(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);

        $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->image('logo.png', 200, 100)], $entetes)
            ->assertOk()
            ->assertJsonPath('possedeLogo', true);

        // Le fichier est range dans le dossier prive de l'hotel, pas dans la partie publique.
        $idSociete = $this->gerant->idSociete;
        $this->assertFileExists(base_path("storage/test_hotel_{$idSociete}/app/logo/logo.png"));

        $this->nouvelleRequete();
        $this->get('/api/hotel/logo', $entetes)->assertOk()->assertHeader('Content-Type', 'image/png');

        // Remplacement par un JPG : l'ancien fichier disparait.
        $this->nouvelleRequete();
        $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->image('logo.jpg')], $entetes)->assertOk();
        $this->assertFileDoesNotExist(base_path("storage/test_hotel_{$idSociete}/app/logo/logo.png"));
        $this->assertFileExists(base_path("storage/test_hotel_{$idSociete}/app/logo/logo.jpg"));

        $this->nouvelleRequete();
        $this->deleteJson('/api/hotel/logo', [], $entetes)->assertOk()->assertJsonPath('possedeLogo', false);
        $this->assertFileDoesNotExist(base_path("storage/test_hotel_{$idSociete}/app/logo/logo.jpg"));

        $this->nouvelleRequete();
        $this->getJson('/api/hotel/logo', $entetes)->assertNotFound();
    }

    public function test_le_logo_doit_etre_une_image_de_2_mo_maximum(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);

        $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.logo.0', 'Le logo doit être une image PNG, JPG ou WEBP.');

        $this->nouvelleRequete();
        $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->image('logo.png')->size(3000)], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.logo.0', 'Le logo ne doit pas dépasser 2 Mo.');
    }

    public function test_chaque_hotel_ne_voit_que_son_propre_logo(): void
    {
        $this->postJson('/api/hotel/logo', ['logo' => UploadedFile::fake()->image('logo.png')], $this->entetesConnecte($this->gerant))
            ->assertOk();

        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');

        $this->nouvelleRequete();
        $this->getJson('/api/hotel/logo', $this->entetesConnecte($gerantB))->assertNotFound();
    }
}
