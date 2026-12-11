<?php

namespace Tests\Feature;

use App\Enums\EtatChambre;
use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M2 : chambres et leur etat.
 */
class ChambreTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private int $idStandard;

    private int $idVip;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');

        $this->gerant->societe->run(function () {
            $this->idStandard = CategorieChambre::create(['designation' => 'Standard'])->idCategorieChambre;
            $this->idVip = CategorieChambre::create(['designation' => 'VIP'])->idCategorieChambre;
        });
    }

    private function donnees(array $surcharge = []): array
    {
        return [
            'numeroChambre' => '101',
            'idCategorieChambre' => $this->idStandard,
            'nombreLits' => 2,
            'capacite' => 3,
            'climatisation' => true,
            'television' => true,
            'ventile' => false,
            'prix' => 20000,
            ...$surcharge,
        ];
    }

    private function creerChambre(array $surcharge = []): Chambre
    {
        return $this->gerant->societe->run(fn () => Chambre::create($this->donnees($surcharge)));
    }

    public function test_le_gerant_cree_une_chambre_libre_par_defaut(): void
    {
        $this->postJson('/api/chambres', $this->donnees(['numeroChambre' => ' 101 ']), $this->entetesConnecte($this->gerant))
            ->assertCreated()
            ->assertJsonPath('numeroChambre', '101')
            ->assertJsonPath('etat', 'LIBRE')
            ->assertJsonPath('etatLibelle', 'Libre')
            ->assertJsonPath('prix', 20000)
            ->assertJsonPath('climatisation', true)
            ->assertJsonPath('categorie.designation', 'Standard');
    }

    public function test_une_nouvelle_chambre_peut_etre_en_maintenance_mais_pas_occupee(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);

        $this->postJson('/api/chambres', $this->donnees(['etat' => 'EN_MAINTENANCE']), $entetes)
            ->assertCreated()
            ->assertJsonPath('etat', 'EN_MAINTENANCE');

        $this->nouvelleRequete();
        $this->postJson('/api/chambres', $this->donnees(['numeroChambre' => '102', 'etat' => 'OCCUPEE']), $entetes)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['etat']);
    }

    public function test_les_donnees_de_la_chambre_sont_validees(): void
    {
        $this->postJson('/api/chambres', $this->donnees([
            'numeroChambre' => '',
            'idCategorieChambre' => 999,
            'nombreLits' => 0,
            'capacite' => 50,
            'prix' => -1,
            'television' => 'peut-etre',
        ]), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['numeroChambre', 'idCategorieChambre', 'nombreLits', 'capacite', 'prix', 'television']);
    }

    public function test_deux_chambres_ne_peuvent_pas_avoir_le_meme_numero(): void
    {
        $this->creerChambre();

        $this->postJson('/api/chambres', $this->donnees(), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonPath('errors.numeroChambre.0', 'Ce numéro de chambre existe déjà.');
    }

    public function test_le_gerant_modifie_une_chambre_sans_toucher_a_son_etat(): void
    {
        $chambre = $this->creerChambre();
        $entetes = $this->entetesConnecte($this->gerant);

        // Garder son propre numero n'est pas un doublon.
        $this->putJson("/api/chambres/{$chambre->idChambre}", $this->donnees(['prix' => 25000, 'idCategorieChambre' => $this->idVip]), $entetes)
            ->assertOk()
            ->assertJsonPath('prix', 25000)
            ->assertJsonPath('categorie.designation', 'VIP');

        $this->nouvelleRequete();
        $this->putJson("/api/chambres/{$chambre->idChambre}", $this->donnees(['etat' => 'EN_MAINTENANCE']), $entetes)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['etat']);
    }

    public function test_la_liste_est_triee_et_filtrable(): void
    {
        $this->creerChambre(['numeroChambre' => '10']);
        $this->creerChambre(['numeroChambre' => '2', 'idCategorieChambre' => $this->idVip]);
        $this->creerChambre(['numeroChambre' => '101', 'etat' => EtatChambre::A_NETTOYER]);
        $entetes = $this->entetesConnecte($this->gerant);

        $this->getJson('/api/chambres', $entetes)
            ->assertOk()
            ->assertJsonPath('*.numeroChambre', ['2', '10', '101']);

        $this->nouvelleRequete();
        $this->getJson("/api/chambres?idCategorieChambre={$this->idVip}", $entetes)->assertJsonPath('*.numeroChambre', ['2']);

        $this->nouvelleRequete();
        $this->getJson('/api/chambres?etat=A_NETTOYER', $entetes)->assertJsonPath('*.numeroChambre', ['101']);
    }

    public function test_le_receptionniste_change_l_etat_mais_ne_modifie_pas_la_chambre(): void
    {
        $chambre = $this->creerChambre(['etat' => EtatChambre::A_NETTOYER]);
        $receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        $entetes = $this->entetesConnecte($receptionniste);

        $this->patchJson("/api/chambres/{$chambre->idChambre}/etat", ['etat' => 'LIBRE'], $entetes)
            ->assertOk()
            ->assertJsonPath('etat', 'LIBRE');

        $this->nouvelleRequete();
        $this->getJson('/api/chambres', $entetes)->assertOk()->assertJsonCount(1);

        foreach (['post' => '/api/chambres', 'put' => "/api/chambres/{$chambre->idChambre}", 'delete' => "/api/chambres/{$chambre->idChambre}"] as $methode => $url) {
            $this->nouvelleRequete();
            $this->json($methode, $url, $this->donnees(['numeroChambre' => '999']), $entetes)->assertForbidden();
        }
    }

    public function test_le_comptable_ne_change_pas_l_etat(): void
    {
        $chambre = $this->creerChambre();
        $comptable = $this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE);

        $this->patchJson("/api/chambres/{$chambre->idChambre}/etat", ['etat' => 'EN_MAINTENANCE'], $this->entetesConnecte($comptable))
            ->assertForbidden()
            ->assertExactJson(['message' => 'Accès réservé : Gérant, Réceptionniste.']);
    }

    public function test_l_etat_occupee_ne_se_pose_ni_ne_se_retire_a_la_main(): void
    {
        $libre = $this->creerChambre();
        $occupee = $this->creerChambre(['numeroChambre' => '102', 'etat' => EtatChambre::OCCUPEE]);
        $entetes = $this->entetesConnecte($this->gerant);

        $this->patchJson("/api/chambres/{$libre->idChambre}/etat", ['etat' => 'OCCUPEE'], $entetes)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['etat']);

        $this->nouvelleRequete();
        $this->patchJson("/api/chambres/{$occupee->idChambre}/etat", ['etat' => 'LIBRE'], $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.etat.0', 'Cette chambre est occupée : elle sera libérée au départ du client.');
    }

    public function test_suppression_d_une_chambre(): void
    {
        $sansHistorique = $this->creerChambre();
        $occupee = $this->creerChambre(['numeroChambre' => '102', 'etat' => EtatChambre::OCCUPEE]);
        $avecReservation = $this->creerChambre(['numeroChambre' => '103']);

        $this->gerant->societe->run(function () use ($avecReservation) {
            $client = Client::create(['nomPrenom' => 'Awa Kaboré', 'typePiece' => 'CNIB', 'numeroPiece' => 'B123']);
            Reservation::create([
                'numeroReservation' => 'R-0001',
                'dateReservation' => now()->toDateString(),
                'dateArriveePrevue' => now()->addDay()->toDateString(),
                'dateDepartPrevue' => now()->addDays(3)->toDateString(),
                'nombreNuitees' => 2,
                'nombrePersonnes' => 1,
                'prixNuitee' => 20000,
                'montantTotal' => 40000,
                'idClient' => $client->idClient,
                'idChambre' => $avecReservation->idChambre,
            ]);
        });
        $entetes = $this->entetesConnecte($this->gerant);

        $this->deleteJson("/api/chambres/{$occupee->idChambre}", [], $entetes)
            ->assertConflict()
            ->assertJsonPath('message', 'Impossible de supprimer la chambre 102 : elle est occupée.');

        $this->nouvelleRequete();
        $this->deleteJson("/api/chambres/{$avecReservation->idChambre}", [], $entetes)->assertConflict();

        $this->nouvelleRequete();
        $this->deleteJson("/api/chambres/{$sansHistorique->idChambre}", [], $entetes)->assertOk();

        $this->gerant->societe->run(fn () => $this->assertSame(['102', '103'], Chambre::orderBy('numeroChambre')->pluck('numeroChambre')->all()));
    }

    public function test_les_chambres_d_un_autre_hotel_sont_invisibles(): void
    {
        $this->creerChambre();
        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');
        $entetesB = $this->entetesConnecte($gerantB);

        $this->getJson('/api/chambres', $entetesB)->assertOk()->assertJsonCount(0);

        $this->nouvelleRequete();
        $this->getJson('/api/chambres/1', $entetesB)->assertNotFound();

        $this->nouvelleRequete();
        $this->patchJson('/api/chambres/1/etat', ['etat' => 'EN_MAINTENANCE'], $entetesB)->assertNotFound();
    }
}
