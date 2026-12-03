<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UtilisateurTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');
    }

    private function donnees(array $surcharge = []): array
    {
        return [
            'nomPrenom' => 'Moussa Ouédraogo',
            'login' => 'moussa',
            'role' => 'RECEPTIONNISTE',
            'motDePasse' => self::MOT_DE_PASSE,
            'confirmationMotDePasse' => self::MOT_DE_PASSE,
            ...$surcharge,
        ];
    }

    public function test_seul_le_gerant_gere_les_utilisateurs(): void
    {
        config(['app.debug' => true]); // comme en developpement : aucune trace ne doit apparaitre

        foreach ([RoleUtilisateur::RECEPTIONNISTE, RoleUtilisateur::COMPTABLE] as $role) {
            $utilisateur = $this->ajouterUtilisateur($this->gerant, strtolower($role->value), $role);

            $this->nouvelleRequete();
            $this->getJson('/api/utilisateurs', $this->entetesConnecte($utilisateur))
                ->assertForbidden()
                ->assertExactJson(['message' => 'Accès réservé : Gérant.']);
        }
    }

    public function test_le_gerant_cree_un_utilisateur_dans_son_hotel(): void
    {
        $this->postJson('/api/utilisateurs', $this->donnees(), $this->entetesConnecte($this->gerant))
            ->assertCreated()
            ->assertJsonPath('login', 'moussa')
            ->assertJsonPath('role', 'RECEPTIONNISTE')
            ->assertJsonPath('roleLibelle', 'Réceptionniste')
            ->assertJsonPath('actif', true)
            ->assertJsonMissingPath('motDePasse');

        $this->assertSame($this->gerant->idSociete, Utilisateur::where('login', 'moussa')->value('idSociete'));

        // Le nouvel utilisateur peut se connecter.
        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'moussa', 'motDePasse' => self::MOT_DE_PASSE])->assertOk();
    }

    public function test_un_role_inconnu_est_refuse(): void
    {
        $this->postJson('/api/utilisateurs', $this->donnees(['role' => 'DIRECTEUR']), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);
    }

    public function test_un_gerant_ne_voit_ni_ne_modifie_les_utilisateurs_d_un_autre_hotel(): void
    {
        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');
        $employeB = $this->ajouterUtilisateur($gerantB, 'employe.b', RoleUtilisateur::RECEPTIONNISTE);
        $entetes = $this->entetesConnecte($this->gerant);

        $this->getJson('/api/utilisateurs', $entetes)
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.login', 'gerant.a');

        $this->nouvelleRequete();
        $this->getJson("/api/utilisateurs/{$employeB->idUtilisateur}", $entetes)->assertNotFound();

        $this->nouvelleRequete();
        $this->putJson("/api/utilisateurs/{$employeB->idUtilisateur}", $this->donnees(['login' => 'pirate', 'actif' => false]), $entetes)
            ->assertNotFound();

        $this->assertTrue($employeB->fresh()->actif);
    }

    public function test_desactiver_un_utilisateur_ferme_ses_sessions(): void
    {
        $employe = $this->ajouterUtilisateur($this->gerant, 'moussa', RoleUtilisateur::RECEPTIONNISTE);
        $entetesEmploye = $this->entetesConnecte($employe);

        $this->putJson("/api/utilisateurs/{$employe->idUtilisateur}", [
            'nomPrenom' => $employe->nomPrenom, 'login' => 'moussa', 'role' => 'RECEPTIONNISTE', 'actif' => false,
        ], $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('actif', false);

        $this->nouvelleRequete();
        $this->getJson('/api/moi', $entetesEmploye)->assertUnauthorized();
    }

    public function test_le_gerant_peut_reinitialiser_un_mot_de_passe(): void
    {
        $employe = $this->ajouterUtilisateur($this->gerant, 'moussa', RoleUtilisateur::RECEPTIONNISTE);

        $this->putJson("/api/utilisateurs/{$employe->idUtilisateur}", [
            'nomPrenom' => $employe->nomPrenom, 'login' => 'moussa', 'role' => 'RECEPTIONNISTE',
            'motDePasse' => 'Nouveau2026', 'confirmationMotDePasse' => 'Nouveau2026',
        ], $this->entetesConnecte($this->gerant))->assertOk();

        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'moussa', 'motDePasse' => 'Nouveau2026'])->assertOk();
    }

    public function test_le_gerant_ne_peut_ni_se_desactiver_ni_changer_son_propre_role(): void
    {
        $url = "/api/utilisateurs/{$this->gerant->idUtilisateur}";
        $entetes = $this->entetesConnecte($this->gerant);
        $base = ['nomPrenom' => $this->gerant->nomPrenom, 'login' => 'gerant.a'];

        $this->putJson($url, [...$base, 'role' => 'GERANT', 'actif' => false], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.actif.0', 'Vous ne pouvez pas désactiver votre propre compte.');

        $this->nouvelleRequete();
        $this->putJson($url, [...$base, 'role' => 'COMPTABLE'], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.role.0', 'Vous ne pouvez pas modifier votre propre rôle.');
    }

    public function test_l_hotel_garde_toujours_au_moins_un_gerant_actif(): void
    {
        $secondGerant = $this->ajouterUtilisateur($this->gerant, 'gerant.bis', RoleUtilisateur::GERANT);
        $entetesSecond = $this->entetesConnecte($secondGerant);
        $base = ['nomPrenom' => $this->gerant->nomPrenom, 'login' => 'gerant.a'];

        // Avec deux gerants, le second peut retrograder le premier...
        $this->putJson("/api/utilisateurs/{$this->gerant->idUtilisateur}", [...$base, 'role' => 'COMPTABLE'], $entetesSecond)
            ->assertOk();

        // ... mais le premier (devenu comptable) ne peut plus rien gerer, et le second reste le dernier gerant.
        $this->assertSame(1, Utilisateur::where('role', 'GERANT')->where('actif', true)->count());
    }
}
