<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Occupation;
use App\Models\hotel\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * M4 : reservations.
 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private Chambre $chambre;

    private Chambre $petiteChambre;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');

        $this->gerant->societe->run(function () {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            $this->chambre = $this->creerChambre($categorie, '201', capacite: 3, prix: 35000);
            $this->petiteChambre = $this->creerChambre($categorie, '102', capacite: 1, prix: 20000);
            $this->client = Client::create(['nomPrenom' => 'Awa Kaboré', 'typePiece' => 'CNIB', 'numeroPiece' => 'B1']);
        });
    }

    private function creerChambre(CategorieChambre $categorie, string $numero, int $capacite, float $prix): Chambre
    {
        return Chambre::create([
            'numeroChambre' => $numero, 'nombreLits' => 1, 'capacite' => $capacite,
            'climatisation' => true, 'television' => true, 'ventile' => false,
            'prix' => $prix, 'idCategorieChambre' => $categorie->idCategorieChambre,
        ]);
    }

    /** Date relative a aujourd'hui, au format de l'API. */
    private function jour(int $decalage): string
    {
        return Carbon::today()->addDays($decalage)->toDateString();
    }

    private function donnees(array $surcharge = []): array
    {
        return [
            'idClient' => $this->client->idClient,
            'idChambre' => $this->chambre->idChambre,
            'dateArriveePrevue' => $this->jour(10),
            'heureArriveePrevue' => '14:00',
            'dateDepartPrevue' => $this->jour(13),
            'heureDepartPrevue' => '',
            'nombrePersonnes' => 2,
            'prixNuitee' => null,
            'avancePayee' => 30000,
            'modePaiement' => 'ORANGE_MONEY',
            ...$surcharge,
        ];
    }

    private function reserver(array $surcharge = [], ?Utilisateur $utilisateur = null): TestResponse
    {
        $this->nouvelleRequete();

        return $this->postJson('/api/reservations', $this->donnees($surcharge), $this->entetesConnecte($utilisateur ?? $this->gerant));
    }

    public function test_le_receptionniste_enregistre_une_reservation_calculee(): void
    {
        $receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        $annee = Carbon::today()->year;

        $this->reserver([], $receptionniste)
            ->assertCreated()
            ->assertJsonPath('numeroReservation', "RES-{$annee}-00001")
            ->assertJsonPath('statut', 'EN_ATTENTE')
            ->assertJsonPath('statutLibelle', 'En attente')
            ->assertJsonPath('dateReservation', $this->jour(0))
            ->assertJsonPath('heureArriveePrevue', '14:00')
            ->assertJsonPath('heureDepartPrevue', null)
            ->assertJsonPath('nombreNuitees', 3)
            ->assertJsonPath('prixNuitee', 35000)      // prix de la chambre par defaut
            ->assertJsonPath('montantTotal', 105000)
            ->assertJsonPath('avancePayee', 30000)
            ->assertJsonPath('resteAPayer', 75000)
            ->assertJsonPath('modePaiementLibelle', 'Orange Money')
            ->assertJsonPath('modifiable', true)
            ->assertJsonPath('client.nomPrenom', 'Awa Kaboré')
            ->assertJsonPath('chambre.numeroChambre', '201');

        $this->reserver(['dateArriveePrevue' => $this->jour(20), 'dateDepartPrevue' => $this->jour(21)])
            ->assertCreated()
            ->assertJsonPath('numeroReservation', "RES-{$annee}-00002");
    }

    public function test_le_prix_peut_etre_remise_et_l_avance_est_facultative(): void
    {
        $this->reserver(['prixNuitee' => 30000, 'avancePayee' => 0, 'modePaiement' => 'ESPECES'])
            ->assertCreated()
            ->assertJsonPath('prixNuitee', 30000)
            ->assertJsonPath('montantTotal', 90000)
            ->assertJsonPath('resteAPayer', 90000)
            ->assertJsonPath('modePaiement', null)   // pas d'avance : pas de mode de paiement
            ->assertJsonPath('statut', 'EN_ATTENTE');
    }

    public function test_le_comptable_consulte_mais_ne_reserve_pas(): void
    {
        $comptable = $this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE);
        $id = $this->reserver()->json('idReservation');

        $this->reserver([], $comptable)->assertForbidden();

        $this->nouvelleRequete();
        $entetes = $this->entetesConnecte($comptable);
        $this->getJson('/api/reservations', $entetes)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/reservations/{$id}", $entetes)->assertOk();
        $this->patchJson("/api/reservations/{$id}/annuler", [], $entetes)->assertForbidden();
    }

    public function test_une_chambre_ne_peut_pas_etre_reservee_deux_fois_sur_les_memes_nuits(): void
    {
        $this->reserver()->assertCreated(); // J+10 -> J+13

        $this->reserver(['dateArriveePrevue' => $this->jour(12), 'dateDepartPrevue' => $this->jour(15)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idChambre'])
            ->assertJsonPath('errors.idChambre.0', fn (string $message) => str_contains($message, 'déjà réservée du'));

        // Arriver le jour ou l'autre client part est permis.
        $this->reserver(['dateArriveePrevue' => $this->jour(13), 'dateDepartPrevue' => $this->jour(14)])->assertCreated();
        $this->reserver(['dateArriveePrevue' => $this->jour(8), 'dateDepartPrevue' => $this->jour(10)])->assertCreated();
    }

    public function test_une_reservation_annulee_libere_la_chambre_et_reste_dans_l_historique(): void
    {
        $id = $this->reserver()->json('idReservation');

        $this->patchJson("/api/reservations/{$id}/annuler", [], $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('statut', 'ANNULEE')
            ->assertJsonPath('modifiable', false)
            ->assertJsonPath('avancePayee', 30000);

        $this->reserver()->assertCreated();

        $this->nouvelleRequete();
        $this->getJson('/api/reservations', $this->entetesConnecte($this->gerant))->assertJsonCount(2, 'data');
    }

    public function test_un_sejour_en_cours_bloque_la_chambre(): void
    {
        $this->gerant->societe->run(fn () => Occupation::create([
            'numeroOccupation' => 'OCC-1', 'dateArrivee' => $this->jour(-2), 'heureArrivee' => '12:00',
            'nombreNuitees' => 1, 'prixNuitee' => 35000, 'montantTotal' => 35000,
            'idClient' => $this->client->idClient, 'idChambre' => $this->chambre->idChambre,
        ]));

        // Sejour prevu jusqu'a hier, mais le client n'est pas parti : la chambre reste prise aujourd'hui.
        $this->reserver(['dateArriveePrevue' => $this->jour(0), 'dateDepartPrevue' => $this->jour(1)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.idChambre.0', fn (string $message) => str_contains($message, 'occupée'));

        $this->reserver(['dateArriveePrevue' => $this->jour(1), 'dateDepartPrevue' => $this->jour(2)])->assertCreated();
    }

    public function test_les_regles_de_saisie_sont_controlees(): void
    {
        $this->reserver(['nombrePersonnes' => 4])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nombrePersonnes.0', 'La chambre 201 accueille au plus 3 personne(s).');

        $this->reserver(['avancePayee' => 200000])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avancePayee']);

        $this->reserver(['modePaiement' => null])
            ->assertUnprocessable()
            ->assertJsonPath('errors.modePaiement.0', 'Indiquez le mode de paiement de l\'avance.');

        $this->reserver(['dateArriveePrevue' => $this->jour(-1)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.dateArriveePrevue.0', 'La date d\'arrivée ne peut pas être passée.');

        $this->reserver(['dateDepartPrevue' => $this->jour(10)])
            ->assertUnprocessable()
            ->assertJsonPath('errors.dateDepartPrevue.0', 'La date de départ doit être après la date d\'arrivée.');

        $this->reserver(['dateDepartPrevue' => $this->jour(400)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['dateDepartPrevue']);

        $this->reserver(['idClient' => 999, 'idChambre' => 999, 'heureArriveePrevue' => '25:00'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idClient', 'idChambre', 'heureArriveePrevue']);

        $this->gerant->societe->run(fn () => $this->assertSame(0, Reservation::count()));
    }

    public function test_modifier_une_reservation_recalcule_les_montants(): void
    {
        $id = $this->reserver()->json('idReservation');
        $entetes = $this->entetesConnecte($this->gerant);

        // Meme chambre, nuits qui chevauchent les siennes : la reservation ne se bloque pas elle-meme.
        $this->putJson("/api/reservations/{$id}", $this->donnees([
            'dateDepartPrevue' => $this->jour(15), 'avancePayee' => 175000, 'modePaiement' => 'ESPECES',
        ]), $entetes)
            ->assertOk()
            ->assertJsonPath('nombreNuitees', 5)
            ->assertJsonPath('montantTotal', 175000)
            ->assertJsonPath('resteAPayer', 0)
            ->assertJsonPath('numeroReservation', 'RES-'.Carbon::today()->year.'-00001');

        // Changer de chambre
        $this->nouvelleRequete();
        $this->putJson("/api/reservations/{$id}", $this->donnees([
            'idChambre' => $this->petiteChambre->idChambre, 'nombrePersonnes' => 1, 'avancePayee' => 0,
        ]), $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('chambre.numeroChambre', '102')
            ->assertJsonPath('prixNuitee', 20000)
            ->assertJsonPath('montantTotal', 60000);
    }

    public function test_une_arrivee_deja_passee_peut_etre_conservee_en_modification(): void
    {
        $id = $this->reserver()->json('idReservation');
        $this->gerant->societe->run(fn () => Reservation::whereKey($id)->update([
            'dateArriveePrevue' => $this->jour(-1), 'dateDepartPrevue' => $this->jour(2),
        ]));

        $entetes = $this->entetesConnecte($this->gerant);
        $this->putJson("/api/reservations/{$id}", $this->donnees([
            'dateArriveePrevue' => $this->jour(-1), 'dateDepartPrevue' => $this->jour(2), 'avancePayee' => 50000,
        ]), $entetes)->assertOk()->assertJsonPath('resteAPayer', 55000);

        $this->nouvelleRequete();
        $this->putJson("/api/reservations/{$id}", $this->donnees([
            'dateArriveePrevue' => $this->jour(-2), 'dateDepartPrevue' => $this->jour(2),
        ]), $this->entetesConnecte($this->gerant))->assertUnprocessable()->assertJsonValidationErrors(['dateArriveePrevue']);
    }

    public function test_le_cycle_de_vie_d_une_reservation(): void
    {
        $id = $this->reserver()->json('idReservation');
        $entetes = $this->entetesConnecte($this->gerant);

        $this->patchJson("/api/reservations/{$id}/confirmer", [], $entetes)
            ->assertOk()->assertJsonPath('statut', 'CONFIRMEE')->assertJsonPath('modifiable', true);
        $this->patchJson("/api/reservations/{$id}/confirmer", [], $entetes)->assertStatus(409);

        $this->patchJson("/api/reservations/{$id}/annuler", [], $entetes)->assertOk();
        $this->patchJson("/api/reservations/{$id}/annuler", [], $entetes)
            ->assertStatus(409)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'ne peut plus être annulée'));
        $this->putJson("/api/reservations/{$id}", $this->donnees(), $entetes)->assertStatus(409);
        $this->patchJson("/api/reservations/{$id}/confirmer", [], $entetes)->assertStatus(409);

        $this->getJson('/api/reservations/999', $entetes)->assertNotFound();
    }

    public function test_les_chambres_disponibles_tiennent_compte_des_dates_et_de_la_capacite(): void
    {
        $id = $this->reserver()->json('idReservation'); // 201 prise de J+10 a J+13
        $entetes = $this->entetesConnecte($this->gerant);
        $url = '/api/reservations/chambres-disponibles?dateArriveePrevue='.$this->jour(11).'&dateDepartPrevue='.$this->jour(12);

        $this->getJson($url, $entetes)->assertOk()->assertJsonPath('*.numeroChambre', ['102']);
        $this->getJson($url.'&nombrePersonnes=2', $entetes)->assertOk()->assertJsonCount(0);
        $this->getJson($url."&nombrePersonnes=2&idReservation={$id}", $entetes)->assertJsonPath('*.numeroChambre', ['201']);

        $url = '/api/reservations/chambres-disponibles?dateArriveePrevue='.$this->jour(13).'&dateDepartPrevue='.$this->jour(14);
        $this->getJson($url, $entetes)->assertJsonPath('*.numeroChambre', ['102', '201']);

        $this->getJson('/api/reservations/chambres-disponibles?dateArriveePrevue='.$this->jour(3).'&dateDepartPrevue='.$this->jour(3), $entetes)
            ->assertUnprocessable()->assertJsonValidationErrors(['dateDepartPrevue']);
    }

    public function test_la_liste_se_filtre_et_le_planning_couvre_une_periode(): void
    {
        $this->reserver(); // J+10 -> J+13
        $id = $this->reserver(['idChambre' => $this->petiteChambre->idChambre, 'nombrePersonnes' => 1,
            'dateArriveePrevue' => $this->jour(1), 'dateDepartPrevue' => $this->jour(3)])->json('idReservation');
        $this->gerant->societe->run(fn () => Client::create(['nomPrenom' => 'Ali Ouédraogo', 'typePiece' => 'CNIB', 'numeroPiece' => 'B2']));

        $entetes = $this->entetesConnecte($this->gerant);
        $this->patchJson("/api/reservations/{$id}/annuler", [], $entetes)->assertOk();

        $this->getJson('/api/reservations', $entetes)
            ->assertJsonPath('data.*.chambre.numeroChambre', ['201', '102']) // arrivee la plus lointaine d'abord
            ->assertJsonPath('meta.total', 2);
        $this->getJson('/api/reservations?statut=ANNULEE', $entetes)->assertJsonPath('data.*.idReservation', [$id]);
        $this->getJson('/api/reservations?recherche=kabor', $entetes)->assertJsonCount(2, 'data');
        $this->getJson('/api/reservations?recherche=102', $entetes)->assertJsonCount(1, 'data');
        $this->getJson('/api/reservations?recherche=00002', $entetes)->assertJsonCount(1, 'data');
        $this->getJson('/api/reservations?du='.$this->jour(13).'&au='.$this->jour(20), $entetes)->assertJsonCount(0, 'data');
        $this->getJson('/api/reservations?du='.$this->jour(12).'&au='.$this->jour(12), $entetes)->assertJsonCount(1, 'data');
        $this->getJson('/api/reservations?statut=INCONNU', $entetes)->assertUnprocessable();

        // Planning : les reservations annulees n'y figurent pas.
        $this->getJson('/api/reservations/planning?du='.$this->jour(0).'&au='.$this->jour(13), $entetes)
            ->assertOk()
            ->assertJsonPath('*.client.nomPrenom', ['Awa Kaboré']);
        $this->getJson('/api/reservations/planning?du='.$this->jour(0).'&au='.$this->jour(70), $entetes)
            ->assertUnprocessable()->assertJsonValidationErrors(['au']);
    }

    public function test_les_reservations_d_un_hotel_sont_invisibles_pour_un_autre(): void
    {
        $id = $this->reserver()->json('idReservation');
        $autre = $this->inscrireHotel('Hotel B', 'gerant.b');

        $this->nouvelleRequete();
        $entetes = $this->entetesConnecte($autre);
        $this->getJson('/api/reservations', $entetes)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/reservations/{$id}", $entetes)->assertNotFound();
    }

    public function test_un_client_ou_une_chambre_reserves_ne_peuvent_plus_etre_supprimes(): void
    {
        $this->reserver()->assertCreated();
        $entetes = $this->entetesConnecte($this->gerant);

        $this->deleteJson("/api/clients/{$this->client->idClient}", [], $entetes)->assertStatus(409);
        $this->deleteJson("/api/chambres/{$this->chambre->idChambre}", [], $entetes)->assertStatus(409);
    }
}
