<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M2 : categories de chambres.
 */
class CategorieChambreTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');
    }

    public function test_le_gerant_cree_modifie_et_liste_les_categories(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);

        $id = $this->postJson('/api/categories', ['designation' => '  VIP  '], $entetes)
            ->assertCreated()
            ->assertJsonPath('designation', 'VIP')
            ->assertJsonPath('nombreChambres', 0)
            ->json('idCategorieChambre');

        $this->nouvelleRequete();
        $this->putJson("/api/categories/{$id}", ['designation' => 'Suite VIP'], $entetes)
            ->assertOk()
            ->assertJsonPath('designation', 'Suite VIP');

        $this->nouvelleRequete();
        $this->postJson('/api/categories', ['designation' => 'Standard'], $entetes)->assertCreated();

        $this->nouvelleRequete();
        $this->getJson('/api/categories', $entetes)
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.designation', 'Standard')
            ->assertJsonPath('1.designation', 'Suite VIP');
    }

    public function test_deux_categories_ne_peuvent_pas_avoir_le_meme_nom(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);
        $this->postJson('/api/categories', ['designation' => 'VIP'], $entetes)->assertCreated();

        $this->nouvelleRequete();
        $this->postJson('/api/categories', ['designation' => 'VIP'], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.designation.0', 'Cette catégorie existe déjà.');
    }

    public function test_le_meme_nom_de_categorie_est_permis_dans_deux_hotels(): void
    {
        $this->postJson('/api/categories', ['designation' => 'VIP'], $this->entetesConnecte($this->gerant))->assertCreated();

        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');
        $this->nouvelleRequete();
        $this->postJson('/api/categories', ['designation' => 'VIP'], $this->entetesConnecte($gerantB))->assertCreated();

        // Et chaque hotel ne voit que les siennes.
        $this->nouvelleRequete();
        $this->getJson('/api/categories', $this->entetesConnecte($gerantB))->assertOk()->assertJsonCount(1);
    }

    public function test_une_categorie_utilisee_par_des_chambres_ne_peut_pas_etre_supprimee(): void
    {
        $this->gerant->societe->run(function () {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            Chambre::create(['numeroChambre' => '101', 'prix' => 15000, 'idCategorieChambre' => $categorie->idCategorieChambre]);
            CategorieChambre::create(['designation' => 'Vide']);
        });
        $entetes = $this->entetesConnecte($this->gerant);

        $this->deleteJson('/api/categories/1', [], $entetes)
            ->assertConflict()
            ->assertJsonPath('message', 'Impossible de supprimer « Standard » : 1 chambre(s) utilisent cette catégorie.');

        $this->nouvelleRequete();
        $this->deleteJson('/api/categories/2', [], $entetes)->assertOk();

        $this->gerant->societe->run(fn () => $this->assertSame(['Standard'], CategorieChambre::pluck('designation')->all()));
    }

    public function test_receptionniste_et_comptable_lisent_mais_ne_modifient_pas_les_categories(): void
    {
        foreach ([RoleUtilisateur::RECEPTIONNISTE, RoleUtilisateur::COMPTABLE] as $role) {
            $utilisateur = $this->ajouterUtilisateur($this->gerant, strtolower($role->value), $role);
            $entetes = $this->entetesConnecte($utilisateur);

            $this->nouvelleRequete();
            $this->getJson('/api/categories', $entetes)->assertOk();

            $this->nouvelleRequete();
            $this->postJson('/api/categories', ['designation' => 'VIP'], $entetes)
                ->assertForbidden()
                ->assertExactJson(['message' => 'Accès réservé : Gérant.']);
        }
    }

    public function test_une_categorie_d_un_autre_hotel_est_introuvable(): void
    {
        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');
        $gerantB->societe->run(fn () => CategorieChambre::create(['designation' => 'Categorie de B']));

        // L'hotel A n'a aucune categorie : l'identifiant 1 n'existe pas dans SA base.
        $this->putJson('/api/categories/1', ['designation' => 'Pirate'], $this->entetesConnecte($this->gerant))
            ->assertNotFound();

        $gerantB->societe->run(fn () => $this->assertSame('Categorie de B', CategorieChambre::find(1)->designation));
    }
}
