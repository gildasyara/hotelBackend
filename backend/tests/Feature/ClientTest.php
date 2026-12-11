<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Reservation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * M3 : fiches clients.
 */
class ClientTest extends TestCase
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
            'nomPrenom' => 'Awa Kaboré',
            'dateNaissance' => '1990-05-14',
            'lieuNaissance' => 'Koudougou',
            'nationalite' => 'Burkinabè',
            'profession' => 'Enseignante',
            'adresse' => 'Ouagadougou, secteur 15',
            'telephone' => '70 11 22 33',
            'typePiece' => 'CNIB',
            'numeroPiece' => 'b 1234 5678',
            'dateDelivrancePiece' => '2020-01-10',
            'lieuDelivrancePiece' => 'Ouagadougou',
            ...$surcharge,
        ];
    }

    private function creerClient(array $surcharge = []): Client
    {
        return $this->gerant->societe->run(fn () => Client::create([
            ...$this->donnees(['numeroPiece' => 'B12345678']),
            ...$surcharge,
        ]));
    }

    public function test_le_receptionniste_enregistre_un_client(): void
    {
        $receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);

        $this->postJson('/api/clients', $this->donnees(), $this->entetesConnecte($receptionniste))
            ->assertCreated()
            ->assertJsonPath('nomPrenom', 'Awa Kaboré')
            ->assertJsonPath('numeroPiece', 'B12345678')
            ->assertJsonPath('typePieceLibelle', 'CNIB')
            ->assertJsonPath('dateNaissance', '1990-05-14')
            ->assertJsonPath('nombreReservations', 0)
            ->assertJsonPath('nombreOccupations', 0);
    }

    public function test_seuls_le_nom_et_la_piece_sont_obligatoires(): void
    {
        $entetes = $this->entetesConnecte($this->gerant);

        $this->postJson('/api/clients', ['nomPrenom' => ' ', 'typePiece' => '', 'numeroPiece' => ''], $entetes)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nomPrenom', 'typePiece', 'numeroPiece']);

        $this->nouvelleRequete();
        $this->postJson('/api/clients', ['nomPrenom' => 'Ali Ouédraogo', 'typePiece' => 'PASSEPORT', 'numeroPiece' => 'P0001'], $entetes)
            ->assertCreated()
            ->assertJsonPath('telephone', null)
            ->assertJsonPath('dateNaissance', null);
    }

    public function test_les_dates_sont_controlees(): void
    {
        $this->postJson('/api/clients', $this->donnees([
            'dateNaissance' => now()->addDay()->toDateString(),
            'dateDelivrancePiece' => now()->addDays(2)->toDateString(),
        ]), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonPath('errors.dateNaissance.0', 'La date de naissance doit être passée.')
            ->assertJsonPath('errors.dateDelivrancePiece.0', 'La date de délivrance ne peut pas être dans le futur.');

        $this->nouvelleRequete();
        $this->postJson('/api/clients', $this->donnees(['dateDelivrancePiece' => '1980-01-01']), $this->entetesConnecte($this->gerant))
            ->assertUnprocessable()
            ->assertJsonPath('errors.dateDelivrancePiece.0', 'La date de délivrance doit être après la date de naissance.');
    }

    public function test_une_piece_n_appartient_qu_a_un_seul_client(): void
    {
        $this->creerClient();
        $entetes = $this->entetesConnecte($this->gerant);

        // Meme piece, ecrite autrement (minuscules, espaces) : doublon detecte.
        $this->postJson('/api/clients', $this->donnees(['nomPrenom' => 'Autre', 'numeroPiece' => ' b1234 5678 ']), $entetes)
            ->assertUnprocessable()
            ->assertJsonPath('errors.numeroPiece.0', 'Un client est déjà enregistré avec cette pièce d\'identité.');

        // Meme numero mais autre type de piece : accepte.
        $this->nouvelleRequete();
        $this->postJson('/api/clients', $this->donnees(['nomPrenom' => 'Autre', 'typePiece' => 'PASSEPORT']), $entetes)
            ->assertCreated();
    }

    public function test_la_base_refuse_aussi_les_doublons_de_piece(): void
    {
        $this->creerClient();

        $this->expectException(UniqueConstraintViolationException::class);
        $this->creerClient(['nomPrenom' => 'Doublon']);
    }

    public function test_modifier_un_client_en_gardant_sa_piece(): void
    {
        $client = $this->creerClient();

        $this->putJson("/api/clients/{$client->idClient}", $this->donnees(['telephone' => '76 00 00 00']), $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('telephone', '76 00 00 00');
    }

    public function test_recherche_par_nom_telephone_ou_piece(): void
    {
        $this->creerClient();
        $this->creerClient(['nomPrenom' => 'Issa Sawadogo', 'telephone' => '65 44 33 22', 'typePiece' => 'PASSEPORT', 'numeroPiece' => 'PA998877']);
        $entetes = $this->entetesConnecte($this->gerant);

        $this->getJson('/api/clients', $entetes)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.nomPrenom', 'Awa Kaboré');

        foreach (['sawa' => 'Issa Sawadogo', '65 44' => 'Issa Sawadogo', 'b123' => 'Awa Kaboré', 'pa 998' => 'Issa Sawadogo'] as $recherche => $attendu) {
            $this->nouvelleRequete();
            $this->getJson('/api/clients?recherche='.urlencode($recherche), $entetes)
                ->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.nomPrenom', $attendu);
        }

        $this->nouvelleRequete();
        $this->getJson('/api/clients?recherche=inconnu', $entetes)->assertJsonPath('meta.total', 0);
    }

    public function test_la_liste_est_paginee(): void
    {
        $this->gerant->societe->run(function () {
            foreach (range(1, 30) as $numero) {
                Client::create(['nomPrenom' => sprintf('Client %02d', $numero), 'typePiece' => 'CNIB', 'numeroPiece' => "B{$numero}"]);
            }
        });

        $this->getJson('/api/clients?page=2', $this->entetesConnecte($this->gerant))
            ->assertOk()
            ->assertJsonPath('meta.total', 30)
            ->assertJsonPath('meta.per_page', 25)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.nomPrenom', 'Client 26');
    }

    public function test_le_comptable_consulte_sans_modifier(): void
    {
        $client = $this->creerClient();
        $comptable = $this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE);
        $entetes = $this->entetesConnecte($comptable);

        $this->getJson("/api/clients/{$client->idClient}", $entetes)->assertOk();

        $this->nouvelleRequete();
        $this->postJson('/api/clients', $this->donnees(['numeroPiece' => 'X1']), $entetes)
            ->assertForbidden()
            ->assertExactJson(['message' => 'Accès réservé : Gérant, Réceptionniste.']);

        $this->nouvelleRequete();
        $this->putJson("/api/clients/{$client->idClient}", $this->donnees(), $entetes)->assertForbidden();
    }

    public function test_seul_le_gerant_supprime_et_seulement_sans_historique(): void
    {
        $sansHistorique = $this->creerClient();
        $avecReservation = $this->creerClient(['nomPrenom' => 'Issa Sawadogo', 'numeroPiece' => 'B999']);

        $this->gerant->societe->run(function () use ($avecReservation) {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            $chambre = Chambre::create(['numeroChambre' => '101', 'prix' => 15000, 'idCategorieChambre' => $categorie->idCategorieChambre]);
            Reservation::create([
                'numeroReservation' => 'R-0001',
                'dateReservation' => now()->toDateString(),
                'dateArriveePrevue' => now()->addDay()->toDateString(),
                'dateDepartPrevue' => now()->addDays(2)->toDateString(),
                'nombreNuitees' => 1,
                'prixNuitee' => 15000,
                'montantTotal' => 15000,
                'idClient' => $avecReservation->idClient,
                'idChambre' => $chambre->idChambre,
            ]);
        });

        $receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        $this->deleteJson("/api/clients/{$sansHistorique->idClient}", [], $this->entetesConnecte($receptionniste))
            ->assertForbidden();

        $entetes = $this->entetesConnecte($this->gerant);

        $this->nouvelleRequete();
        $this->deleteJson("/api/clients/{$avecReservation->idClient}", [], $entetes)
            ->assertConflict()
            ->assertJsonPath('message', 'Impossible de supprimer Issa Sawadogo : ce client a déjà des réservations ou des séjours.');

        $this->nouvelleRequete();
        $this->deleteJson("/api/clients/{$sansHistorique->idClient}", [], $entetes)->assertOk();

        $this->gerant->societe->run(fn () => $this->assertSame(['Issa Sawadogo'], Client::pluck('nomPrenom')->all()));
    }

    public function test_les_clients_d_un_autre_hotel_sont_invisibles(): void
    {
        $this->creerClient();
        $gerantB = $this->inscrireHotel('Hotel B', 'gerant.b');
        $entetesB = $this->entetesConnecte($gerantB);

        $this->getJson('/api/clients', $entetesB)->assertOk()->assertJsonPath('meta.total', 0);

        $this->nouvelleRequete();
        $this->getJson('/api/clients/1', $entetesB)->assertNotFound();

        // La meme piece peut exister dans deux hotels differents (deux bases).
        $this->nouvelleRequete();
        $this->postJson('/api/clients', $this->donnees(), $entetesB)->assertCreated();
    }
}
