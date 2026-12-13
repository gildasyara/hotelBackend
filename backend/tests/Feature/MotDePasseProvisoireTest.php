<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Http\Middleware\InitialiserHotel;
use App\Models\central\Administrateur;
use App\Models\central\Utilisateur;
use App\Support\MotDePasseProvisoire;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mot de passe provisoire : genere par l'administrateur pour un gerant bloque, ou fixe par le gerant
 * pour un employe. La personne doit choisir le sien avant d'utiliser le logiciel.
 */
class MotDePasseProvisoireTest extends TestCase
{
    use RefreshDatabase;

    private function entetesAdmin(): array
    {
        $this->nouvelleRequete();
        $admin = Administrateur::create(['nomPrenom' => 'Admin Plateforme', 'login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE]);

        return ['Authorization' => 'Bearer '.$admin->createToken('test')->plainTextToken];
    }

    /** Jeton d'un utilisateur d'hotel, pour une requete sans memoire de la precedente. */
    private function entetesGerant(Utilisateur $utilisateur): array
    {
        $this->nouvelleRequete();

        return $this->entetesConnecte($utilisateur);
    }

    /** Connexion par l'API, comme dans l'application : renvoie les en-tetes avec le jeton obtenu. */
    private function connecter(string $login, string $motDePasse): array
    {
        $this->nouvelleRequete();
        $jeton = $this->postJson('/api/connexion', ['login' => $login, 'motDePasse' => $motDePasse])->assertOk()->json('jeton');
        $this->nouvelleRequete();

        return ['Authorization' => 'Bearer '.$jeton];
    }

    public function test_le_mot_de_passe_genere_respecte_les_regles(): void
    {
        $deja = [];
        for ($i = 0; $i < 50; $i++) {
            $motDePasse = MotDePasseProvisoire::generer();
            $this->assertMatchesRegularExpression('/^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z2-9]{10}$/', $motDePasse);
            $this->assertDoesNotMatchRegularExpression('/[01lIO]/', $motDePasse);
            $deja[] = $motDePasse;
        }
        $this->assertCount(50, array_unique($deja));
    }

    public function test_l_administrateur_debloque_un_gerant_qui_a_oublie_son_mot_de_passe(): void
    {
        $gerant = $this->inscrireHotel();
        $ancienneSession = $this->connecter('gerant.test', self::MOT_DE_PASSE);

        $reponse = $this->postJson("/api/admin/hotels/{$gerant->idSociete}/utilisateurs/{$gerant->idUtilisateur}/reinitialiser-mot-de-passe",
            [], $this->entetesAdmin())
            ->assertOk()
            ->assertJsonPath('login', 'gerant.test');
        $provisoire = $reponse->json('motDePasseProvisoire');

        // Le mot de passe n'est conserve que chiffre ; l'ancien ne marche plus, l'ancienne session est fermee.
        $this->assertNotSame($provisoire, $gerant->fresh()->getAuthPassword());
        $this->assertTrue($gerant->fresh()->motDePasseProvisoire);
        $this->nouvelleRequete();
        $this->getJson('/api/moi', $ancienneSession)->assertUnauthorized();
        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])->assertStatus(422);

        // Connexion avec le provisoire : seul « Mon compte » est permis.
        $session = $this->connecter('gerant.test', $provisoire);
        $this->getJson('/api/moi', $session)->assertOk()->assertJsonPath('utilisateur.motDePasseProvisoire', true);
        $this->nouvelleRequete();
        $this->getJson('/api/chambres', $session)
            ->assertForbidden()
            ->assertJsonPath('message', InitialiserHotel::MESSAGE_MOT_DE_PASSE_PROVISOIRE);

        // Il choisit le sien : tout redevient accessible.
        $this->nouvelleRequete();
        $this->putJson('/api/moi/mot-de-passe', ['motDePasseActuel' => $provisoire, 'nouveauMotDePasse' => 'Personnel2026',
            'confirmationMotDePasse' => 'Personnel2026'], $session)->assertOk();
        $this->assertFalse($gerant->fresh()->motDePasseProvisoire);
        $this->nouvelleRequete();
        $this->getJson('/api/chambres', $session)->assertOk();
    }

    public function test_l_administrateur_ne_reinitialise_que_les_gerants_de_l_hotel(): void
    {
        $gerant = $this->inscrireHotel();
        $employe = $this->ajouterUtilisateur($gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        $autreHotel = $this->inscrireHotel('Autre Hotel', 'gerant.autre');
        $entetes = $this->entetesAdmin();

        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/utilisateurs/{$employe->idUtilisateur}/reinitialiser-mot-de-passe",
            [], $entetes)->assertStatus(422);
        // Un utilisateur doit appartenir a l'hotel indique dans l'adresse.
        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/utilisateurs/{$autreHotel->idUtilisateur}/reinitialiser-mot-de-passe",
            [], $entetes)->assertNotFound();
        $this->assertFalse($autreHotel->fresh()->motDePasseProvisoire);

        // Un gerant ne peut pas utiliser cette route.
        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/utilisateurs/{$gerant->idUtilisateur}/reinitialiser-mot-de-passe",
            [], $this->entetesGerant($gerant))->assertForbidden();
    }

    public function test_la_fiche_de_l_hotel_indique_les_mots_de_passe_provisoires(): void
    {
        $gerant = $this->inscrireHotel();
        $gerant->update(['motDePasseProvisoire' => true]);

        $this->getJson("/api/admin/hotels/{$gerant->idSociete}", $this->entetesAdmin())
            ->assertOk()
            ->assertJsonPath('utilisateurs.0.idUtilisateur', $gerant->idUtilisateur)
            ->assertJsonPath('utilisateurs.0.role', 'GERANT')
            ->assertJsonPath('utilisateurs.0.motDePasseProvisoire', true);
    }

    public function test_un_mot_de_passe_fixe_par_le_gerant_est_provisoire(): void
    {
        $gerant = $this->inscrireHotel();

        // Nouveau compte : provisoire.
        $this->postJson('/api/utilisateurs', ['nomPrenom' => 'Awa Traore', 'login' => 'awa', 'role' => 'RECEPTIONNISTE',
            'motDePasse' => 'Depart2026', 'confirmationMotDePasse' => 'Depart2026'], $this->entetesGerant($gerant))
            ->assertCreated()
            ->assertJsonPath('motDePasseProvisoire', true);
        $session = $this->connecter('awa', 'Depart2026');
        $this->getJson('/api/clients', $session)->assertForbidden();

        // Reinitialise par le gerant : provisoire de nouveau.
        $awa = Utilisateur::query()->where('login', 'awa')->sole();
        $awa->update(['motDePasseProvisoire' => false]);
        $this->putJson("/api/utilisateurs/{$awa->idUtilisateur}", ['nomPrenom' => 'Awa Traore', 'login' => 'awa',
            'role' => 'RECEPTIONNISTE', 'motDePasse' => 'Autre2026', 'confirmationMotDePasse' => 'Autre2026'],
            $this->entetesGerant($gerant))->assertOk();
        $this->assertTrue($awa->fresh()->motDePasseProvisoire);

        // Le gerant qui change son propre mot de passe dans cet ecran : c'est son choix, pas provisoire.
        $this->putJson("/api/utilisateurs/{$gerant->idUtilisateur}", ['nomPrenom' => $gerant->nomPrenom, 'login' => 'gerant.test',
            'role' => 'GERANT', 'motDePasse' => 'Gerant2026', 'confirmationMotDePasse' => 'Gerant2026'],
            $this->entetesGerant($gerant))->assertOk();
        $this->assertFalse($gerant->fresh()->motDePasseProvisoire);
    }

    public function test_l_inscription_ne_donne_pas_de_mot_de_passe_provisoire(): void
    {
        $gerant = $this->inscrireHotel();

        $this->assertFalse($gerant->fresh()->motDePasseProvisoire);
        $this->getJson('/api/chambres', $this->entetesGerant($gerant))->assertOk();
    }
}
