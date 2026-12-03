<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Societe;
use App\Models\central\Utilisateur;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InscriptionTest extends TestCase
{
    use RefreshDatabase;

    private function donnees(array $surcharge = []): array
    {
        return array_replace_recursive([
            'hotel' => [
                'designation' => 'Hôtel Les Palmiers',
                'telephone' => '+226 70 00 00 00',
                'email' => 'contact@palmiers.bf',
                'adresse' => 'Ouagadougou',
            ],
            'gerant' => [
                'nomPrenom' => 'Awa Traoré',
                'login' => 'awa.traore',
                'motDePasse' => self::MOT_DE_PASSE,
                'confirmationMotDePasse' => self::MOT_DE_PASSE,
            ],
        ], $surcharge);
    }

    public function test_l_inscription_cree_l_hotel_sa_base_et_son_gerant_puis_le_connecte(): void
    {
        $reponse = $this->postJson('/api/inscription', $this->donnees())
            ->assertCreated()
            ->assertJsonStructure(['jeton', 'expiration', 'utilisateur' => ['idUtilisateur', 'login', 'role'], 'hotel' => ['idSociete', 'designation']])
            ->assertJsonPath('utilisateur.role', 'GERANT')
            ->assertJsonPath('hotel.designation', 'Hôtel Les Palmiers')
            ->assertJsonMissingPath('hotel.nomBase');

        $societe = Societe::sole();
        $this->assertSame('test_hotel_'.$societe->idSociete, $societe->nomBase);
        $this->assertFileExists(database_path($societe->nomBase));
        $societe->run(fn () => $this->assertTrue(Schema::hasTable('chambre'), 'La base de l\'hotel doit etre migree'));

        $gerant = Utilisateur::sole();
        $this->assertSame(RoleUtilisateur::GERANT, $gerant->role);
        $this->assertTrue($gerant->actif);

        // Le jeton renvoye est utilisable immediatement.
        $this->nouvelleRequete();
        $this->getJson('/api/moi', ['Authorization' => 'Bearer '.$reponse->json('jeton')])
            ->assertOk()
            ->assertJsonPath('utilisateur.login', 'awa.traore');
    }

    public function test_le_login_est_enregistre_en_minuscules_sans_espaces(): void
    {
        $this->postJson('/api/inscription', $this->donnees(['gerant' => ['login' => '  Awa.TRAORE ']]))
            ->assertCreated()
            ->assertJsonPath('utilisateur.login', 'awa.traore');
    }

    public function test_les_champs_obligatoires_sont_controles_en_francais(): void
    {
        $this->postJson('/api/inscription', [])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Les données saisies sont invalides.')
            ->assertJsonValidationErrors(['hotel', 'gerant'])
            ->assertJsonPath('errors.hotel.0', 'Le champ hotel est obligatoire.');

        $erreurs = $this->postJson('/api/inscription', $this->donnees(['hotel' => ['designation' => '']]))
            ->assertUnprocessable()
            ->json('errors');
        $this->assertSame('Le champ nom de l\'hôtel est obligatoire.', $erreurs['hotel.designation'][0]);

        $this->assertSame(0, Societe::count());
    }

    public function test_le_mot_de_passe_doit_etre_robuste_et_confirme(): void
    {
        $this->postJson('/api/inscription', $this->donnees(['gerant' => [
            'motDePasse' => 'court',
            'confirmationMotDePasse' => 'different',
        ]]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['gerant.motDePasse', 'gerant.confirmationMotDePasse']);
    }

    public function test_un_login_deja_utilise_par_un_autre_hotel_est_refuse(): void
    {
        $this->inscrireHotel('Autre Hotel', 'awa.traore');

        $erreurs = $this->postJson('/api/inscription', $this->donnees())
            ->assertUnprocessable()
            ->json('errors');
        $this->assertSame('Cet identifiant est déjà utilisé. Choisissez-en un autre.', $erreurs['gerant.login'][0]);

        $this->assertSame(1, Societe::count());
    }

    public function test_une_inscription_qui_echoue_ne_laisse_ni_hotel_ni_base(): void
    {
        $this->inscrireHotel('Premier', 'deja.pris');
        $basesAvant = glob(database_path('test_hotel_*'));

        try {
            // Contourne la validation : le login en double fait echouer la creation du gerant,
            // APRES la creation de la societe et de sa base.
            $this->inscrireHotel('Second', 'deja.pris');
            $this->fail('Une exception etait attendue');
        } catch (QueryException) {
            // attendu
        }

        $this->assertSame(['Premier'], Societe::pluck('designation')->all(), 'La societe du second hotel doit etre supprimee');
        $this->assertEquals($basesAvant, glob(database_path('test_hotel_*')), 'La base du second hotel doit etre supprimee');
    }

    public function test_une_ancienne_base_portant_le_meme_nom_n_est_ni_reutilisee_ni_effacee(): void
    {
        // Base orpheline laissee par une ancienne installation (ex. apres une remise a zero de la base centrale).
        file_put_contents(database_path('test_hotel_1'), 'ANCIENNES DONNEES');

        $gerant = $this->inscrireHotel();

        $this->assertSame('test_hotel_1_2', $gerant->societe->nomBase);
        $this->assertSame('ANCIENNES DONNEES', file_get_contents(database_path('test_hotel_1')));
    }
}
