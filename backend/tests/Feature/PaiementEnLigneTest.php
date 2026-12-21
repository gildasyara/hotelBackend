<?php

namespace Tests\Feature;

use App\Enums\ModePaiement;
use App\Enums\RoleUtilisateur;
use App\Enums\StatutAbonnement;
use App\Enums\StatutTransaction;
use App\Models\central\Abonnement;
use App\Models\central\Administrateur;
use App\Models\central\Formule;
use App\Models\central\PaiementAbonnement;
use App\Models\central\TransactionPaiement;
use App\Models\central\Utilisateur;
use App\Services\paiement\DemandePaiement;
use App\Services\paiement\PasserellePaiement;
use App\Services\paiement\ResultatPaiement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/**
 * Paiement en ligne de l'abonnement par le gerant (Orange Money, Moov Money, code OTP),
 * avec la passerelle de simulation : code 123456 accepte, 000000 solde insuffisant.
 */
class PaiementEnLigneTest extends TestCase
{
    use RefreshDatabase;

    private function entetes(Utilisateur|Administrateur $compte): array
    {
        $this->nouvelleRequete();

        return ['Authorization' => 'Bearer '.$compte->createToken('test')->plainTextToken];
    }

    private function idFormule(string $designation): int
    {
        return (int) Formule::query()->where('designation', $designation)->value('idFormule');
    }

    /** @return array<string, mixed> */
    private function donnees(array $autres = []): array
    {
        return [
            'idFormule' => $this->idFormule('Standard'),
            'nombreMois' => 2,
            'operateur' => 'ORANGE_MONEY',
            'numeroTelephone' => '70 11 22 33',
            'codeOtp' => '123456',
            ...$autres,
        ];
    }

    public function test_la_page_abonnement_propose_le_paiement_en_ligne_en_simulation(): void
    {
        $gerant = $this->inscrireHotel();

        $this->getJson('/api/abonnement', $this->entetes($gerant))
            ->assertOk()
            ->assertJsonPath('paiementEnLigne.disponible', true)
            ->assertJsonPath('paiementEnLigne.simulation', true)
            ->assertJsonPath('paiementEnLigne.codeEssai', '123456')
            ->assertJsonPath('paiementEnLigne.operateurs.0.valeur', 'ORANGE_MONEY')
            ->assertJsonCount(1, 'paiementEnLigne.operateurs');
    }

    public function test_un_paiement_accepte_prolonge_l_abonnement_apres_l_essai(): void
    {
        $gerant = $this->inscrireHotel();
        $finEssai = Abonnement::query()->where('idSociete', $gerant->idSociete)->value('dateFin');
        $prix = (float) Formule::query()->where('designation', 'Standard')->value('prixMensuel');

        $reponse = $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['numeroTelephone' => '+226 70 11 22 33']), $this->entetes($gerant))
            ->assertCreated()
            ->assertJsonPath('paiement.montant', (int) ($prix * 2))
            ->assertJsonPath('paiement.modePaiement', 'ORANGE_MONEY')
            ->assertJsonPath('situation.etat', 'ESSAI');

        $this->assertStringStartsWith('SIM-', $reponse->json('referenceOperateur'));
        $this->assertSame($reponse->json('referenceOperateur'), $reponse->json('paiement.reference'));

        $periode = Abonnement::query()->where('idSociete', $gerant->idSociete)->where('statut', StatutAbonnement::ACTIF)->sole();
        $debut = Carbon::parse($finEssai)->addDay();
        $this->assertSame($debut->toDateString(), $periode->dateDebut->toDateString());
        $this->assertSame($debut->copy()->addMonthsNoOverflow(2)->subDay()->toDateString(), $periode->dateFin->toDateString());

        $transaction = TransactionPaiement::query()->sole();
        $this->assertSame(StatutTransaction::REUSSIE, $transaction->statut);
        $this->assertSame('70112233', $transaction->numeroTelephone);
        $this->assertSame($gerant->idUtilisateur, $transaction->idUtilisateur);
        $this->assertNull(PaiementAbonnement::query()->sole()->idAdministrateur);
        // Le code OTP n'est jamais enregistre.
        $this->assertFalse(Schema::hasColumn('transactionpaiement', 'codeOtp'));

        // Paiement pendant l'essai : le message donne la fin de l'essai, puis celle de la periode payee.
        $this->getJson('/api/abonnement', $this->entetes($gerant))
            ->assertJsonPath('historique.0.paiements.0.enLigne', true)
            ->assertJsonPath('situation.message', "Période d'essai gratuite jusqu'au ".Carbon::parse($finEssai)->format('d/m/Y')
                .", puis abonnement payé jusqu'au ".$periode->dateFin->format('d/m/Y').'.');
    }

    public function test_un_code_refuse_n_enregistre_aucun_paiement(): void
    {
        $gerant = $this->inscrireHotel();

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['codeOtp' => '654321']), $this->entetes($gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['codeOtp' => 'invalide ou expiré']);

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['codeOtp' => '000000']), $this->entetes($gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['codeOtp' => 'Solde insuffisant sur le compte Orange Money']);

        $this->assertSame(0, PaiementAbonnement::query()->count());
        $this->assertSame(1, Abonnement::query()->where('idSociete', $gerant->idSociete)->count());
        $this->assertSame(2, TransactionPaiement::query()->where('statut', StatutTransaction::ECHOUEE)->count());
    }

    public function test_un_hotel_en_consultation_seule_peut_payer_et_en_sortir(): void
    {
        $gerant = $this->inscrireHotel();
        Abonnement::query()->where('idSociete', $gerant->idSociete)->update([
            'dateDebut' => Carbon::today()->subDays(60)->toDateString(),
            'dateFin' => Carbon::today()->subDays(30)->toDateString(),
        ]);

        $this->postJson('/api/categories', ['designation' => 'Suite'], $this->entetes($gerant))->assertStatus(402);

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['nombreMois' => 1]), $this->entetes($gerant))
            ->assertCreated()
            ->assertJsonPath('situation.etat', 'ACTIF')
            ->assertJsonPath('situation.lectureSeule', false);

        $periode = Abonnement::query()->where('idSociete', $gerant->idSociete)->where('statut', StatutAbonnement::ACTIF)->sole();
        $this->assertSame(Carbon::today()->toDateString(), $periode->dateDebut->toDateString());

        $this->postJson('/api/categories', ['designation' => 'Suite'], $this->entetes($gerant))->assertCreated();
    }

    public function test_une_formule_trop_petite_pour_l_hotel_est_refusee(): void
    {
        $gerant = $this->inscrireHotel();
        $this->ajouterUtilisateur($gerant, 'recep.un', RoleUtilisateur::RECEPTIONNISTE);
        $this->ajouterUtilisateur($gerant, 'recep.deux', RoleUtilisateur::RECEPTIONNISTE);

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['idFormule' => $this->idFormule('Basique')]), $this->entetes($gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idFormule' => '3 utilisateurs actifs']);

        $this->assertSame(0, TransactionPaiement::query()->count());
    }

    public function test_seul_le_gerant_paie_et_les_donnees_sont_verifiees(): void
    {
        $gerant = $this->inscrireHotel();
        $receptionniste = $this->ajouterUtilisateur($gerant, 'recep.un', RoleUtilisateur::RECEPTIONNISTE);

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($receptionniste))->assertForbidden();

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees([
            'operateur' => ModePaiement::CARTE_BANCAIRE->value,
            'numeroTelephone' => '7011',
            'codeOtp' => '12ab',
            'nombreMois' => 30,
        ]), $this->entetes($gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['operateur', 'numeroTelephone', 'codeOtp', 'nombreMois']);

        // Moov Money n'est pas encore propose.
        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['operateur' => ModePaiement::MOOV_MONEY->value]), $this->entetes($gerant))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['operateur' => 'Orange Money']);

        $this->assertSame(0, TransactionPaiement::query()->count());
    }

    public function test_paiement_en_ligne_desactive_et_simulation_jamais_en_production(): void
    {
        $gerant = $this->inscrireHotel();

        config(['gestionhotel.paiementEnLigne.passerelle' => 'aucune']);
        $this->getJson('/api/abonnement', $this->entetes($gerant))->assertJsonPath('paiementEnLigne.disponible', false);
        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($gerant))->assertConflict();

        config(['gestionhotel.paiementEnLigne.passerelle' => 'simulation']);
        $this->app['env'] = 'production';
        $this->getJson('/api/abonnement', $this->entetes($gerant))
            ->assertJsonPath('paiementEnLigne.disponible', false)
            ->assertJsonPath('paiementEnLigne.codeEssai', null);
        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($gerant))->assertConflict();

        $this->assertSame(0, PaiementAbonnement::query()->count());
    }

    public function test_un_paiement_deja_en_cours_bloque_le_suivant(): void
    {
        $gerant = $this->inscrireHotel();
        TransactionPaiement::create([
            'reference' => 'GH-EN-COURS',
            'idSociete' => $gerant->idSociete,
            'idFormule' => $this->idFormule('Standard'),
            'nombreMois' => 1,
            'montant' => 35000,
            'operateur' => ModePaiement::ORANGE_MONEY,
            'numeroTelephone' => '70112233',
            'statut' => StatutTransaction::EN_ATTENTE,
        ]);

        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($gerant))
            ->assertConflict()
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'déjà en cours'));

        $this->assertSame(0, PaiementAbonnement::query()->count());
    }

    public function test_sans_reponse_de_l_operateur_la_transaction_reste_en_attente(): void
    {
        $gerant = $this->inscrireHotel();
        $this->app->instance(PasserellePaiement::class, new class implements PasserellePaiement
        {
            public function estDisponible(): bool
            {
                return true;
            }

            public function estSimulation(): bool
            {
                return false;
            }

            public function payer(DemandePaiement $demande): ResultatPaiement
            {
                throw new RuntimeException('Delai depasse');
            }
        });

        $reponse = $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($gerant))
            ->assertStatus(502);

        $transaction = TransactionPaiement::query()->sole();
        $this->assertSame(StatutTransaction::EN_ATTENTE, $transaction->statut);
        $this->assertStringContainsString($transaction->reference, $reponse->json('message'));
        $this->assertSame(0, PaiementAbonnement::query()->count());
    }

    public function test_l_administrateur_voit_les_tentatives_de_paiement_en_ligne(): void
    {
        $gerant = $this->inscrireHotel();
        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(['codeOtp' => '999999']), $this->entetes($gerant))->assertUnprocessable();
        $this->postJson('/api/abonnement/paiement-en-ligne', $this->donnees(), $this->entetes($gerant))->assertCreated();

        $admin = Administrateur::create(['nomPrenom' => 'Admin Plateforme', 'login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE]);

        $this->getJson("/api/admin/hotels/{$gerant->idSociete}", $this->entetes($admin))
            ->assertOk()
            ->assertJsonCount(2, 'paiementsEnLigne')
            ->assertJsonPath('paiementsEnLigne.0.statut', 'REUSSIE')
            ->assertJsonPath('paiementsEnLigne.0.operateurLibelle', 'Orange Money')
            ->assertJsonPath('paiementsEnLigne.1.statut', 'ECHOUEE')
            ->assertJsonPath('historique.0.paiements.0.enLigne', true)
            ->assertJsonPath('historique.0.paiements.0.saisiPar', null);
    }
}
