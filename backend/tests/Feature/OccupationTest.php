<?php

namespace Tests\Feature;

use App\Enums\EtatChambre;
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
 * M5 : sejours (arrivee, versements, depart, facture et fiche de police).
 */
class OccupationTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private Utilisateur $receptionniste;

    private Chambre $chambre;

    private Chambre $autreChambre;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');
        $this->receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);

        $this->gerant->societe->run(function () {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            $this->chambre = $this->creerChambre($categorie, '201', 3, 35000);
            $this->autreChambre = $this->creerChambre($categorie, '102', 1, 20000);
            $this->client = Client::create([
                'nomPrenom' => 'Awa Kaboré', 'typePiece' => 'CNIB', 'numeroPiece' => 'B1',
                'nationalite' => 'Burkinabè', 'dateNaissance' => '1990-05-14',
            ]);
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

    private function jour(int $decalage): string
    {
        return Carbon::today()->addDays($decalage)->toDateString();
    }

    private function entetes(?Utilisateur $utilisateur = null): array
    {
        $this->nouvelleRequete();

        return $this->entetesConnecte($utilisateur ?? $this->receptionniste);
    }

    private function arriver(array $surcharge = [], ?Utilisateur $utilisateur = null): TestResponse
    {
        return $this->postJson('/api/occupations', [
            'idClient' => $this->client->idClient,
            'idChambre' => $this->chambre->idChambre,
            'nombreNuitees' => 3,
            'nombrePersonnes' => 2,
            'provenance' => 'Bobo-Dioulasso',
            'destination' => 'Ouagadougou',
            'motif' => 'Affaires',
            'moyenTransport' => 'VOITURE',
            'immatriculation' => '11 ab 2233',
            'montantVerse' => 50000,
            'modePaiement' => 'ESPECES',
            ...$surcharge,
        ], $this->entetes($utilisateur));
    }

    /** Fait comme si le client etait arrive il y a $jours jours. */
    private function vieillir(int $idOccupation, int $jours): void
    {
        $this->gerant->societe->run(fn () => Occupation::whereKey($idOccupation)->update(['dateArrivee' => $this->jour(-$jours)]));
    }

    private function etatChambre(Chambre $chambre): EtatChambre
    {
        return $this->gerant->societe->run(fn () => $chambre->fresh()->etat);
    }

    private function reserver(array $surcharge = []): Reservation
    {
        return $this->gerant->societe->run(fn () => Reservation::create([
            'numeroReservation' => 'RES-TEST-'.random_int(1000, 9999),
            'dateReservation' => $this->jour(-5),
            'dateArriveePrevue' => $this->jour(0),
            'dateDepartPrevue' => $this->jour(2),
            'nombreNuitees' => 2, 'nombrePersonnes' => 1,
            'prixNuitee' => 30000, 'montantTotal' => 60000, 'avancePayee' => 20000, 'resteAPayer' => 40000,
            'modePaiement' => 'ORANGE_MONEY', 'statut' => 'CONFIRMEE',
            'idClient' => $this->client->idClient, 'idChambre' => $this->chambre->idChambre,
            ...$surcharge,
        ]));
    }

    public function test_le_receptionniste_enregistre_une_arrivee_sans_reservation(): void
    {
        $this->arriver()
            ->assertCreated()
            ->assertJsonPath('numeroOccupation', 'SEJ-'.Carbon::today()->year.'-00001')
            ->assertJsonPath('enCours', true)
            ->assertJsonPath('dateArrivee', $this->jour(0))
            ->assertJsonPath('dateDepartPrevue', $this->jour(3))
            ->assertJsonPath('nombreNuitees', 3)
            ->assertJsonPath('prixNuitee', 35000)
            ->assertJsonPath('montantTotal', 105000)
            ->assertJsonPath('montantVerse', 50000)
            ->assertJsonPath('resteAPayer', 55000)
            ->assertJsonPath('auDepart.nombreNuitees', 1)       // s'il partait aujourd'hui
            ->assertJsonPath('auDepart.resteAPayer', -15000)
            ->assertJsonPath('immatriculation', '11 AB 2233')
            ->assertJsonPath('moyenTransportLibelle', 'Voiture')
            ->assertJsonPath('paiements.0.montant', 50000)
            ->assertJsonPath('paiements.0.libelle', 'Versement à l\'arrivée')
            ->assertJsonPath('client.nomPrenom', 'Awa Kaboré');

        $this->assertSame(EtatChambre::OCCUPEE, $this->etatChambre($this->chambre));
    }

    public function test_les_regles_de_l_arrivee(): void
    {
        $this->gerant->societe->run(fn () => $this->autreChambre->update(['etat' => EtatChambre::A_NETTOYER]));

        $this->arriver(['idChambre' => $this->autreChambre->idChambre, 'nombrePersonnes' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.idChambre.0', 'La chambre 102 n\'est pas libre (à nettoyer).');

        $this->arriver(['nombrePersonnes' => 4])->assertUnprocessable()->assertJsonValidationErrors(['nombrePersonnes']);
        $this->arriver(['montantVerse' => 200000])->assertUnprocessable()->assertJsonValidationErrors(['montantVerse']);
        $this->arriver(['modePaiement' => null])->assertUnprocessable()->assertJsonValidationErrors(['modePaiement']);
        $this->arriver(['idClient' => null, 'nombreNuitees' => 0])->assertUnprocessable()->assertJsonValidationErrors(['idClient', 'nombreNuitees']);
        $this->arriver([], $this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE))->assertForbidden();

        // Une chambre occupee ne peut pas recevoir un second client.
        $this->arriver()->assertCreated();
        $this->arriver()->assertUnprocessable()->assertJsonValidationErrors(['idChambre']);
    }

    public function test_l_arrivee_d_une_reservation_reprend_son_avance(): void
    {
        $reservation = $this->reserver();

        $this->arriver([
            'idReservation' => $reservation->idReservation, 'idClient' => null,
            'nombreNuitees' => 2, 'nombrePersonnes' => 1, 'prixNuitee' => null, 'montantVerse' => 0,
        ])
            ->assertCreated()
            ->assertJsonPath('idClient', $this->client->idClient)
            ->assertJsonPath('numeroReservation', $reservation->numeroReservation)
            ->assertJsonPath('prixNuitee', 30000)                 // prix de la reservation
            ->assertJsonPath('montantVerse', 20000)
            ->assertJsonPath('resteAPayer', 40000)
            ->assertJsonCount(1, 'paiements')
            ->assertJsonPath('paiements.0.modePaiement', 'ORANGE_MONEY')
            ->assertJsonPath('paiements.0.libelle', "Avance de la réservation {$reservation->numeroReservation}");

        $this->gerant->societe->run(fn () => $this->assertSame('CONVERTIE', $reservation->fresh()->statut->value));

        // Deja convertie : on ne peut pas l'utiliser deux fois.
        $this->arriver(['idReservation' => $reservation->idReservation, 'idChambre' => $this->autreChambre->idChambre, 'nombrePersonnes' => 1])
            ->assertStatus(409);
    }

    public function test_une_reservation_future_doit_d_abord_etre_modifiee(): void
    {
        $reservation = $this->reserver(['dateArriveePrevue' => $this->jour(5), 'dateDepartPrevue' => $this->jour(7)]);

        $this->arriver(['idReservation' => $reservation->idReservation, 'nombrePersonnes' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.idReservation.0', fn (string $message) => str_contains($message, 'modifiez d\'abord ses dates'));
    }

    public function test_un_sejour_ne_peut_pas_empieter_sur_la_reservation_d_un_autre_client(): void
    {
        $this->reserver(['dateArriveePrevue' => $this->jour(2), 'dateDepartPrevue' => $this->jour(4)]);

        $this->arriver(['nombreNuitees' => 3])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nombreNuitees.0', fn (string $message) => str_contains($message, 'réservée à partir du'));

        $id = $this->arriver(['nombreNuitees' => 2])->assertCreated()->json('idOccupation');

        // Prolonger jusque sur la reservation est aussi refuse.
        $this->putJson("/api/occupations/{$id}", ['nombreNuitees' => 3, 'nombrePersonnes' => 2, 'prixNuitee' => 35000], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombreNuitees']);
    }

    public function test_versements_et_prolongation_pendant_le_sejour(): void
    {
        $id = $this->arriver()->json('idOccupation');

        $this->postJson("/api/occupations/{$id}/paiements", ['montant' => 30000, 'modePaiement' => 'MOOV_MONEY'], $this->entetes())
            ->assertOk()
            ->assertJsonPath('montantVerse', 80000)
            ->assertJsonPath('resteAPayer', 25000)
            ->assertJsonCount(2, 'paiements');

        $this->postJson("/api/occupations/{$id}/paiements", ['montant' => 30000, 'modePaiement' => 'ESPECES'], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonPath('errors.montant.0', fn (string $message) => str_contains($message, '25 000 F'));
        $this->postJson("/api/occupations/{$id}/paiements", ['montant' => 0], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['montant', 'modePaiement']);

        // Prolongation : 5 nuits, prix remise
        $this->putJson("/api/occupations/{$id}", [
            'nombreNuitees' => 5, 'nombrePersonnes' => 2, 'prixNuitee' => 30000, 'motif' => 'Mission',
        ], $this->entetes())
            ->assertOk()
            ->assertJsonPath('dateDepartPrevue', $this->jour(5))
            ->assertJsonPath('montantTotal', 150000)
            ->assertJsonPath('resteAPayer', 70000)
            ->assertJsonPath('motif', 'Mission');

        $this->vieillir($id, 2);
        $this->putJson("/api/occupations/{$id}", ['nombreNuitees' => 1, 'nombrePersonnes' => 2, 'prixNuitee' => 30000], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombreNuitees']);
    }

    public function test_seul_le_gerant_supprime_un_versement(): void
    {
        $occupation = $this->arriver()->json();
        $idPaiement = $occupation['paiements'][0]['idPaiementOccupation'];
        $url = "/api/occupations/{$occupation['idOccupation']}/paiements/{$idPaiement}";

        $this->deleteJson($url, [], $this->entetes())->assertForbidden();
        $this->deleteJson($url, [], $this->entetes($this->gerant))
            ->assertOk()
            ->assertJsonPath('montantVerse', 0)
            ->assertJsonCount(0, 'paiements');
        $this->deleteJson($url, [], $this->entetes($this->gerant))->assertNotFound();
    }

    public function test_le_depart_facture_les_nuits_reelles_et_exige_le_solde(): void
    {
        $id = $this->arriver(['nombreNuitees' => 3, 'montantVerse' => 0, 'modePaiement' => null])->json('idOccupation');
        $this->vieillir($id, 2); // 2 nuits passees

        $this->postJson("/api/occupations/{$id}/depart", [], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonPath('errors.montant.0', 'Il reste 70 000 F à payer : encaissez le solde avant le départ.');

        $this->postJson("/api/occupations/{$id}/depart", ['montant' => 80000, 'modePaiement' => 'ESPECES'], $this->entetes())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['montant']);

        $this->postJson("/api/occupations/{$id}/depart", ['montant' => 70000, 'modePaiement' => 'ESPECES'], $this->entetes())
            ->assertOk()
            ->assertJsonPath('enCours', false)
            ->assertJsonPath('dateDepart', $this->jour(0))
            ->assertJsonPath('nombreNuitees', 2)
            ->assertJsonPath('montantTotal', 70000)
            ->assertJsonPath('resteAPayer', 0)
            ->assertJsonPath('auDepart', null)
            ->assertJsonPath('paiements.0.libelle', 'Solde au départ');

        $this->assertSame(EtatChambre::A_NETTOYER, $this->etatChambre($this->chambre));

        // Sejour termine : plus de versement ni de depart.
        $this->postJson("/api/occupations/{$id}/paiements", ['montant' => 1000, 'modePaiement' => 'ESPECES'], $this->entetes())->assertStatus(409);
        $this->postJson("/api/occupations/{$id}/depart", [], $this->entetes())->assertStatus(409);
        $this->putJson("/api/occupations/{$id}", ['nombreNuitees' => 3, 'nombrePersonnes' => 1, 'prixNuitee' => 1], $this->entetes())->assertStatus(409);
    }

    public function test_un_depart_anticipe_rend_le_trop_percu(): void
    {
        // 3 nuits payees d'avance, le client part apres 1 nuit.
        $id = $this->arriver(['montantVerse' => 105000])->json('idOccupation');
        $this->vieillir($id, 1);

        $this->postJson("/api/occupations/{$id}/depart", [], $this->entetes())
            ->assertOk()
            ->assertJsonPath('nombreNuitees', 1)
            ->assertJsonPath('montantTotal', 35000)
            ->assertJsonPath('montantVerse', 35000)
            ->assertJsonPath('paiements.1.montant', -70000)
            ->assertJsonPath('paiements.1.libelle', 'Remboursement du trop-perçu');
    }

    public function test_un_depart_le_jour_de_l_arrivee_compte_une_nuit_et_un_retard_se_paie(): void
    {
        $id = $this->arriver(['nombreNuitees' => 1, 'montantVerse' => 35000])->json('idOccupation');
        $this->postJson("/api/occupations/{$id}/depart", [], $this->entetes())->assertOk()->assertJsonPath('nombreNuitees', 1);

        // Client reste 3 nuits au lieu d'une : 3 nuits facturees.
        $this->gerant->societe->run(fn () => Chambre::whereKey($this->chambre->idChambre)->update(['etat' => EtatChambre::LIBRE->value]));
        $id = $this->arriver(['nombreNuitees' => 1, 'montantVerse' => 35000])->json('idOccupation');
        $this->vieillir($id, 3);

        $this->getJson("/api/occupations/{$id}", $this->entetes())
            ->assertJsonPath('departDepasse', true)
            ->assertJsonPath('auDepart.nombreNuitees', 3)
            ->assertJsonPath('auDepart.resteAPayer', 70000);
        $this->postJson("/api/occupations/{$id}/depart", ['montant' => 70000, 'modePaiement' => 'CARTE_BANCAIRE'], $this->entetes())
            ->assertOk()
            ->assertJsonPath('montantTotal', 105000);
    }

    public function test_la_liste_des_sejours_se_filtre(): void
    {
        $id = $this->arriver(['nombreNuitees' => 1, 'montantVerse' => 35000])->json('idOccupation');
        $this->postJson("/api/occupations/{$id}/depart", [], $this->entetes())->assertOk();
        $this->arriver(['idChambre' => $this->autreChambre->idChambre, 'nombrePersonnes' => 1, 'montantVerse' => 0])->assertCreated();

        $entetes = $this->entetes($this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE));
        $this->getJson('/api/occupations', $entetes)->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/occupations?statut=EN_COURS', $entetes)->assertJsonPath('data.*.chambre.numeroChambre', ['102']);
        $this->getJson('/api/occupations?statut=TERMINE', $entetes)->assertJsonPath('data.*.idOccupation', [$id]);
        $this->getJson('/api/occupations?recherche=kabor', $entetes)->assertJsonCount(2, 'data');
        $this->getJson('/api/occupations?recherche=201', $entetes)->assertJsonCount(1, 'data');
        $this->getJson('/api/occupations?du='.$this->jour(1), $entetes)->assertJsonCount(0, 'data');
        $this->getJson('/api/occupations?statut=AUTRE', $entetes)->assertUnprocessable();
    }

    public function test_la_facture_et_la_fiche_de_police_sont_des_pdf(): void
    {
        $id = $this->arriver()->json('idOccupation');
        $entetes = $this->entetes($this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE));

        foreach (['facture', 'fiche-police'] as $document) {
            $reponse = $this->get("/api/occupations/{$id}/{$document}", $entetes)->assertOk();
            $this->assertSame('application/pdf', $reponse->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $reponse->getContent());
        }

        $this->get('/api/occupations/999/facture', [...$entetes, 'Accept' => 'application/json'])->assertNotFound();
    }

    public function test_les_reservations_a_arriver_et_les_suppressions_bloquees(): void
    {
        $aujourdHui = $this->reserver();
        $this->reserver(['dateArriveePrevue' => $this->jour(5), 'dateDepartPrevue' => $this->jour(6)]);
        $this->reserver(['dateArriveePrevue' => $this->jour(-1), 'dateDepartPrevue' => $this->jour(1), 'statut' => 'ANNULEE']);

        $this->getJson('/api/reservations?aArriver=1', $this->entetes())
            ->assertJsonPath('data.*.idReservation', [$aujourdHui->idReservation]);

        $this->arriver(['idChambre' => $this->autreChambre->idChambre, 'nombrePersonnes' => 1, 'nombreNuitees' => 1, 'montantVerse' => 0])->assertCreated();
        $this->deleteJson("/api/chambres/{$this->autreChambre->idChambre}", [], $this->entetes($this->gerant))->assertStatus(409);
        $this->patchJson("/api/chambres/{$this->autreChambre->idChambre}/etat", ['etat' => 'LIBRE'], $this->entetes($this->gerant))
            ->assertUnprocessable();
    }
}
