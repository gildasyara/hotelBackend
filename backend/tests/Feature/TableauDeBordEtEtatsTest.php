<?php

namespace Tests\Feature;

use App\Enums\EtatChambre;
use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Occupation;
use App\Models\hotel\PaiementOccupation;
use App\Models\hotel\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * M6 : tableau de bord et etats (recettes, sejours, clients presents).
 */
class TableauDeBordEtEtatsTest extends TestCase
{
    use RefreshDatabase;

    private Utilisateur $gerant;

    private Utilisateur $receptionniste;

    private Utilisateur $comptable;

    /** @var array<string, Chambre> */
    private array $chambres = [];

    private Client $awa;

    private Client $ali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gerant = $this->inscrireHotel('Hotel A', 'gerant.a');
        $this->receptionniste = $this->ajouterUtilisateur($this->gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        $this->comptable = $this->ajouterUtilisateur($this->gerant, 'compta', RoleUtilisateur::COMPTABLE);

        $this->gerant->societe->run(function () {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            foreach (['101' => EtatChambre::OCCUPEE, '102' => EtatChambre::OCCUPEE, '103' => EtatChambre::LIBRE, '104' => EtatChambre::A_NETTOYER, '105' => EtatChambre::EN_MAINTENANCE] as $numero => $etat) {
                $this->chambres[$numero] = Chambre::create([
                    'numeroChambre' => $numero, 'nombreLits' => 1, 'capacite' => 2, 'climatisation' => true,
                    'television' => true, 'ventile' => false, 'prix' => 20000, 'etat' => $etat,
                    'idCategorieChambre' => $categorie->idCategorieChambre,
                ]);
            }
            $this->awa = Client::create(['nomPrenom' => 'Awa Kaboré', 'typePiece' => 'CNIB', 'numeroPiece' => 'B1', 'nationalite' => 'Burkinabè']);
            $this->ali = Client::create(['nomPrenom' => 'Ali Ouédraogo', 'typePiece' => 'PASSEPORT', 'numeroPiece' => 'P2', 'nationalite' => 'Malienne']);

            // Sejour en cours depuis 2 jours, 3 nuits prevues : depart prevu demain.
            $enCours = $this->sejour('SEJ-1', $this->awa, '101', -2, 3, null, 2);
            $this->payer($enCours, 30000, 'ESPECES', -2);
            $this->payer($enCours, 10000, 'ORANGE_MONEY', 0);

            // Sejour en cours, depart prevu hier (depasse), rien paye.
            $this->sejour('SEJ-2', $this->ali, '102', -3, 2, null, 1);

            // Sejour termine hier, avec remboursement.
            $termine = $this->sejour('SEJ-3', $this->ali, '104', -5, 4, -1, 1);
            $this->payer($termine, 100000, 'MOOV_MONEY', -5);
            $this->payer($termine, -20000, 'ESPECES', -1);

            // Reservations : une attendue aujourd'hui (avance 15000), une annulee avec avance, une convertie.
            $this->reserver('RES-1', $this->awa, '103', 0, 2, 15000, 'CONFIRMEE', 0);
            $this->reserver('RES-2', $this->ali, '103', 5, 7, 5000, 'ANNULEE', -1);
            $this->reserver('RES-3', $this->awa, '101', -2, 1, 30000, 'CONVERTIE', -3);
        });
    }

    private function jour(int $decalage): string
    {
        return Carbon::today()->addDays($decalage)->toDateString();
    }

    private function sejour(string $numero, Client $client, string $chambre, int $arrivee, int $nuitees, ?int $depart, int $personnes): Occupation
    {
        return Occupation::create([
            'numeroOccupation' => $numero, 'dateArrivee' => $this->jour($arrivee), 'heureArrivee' => '12:00',
            'nombreNuitees' => $nuitees, 'nombrePersonnes' => $personnes, 'prixNuitee' => 20000,
            'montantTotal' => $nuitees * 20000, 'dateDepart' => $depart === null ? null : $this->jour($depart),
            'provenance' => 'Bobo', 'idClient' => $client->idClient, 'idChambre' => $this->chambres[$chambre]->idChambre,
        ]);
    }

    private function payer(Occupation $occupation, float $montant, string $mode, int $jour): void
    {
        PaiementOccupation::create([
            'idOccupation' => $occupation->idOccupation, 'datePaiement' => $this->jour($jour).' 10:00:00',
            'montant' => $montant, 'modePaiement' => $mode,
        ]);
        $occupation->update(['montantVerse' => $occupation->paiements()->sum('montant')]);
    }

    private function reserver(string $numero, Client $client, string $chambre, int $arrivee, int $depart, float $avance, string $statut, int $le): void
    {
        Reservation::create([
            'numeroReservation' => $numero, 'dateReservation' => $this->jour($le),
            'dateArriveePrevue' => $this->jour($arrivee), 'dateDepartPrevue' => $this->jour($depart),
            'nombreNuitees' => $depart - $arrivee, 'nombrePersonnes' => 1, 'prixNuitee' => 20000,
            'montantTotal' => ($depart - $arrivee) * 20000, 'avancePayee' => $avance, 'resteAPayer' => 0,
            'modePaiement' => 'ESPECES', 'statut' => $statut,
            'idClient' => $client->idClient, 'idChambre' => $this->chambres[$chambre]->idChambre,
        ]);
    }

    private function entetes(Utilisateur $utilisateur): array
    {
        $this->nouvelleRequete();

        return $this->entetesConnecte($utilisateur);
    }

    public function test_le_tableau_de_bord_resume_la_journee(): void
    {
        $this->getJson('/api/tableau-de-bord', $this->entetes($this->gerant))
            ->assertOk()
            ->assertJsonPath('chambres.total', 5)
            ->assertJsonPath('chambres.parEtat.OCCUPEE', 2)
            ->assertJsonPath('chambres.parEtat.EN_MAINTENANCE', 1)
            ->assertJsonPath('chambres.tauxOccupation', 50)          // 2 occupees / 4 utilisables
            ->assertJsonPath('activite.clients', 2)
            ->assertJsonPath('activite.personnes', 3)
            ->assertJsonPath('activite.arrivees', 0)
            ->assertJsonPath('activite.departs', 0)
            ->assertJsonPath('arriveesAttendues.*.numeroReservation', ['RES-1'])
            ->assertJsonPath('departsPrevus.*.numeroOccupation', ['SEJ-2'])
            ->assertJsonPath('departsPrevus.0.departDepasse', true)
            // Aujourd'hui : versement de 10 000 + avance RES-1 de 15 000.
            ->assertJsonPath('recettes.aujourdHui', 25000)
            // SEJ-1 : 2 nuits passees (40 000) - 40 000 verses = 0 ; SEJ-2 : 3 nuits = 60 000.
            ->assertJsonPath('recettes.aEncaisser', 60000);
    }

    public function test_le_receptionniste_ne_voit_pas_les_recettes(): void
    {
        $this->getJson('/api/tableau-de-bord', $this->entetes($this->receptionniste))
            ->assertOk()
            ->assertJsonPath('recettes', null)
            ->assertJsonPath('chambres.total', 5);

        $periode = '?du='.$this->jour(-7).'&au='.$this->jour(0);
        $this->getJson('/api/etats/recettes'.$periode, $this->entetes($this->receptionniste))->assertForbidden();
        $this->getJson('/api/etats/sejours'.$periode, $this->entetes($this->receptionniste))->assertForbidden();
        $this->getJson('/api/etats/clients-presents', $this->entetes($this->receptionniste))->assertOk();
    }

    public function test_les_recettes_comptent_l_argent_encaisse_sans_doublon(): void
    {
        $reponse = $this->getJson('/api/etats/recettes?du='.$this->jour(-7).'&au='.$this->jour(0), $this->entetes($this->comptable))
            ->assertOk()
            ->assertJsonPath('titre', 'Recettes');

        // Versements : 30 000 + 10 000 + 100 000 - 20 000 ; avances non converties : 15 000 + 5 000 (annulee).
        // L'avance de RES-3 (convertie) n'est pas comptee : elle est deja dans les versements du sejour.
        $this->assertSame(140000.0, (float) $reponse->json('totaux.0.montant'));
        $this->assertCount(6, $reponse->json('lignes'));

        $parMode = collect($reponse->json('tableaux.0.lignes'))->pluck('montant', 'mode')->map(fn ($m) => (float) $m)->all();
        $this->assertSame(['Espèces' => 30000.0, 'Orange Money' => 10000.0, 'Moov Money' => 100000.0], $parMode);

        // Une periode sans mouvement
        $this->getJson('/api/etats/recettes?du='.$this->jour(1).'&au='.$this->jour(2), $this->entetes($this->comptable))
            ->assertJsonCount(0, 'lignes')
            ->assertJsonPath('totaux.0.montant', 0);
    }

    public function test_les_etats_de_sejours_et_de_presents(): void
    {
        $this->getJson('/api/etats/sejours?du='.$this->jour(-1).'&au='.$this->jour(0), $this->entetes($this->gerant))
            ->assertOk()
            ->assertJsonPath('lignes.*.numero', ['SEJ-3', 'SEJ-2', 'SEJ-1'])
            ->assertJsonPath('totaux.0.client', '3 séjour(s)');

        $this->getJson('/api/etats/clients-presents', $this->entetes($this->receptionniste))
            ->assertOk()
            ->assertJsonPath('lignes.*.chambre', ['101', '102'])
            ->assertJsonPath('lignes.0.nationalite', 'Burkinabè')
            ->assertJsonPath('lignes.0.piece', 'CNIB B1')
            ->assertJsonPath('totaux.0.personnes', 3);

        // Il y a 3 jours : SEJ-3 (parti hier) et SEJ-2 (arrive ce jour-la).
        $this->getJson('/api/etats/clients-presents?date='.$this->jour(-3), $this->entetes($this->receptionniste))
            ->assertJsonPath('lignes.*.chambre', ['102', '104']);

        $this->getJson('/api/etats/clients-presents?date='.$this->jour(1), $this->entetes($this->receptionniste))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    public function test_les_periodes_sont_controlees(): void
    {
        $entetes = $this->entetes($this->gerant);

        $this->getJson('/api/etats/recettes', $entetes)->assertUnprocessable()->assertJsonValidationErrors(['du', 'au']);
        $this->getJson('/api/etats/recettes?du='.$this->jour(0).'&au='.$this->jour(-1), $entetes)
            ->assertUnprocessable()->assertJsonValidationErrors(['au']);
        $this->getJson('/api/etats/recettes?du='.$this->jour(-400).'&au='.$this->jour(0), $entetes)
            ->assertUnprocessable()->assertJsonValidationErrors(['au']);
        $this->getJson('/api/etats/recettes?du='.$this->jour(0).'&au='.$this->jour(0).'&format=doc', $entetes)
            ->assertUnprocessable()->assertJsonValidationErrors(['format']);
    }

    public function test_les_etats_s_exportent_en_pdf_et_en_excel(): void
    {
        $periode = 'du='.$this->jour(-7).'&au='.$this->jour(0);

        foreach (['recettes?'.$periode, 'sejours?'.$periode, 'clients-presents?'] as $etat) {
            $pdf = $this->get("/api/etats/{$etat}&format=pdf", $this->entetes($this->gerant))->assertOk();
            $this->assertSame('application/pdf', $pdf->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF', $pdf->getContent());

            $excel = $this->get("/api/etats/{$etat}&format=xlsx", $this->entetes($this->gerant))->assertOk();
            $this->assertStringContainsString('spreadsheetml', $excel->headers->get('Content-Type'));
            $this->assertStringContainsString('.xlsx', $excel->headers->get('Content-Disposition'));
            // Un .xlsx est une archive zip.
            $this->assertStringStartsWith('PK', file_get_contents($excel->baseResponse->getFile()->getPathname()));
        }
    }
}
