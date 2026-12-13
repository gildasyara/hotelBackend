<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Administrateur;
use App\Models\central\Formule;
use App\Models\central\PaiementAbonnement;
use App\Models\central\Utilisateur;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Formules reglees par l'administrateur : prix et limites, sans ecrasement par l'installateur.
 */
class FormuleTest extends TestCase
{
    use RefreshDatabase;

    private function entetes(Utilisateur|Administrateur $compte): array
    {
        $this->nouvelleRequete();

        return ['Authorization' => 'Bearer '.$compte->createToken('test')->plainTextToken];
    }

    private function administrateur(): Administrateur
    {
        return Administrateur::create(['nomPrenom' => 'Admin Plateforme', 'login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE]);
    }

    private function formule(string $designation): Formule
    {
        return Formule::query()->where('designation', $designation)->sole();
    }

    public function test_l_administrateur_liste_les_formules_avec_le_nombre_d_hotels(): void
    {
        $this->inscrireHotel(); // essai en formule Standard

        $this->getJson('/api/admin/formules', $this->entetes($this->administrateur()))
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonPath('0.designation', 'Basique')
            ->assertJsonPath('0.nombreHotels', 0)
            ->assertJsonPath('1.designation', 'Standard')
            ->assertJsonPath('1.nombreHotels', 1)
            ->assertJsonPath('2.nombreChambresMax', null);
    }

    public function test_le_nouveau_prix_vaut_pour_les_paiements_suivants_seulement(): void
    {
        $gerant = $this->inscrireHotel();
        $admin = $this->administrateur();
        $standard = $this->formule('Standard');

        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/paiements", ['idFormule' => $standard->idFormule, 'nombreMois' => 1,
            'modePaiement' => 'ESPECES'], $this->entetes($admin))->assertCreated();

        $this->putJson("/api/admin/formules/{$standard->idFormule}", ['prixMensuel' => 40000, 'nombreChambresMax' => 60,
            'nombreUtilisateursMax' => 6], $this->entetes($admin))
            ->assertOk()
            ->assertJsonPath('prixMensuel', 40000)
            ->assertJsonPath('nombreChambresMax', 60)
            ->assertJsonPath('nombreUtilisateursMax', 6)
            ->assertJsonPath('hotelsAuDessus', []);

        // Le paiement deja enregistre garde son montant ; le suivant prend le nouveau prix.
        $this->assertEquals(35000, PaiementAbonnement::query()->sole()->montant);
        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/paiements", ['idFormule' => $standard->idFormule, 'nombreMois' => 2,
            'modePaiement' => 'ESPECES'], $this->entetes($admin))->assertCreated();
        $this->assertEquals(80000, PaiementAbonnement::query()->latest('idPaiementAbonnement')->first()->montant);

        // Le hotel voit les nouvelles limites.
        $this->getJson('/api/moi', $this->entetes($gerant))
            ->assertOk()
            ->assertJsonPath('abonnement.formule.nombreChambresMax', 60);
    }

    public function test_une_limite_abaissee_signale_les_hotels_qui_la_depassent(): void
    {
        $gerant = $this->inscrireHotel();
        $this->ajouterUtilisateur($gerant, 'recep.un', RoleUtilisateur::RECEPTIONNISTE);
        $this->ajouterUtilisateur($gerant, 'recep.deux', RoleUtilisateur::RECEPTIONNISTE);
        $admin = $this->administrateur();
        $standard = $this->formule('Standard');

        $this->putJson("/api/admin/formules/{$standard->idFormule}", ['prixMensuel' => 35000, 'nombreChambresMax' => null,
            'nombreUtilisateursMax' => 2], $this->entetes($admin))
            ->assertOk()
            ->assertJsonPath('nombreChambresMax', null)
            ->assertJsonCount(1, 'hotelsAuDessus')
            ->assertJsonPath('hotelsAuDessus.0.designation', 'Hotel Test')
            ->assertJsonPath('hotelsAuDessus.0.utilisateurs', 3);

        // Rien n'est retire, mais l'hotel ne peut plus ajouter d'utilisateur.
        $this->assertSame(3, $gerant->societe->utilisateurs()->where('actif', true)->count());
        $this->postJson('/api/utilisateurs', ['nomPrenom' => 'Recep Trois', 'login' => 'recep.trois', 'role' => 'RECEPTIONNISTE',
            'actif' => true, 'motDePasse' => 'Secret2026', 'confirmationMotDePasse' => 'Secret2026'], $this->entetes($gerant))
            ->assertStatus(409);
    }

    public function test_les_valeurs_sont_validees_et_le_nom_ne_change_pas(): void
    {
        $admin = $this->administrateur();
        $basique = $this->formule('Basique');

        $this->putJson("/api/admin/formules/{$basique->idFormule}", ['prixMensuel' => -1, 'nombreUtilisateursMax' => 0],
            $this->entetes($admin))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['prixMensuel', 'nombreChambresMax', 'nombreUtilisateursMax']);

        $this->putJson("/api/admin/formules/{$basique->idFormule}", ['designation' => 'Autre', 'prixMensuel' => 20000,
            'nombreChambresMax' => 20, 'nombreUtilisateursMax' => 3], $this->entetes($admin))->assertOk();
        $this->assertSame('Basique', $basique->fresh()->designation);

        $this->putJson('/api/admin/formules/999', ['prixMensuel' => 1, 'nombreChambresMax' => 1, 'nombreUtilisateursMax' => 1],
            $this->entetes($admin))->assertNotFound();
    }

    public function test_seul_l_administrateur_regle_les_formules(): void
    {
        $gerant = $this->inscrireHotel();
        $standard = $this->formule('Standard');

        $this->putJson("/api/admin/formules/{$standard->idFormule}", ['prixMensuel' => 1, 'nombreChambresMax' => 1,
            'nombreUtilisateursMax' => 1], $this->entetes($gerant))->assertForbidden();
        $this->assertEquals(35000, $standard->fresh()->prixMensuel);
    }

    public function test_l_installateur_n_ecrase_pas_les_reglages_de_l_administrateur(): void
    {
        $this->formule('Premium')->update(['prixMensuel' => 90000, 'nombreUtilisateursMax' => 25]);

        $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

        $premium = $this->formule('Premium');
        $this->assertEquals(90000, $premium->prixMensuel);
        $this->assertSame(25, $premium->nombreUtilisateursMax);
        $this->assertSame(3, Formule::query()->count());
    }
}
