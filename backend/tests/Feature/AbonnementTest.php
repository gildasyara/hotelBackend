<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\StatutAbonnement;
use App\Models\central\Abonnement;
use App\Models\central\Administrateur;
use App\Models\central\Formule;
use App\Models\central\Societe;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Chambre;
use App\Services\AbonnementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * M7 : periode d'essai, limites des formules, grace puis consultation seule, espace administrateur.
 */
class AbonnementTest extends TestCase
{
    use RefreshDatabase;

    private function jour(int $decalage): string
    {
        return Carbon::today()->addDays($decalage)->toDateString();
    }

    private function entetes(Utilisateur|Administrateur $compte): array
    {
        $this->nouvelleRequete();

        return ['Authorization' => 'Bearer '.$compte->createToken('test')->plainTextToken];
    }

    /** Remplace les periodes de l'hotel par une seule, terminee il y a $joursDepuisLaFin jours. */
    private function finirAbonnement(Utilisateur $gerant, int $joursDepuisLaFin): void
    {
        Abonnement::query()->where('idSociete', $gerant->idSociete)->update([
            'dateDebut' => $this->jour(-$joursDepuisLaFin - 30),
            'dateFin' => $this->jour(-$joursDepuisLaFin),
        ]);
    }

    private function passerEnFormule(Utilisateur $gerant, string $designation): void
    {
        Abonnement::query()->where('idSociete', $gerant->idSociete)
            ->update(['idFormule' => Formule::query()->where('designation', $designation)->value('idFormule')]);
    }

    private function administrateur(): Administrateur
    {
        return Administrateur::create(['nomPrenom' => 'Admin Plateforme', 'login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE]);
    }

    public function test_l_inscription_offre_trente_jours_d_essai_en_formule_standard(): void
    {
        $gerant = $this->inscrireHotel();

        $abonnement = Abonnement::query()->where('idSociete', $gerant->idSociete)->sole();
        $this->assertSame(StatutAbonnement::ESSAI, $abonnement->statut);
        $this->assertSame($this->jour(0), $abonnement->dateDebut->toDateString());
        $this->assertSame($this->jour(29), $abonnement->dateFin->toDateString());

        $this->getJson('/api/moi', $this->entetes($gerant))
            ->assertOk()
            ->assertJsonPath('abonnement.etat', 'ESSAI')
            ->assertJsonPath('abonnement.joursRestants', 29)
            ->assertJsonPath('abonnement.lectureSeule', false)
            ->assertJsonPath('abonnement.formule.designation', 'Standard')
            ->assertJsonPath('abonnement.formule.nombreChambresMax', 50);

        $this->getJson('/api/abonnement', $this->entetes($gerant))
            ->assertOk()
            ->assertJsonPath('utilisation.utilisateurs', 1)
            ->assertJsonPath('utilisation.chambres', 0)
            ->assertJsonCount(3, 'formules')
            ->assertJsonPath('historique.0.statut', 'ESSAI');
    }

    public function test_les_limites_de_la_formule_sont_appliquees(): void
    {
        $gerant = $this->inscrireHotel();
        $this->passerEnFormule($gerant, 'Basique'); // 15 chambres, 2 utilisateurs

        $idCategorie = $gerant->societe->run(function () {
            $categorie = CategorieChambre::create(['designation' => 'Standard']);
            for ($numero = 1; $numero <= 15; $numero++) {
                Chambre::create(['numeroChambre' => (string) $numero, 'nombreLits' => 1, 'capacite' => 2, 'climatisation' => false,
                    'television' => false, 'ventile' => true, 'prix' => 10000, 'idCategorieChambre' => $categorie->idCategorieChambre]);
            }

            return $categorie->idCategorieChambre;
        });

        $this->postJson('/api/chambres', ['numeroChambre' => '16', 'idCategorieChambre' => $idCategorie, 'nombreLits' => 1, 'capacite' => 2,
            'climatisation' => false, 'television' => false, 'ventile' => true, 'prix' => 10000], $this->entetes($gerant))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Votre formule Basique permet 15 chambres au plus. Passez à une formule supérieure pour en ajouter.');

        $utilisateur = fn (string $login, bool $actif = true) => ['nomPrenom' => $login, 'login' => $login, 'role' => 'RECEPTIONNISTE',
            'actif' => $actif, 'motDePasse' => 'Secret2026', 'confirmationMotDePasse' => 'Secret2026'];

        $this->postJson('/api/utilisateurs', $utilisateur('recep.un'), $this->entetes($gerant))->assertCreated();
        $this->postJson('/api/utilisateurs', $utilisateur('recep.deux'), $this->entetes($gerant))->assertStatus(409);
        // Un compte inactif ne compte pas, mais ne peut pas etre active au-dela de la limite.
        $inactif = $this->postJson('/api/utilisateurs', $utilisateur('recep.trois', false), $this->entetes($gerant))->assertCreated();
        $this->putJson('/api/utilisateurs/'.$inactif->json('idUtilisateur'), ['nomPrenom' => 'recep.trois', 'login' => 'recep.trois',
            'role' => 'RECEPTIONNISTE', 'actif' => true], $this->entetes($gerant))->assertStatus(409);
    }

    public function test_apres_la_grace_l_hotel_passe_en_consultation_seule(): void
    {
        $gerant = $this->inscrireHotel();
        $client = ['nomPrenom' => 'Awa', 'typePiece' => 'CNIB', 'numeroPiece' => 'B1'];

        // Fin il y a 3 jours : delai de grace, tout fonctionne.
        $this->finirAbonnement($gerant, 3);
        $this->getJson('/api/moi', $this->entetes($gerant))
            ->assertJsonPath('abonnement.etat', 'GRACE')
            ->assertJsonPath('abonnement.finGrace', $this->jour(4))
            ->assertJsonPath('abonnement.alerte', true);
        $this->postJson('/api/clients', $client, $this->entetes($gerant))->assertCreated();

        // Fin il y a 8 jours : consultation seule.
        $this->finirAbonnement($gerant, 8);
        $this->getJson('/api/moi', $this->entetes($gerant))
            ->assertJsonPath('abonnement.etat', 'EXPIRE')
            ->assertJsonPath('abonnement.lectureSeule', true);
        $this->postJson('/api/clients', ['numeroPiece' => 'B2'] + $client, $this->entetes($gerant))
            ->assertStatus(402)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'consultation seule'));
        $this->getJson('/api/clients', $this->entetes($gerant))->assertOk();
        $this->getJson('/api/tableau-de-bord', $this->entetes($gerant))->assertOk();
        $this->getJson('/api/abonnement', $this->entetes($gerant))->assertOk()->assertJsonPath('situation.etat', 'EXPIRE');
        $this->putJson('/api/moi/mot-de-passe', ['motDePasseActuel' => self::MOT_DE_PASSE, 'nouveauMotDePasse' => 'Nouveau2026',
            'confirmationMotDePasse' => 'Nouveau2026'], $this->entetes($gerant))->assertOk();
    }

    public function test_l_administrateur_enregistre_et_annule_les_paiements(): void
    {
        $gerant = $this->inscrireHotel();
        $admin = $this->administrateur();
        $standard = Formule::query()->where('designation', 'Standard')->value('idFormule');
        $premium = Formule::query()->where('designation', 'Premium')->value('idFormule');

        $jeton = $this->postJson('/api/admin/connexion', ['login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertOk()->json('jeton');
        $this->nouvelleRequete();
        $this->getJson('/api/admin/hotels', ['Authorization' => 'Bearer '.$jeton])
            ->assertOk()
            ->assertJsonPath('0.designation', 'Hotel Test')
            ->assertJsonPath('0.gerant', 'Gerant Hotel Test')
            ->assertJsonPath('0.abonnement.etat', 'ESSAI');

        // Paye pendant l'essai : la periode commence apres l'essai (aucun jour perdu). Montant par defaut.
        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/paiements", ['idFormule' => $standard, 'nombreMois' => 3,
            'modePaiement' => 'ORANGE_MONEY', 'reference' => 'OM-123'], $this->entetes($admin))
            ->assertCreated()
            ->assertJsonPath('abonnement.dateDebut', $this->jour(30))
            ->assertJsonPath('abonnement.dateFin', Carbon::today()->addDays(30)->addMonthsNoOverflow(3)->subDay()->toDateString())
            ->assertJsonPath('paiement.montant', 105000)
            ->assertJsonPath('situation.etat', 'ESSAI');

        // Un second paiement suit le premier ; l'ancien ne peut plus etre annule.
        $second = $this->postJson("/api/admin/hotels/{$gerant->idSociete}/paiements", ['idFormule' => $premium, 'nombreMois' => 1,
            'montant' => 70000, 'modePaiement' => 'ESPECES'], $this->entetes($admin))->assertCreated();
        $premier = Abonnement::query()->where('idSociete', $gerant->idSociete)->where('periodicite', 3)->sole()->paiements()->sole();
        $this->deleteJson("/api/admin/hotels/{$gerant->idSociete}/paiements/{$premier->idPaiementAbonnement}", [], $this->entetes($admin))
            ->assertStatus(409);
        $this->deleteJson("/api/admin/hotels/{$gerant->idSociete}/paiements/".$second->json('paiement.idPaiementAbonnement'), [], $this->entetes($admin))
            ->assertOk();
        $this->assertSame(2, Abonnement::query()->where('idSociete', $gerant->idSociete)->count());

        // Hotel expire : le paiement part d'aujourd'hui et leve la consultation seule.
        Abonnement::query()->where('idSociete', $gerant->idSociete)->where('statut', 'ACTIF')->get()
            ->each(function (Abonnement $abonnement) {
                $abonnement->paiements()->delete();
                $abonnement->delete();
            });
        $this->finirAbonnement($gerant, 20);
        $this->postJson("/api/admin/hotels/{$gerant->idSociete}/paiements", ['idFormule' => $standard, 'nombreMois' => 1,
            'modePaiement' => 'MOOV_MONEY'], $this->entetes($admin))
            ->assertCreated()
            ->assertJsonPath('abonnement.dateDebut', $this->jour(0))
            ->assertJsonPath('situation.etat', 'ACTIF');

        $this->getJson("/api/admin/hotels/{$gerant->idSociete}", $this->entetes($admin))
            ->assertOk()
            ->assertJsonPath('historique.0.paiements.0.saisiPar', 'Admin Plateforme')
            ->assertJsonPath('utilisation.utilisateurs', 1);
    }

    public function test_les_espaces_hotel_et_administrateur_sont_separes(): void
    {
        $gerant = $this->inscrireHotel();
        $admin = $this->administrateur();

        $this->getJson('/api/admin/hotels', $this->entetes($gerant))->assertForbidden();
        $this->getJson('/api/moi', $this->entetes($admin))->assertForbidden();
        $this->getJson('/api/abonnement', $this->entetes($this->ajouterUtilisateur($gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE)))
            ->assertForbidden();
        // Un utilisateur d'hotel ne se connecte pas a l'espace administrateur.
        $this->nouvelleRequete();
        $this->postJson('/api/admin/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])
            ->assertUnprocessable();
    }

    public function test_un_hotel_suspendu_ne_peut_plus_se_connecter(): void
    {
        $gerant = $this->inscrireHotel();
        $admin = $this->administrateur();
        $gerant->createToken('session');

        $this->patchJson("/api/admin/hotels/{$gerant->idSociete}/suspendre", [], $this->entetes($admin))
            ->assertOk()->assertJsonPath('statut', 'SUSPENDUE');
        $this->assertSame(0, $gerant->tokens()->count());

        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])->assertForbidden();

        $this->patchJson("/api/admin/hotels/{$gerant->idSociete}/reactiver", [], $this->entetes($admin))->assertOk();
        $this->nouvelleRequete();
        $this->postJson('/api/connexion', ['login' => 'gerant.test', 'motDePasse' => self::MOT_DE_PASSE])->assertOk();
    }

    public function test_les_hotels_inscrits_avant_m7_recoivent_un_essai(): void
    {
        $gerant = $this->inscrireHotel();
        Abonnement::query()->delete();

        $this->assertSame(1, app(AbonnementService::class)->demarrerEssaisManquants());
        $this->assertSame(0, app(AbonnementService::class)->demarrerEssaisManquants());
        $this->assertSame('ESSAI', app(AbonnementService::class)->situation(Societe::find($gerant->idSociete))['etat']);
    }

    public function test_la_commande_cree_un_administrateur(): void
    {
        $this->artisan('gestionhotel:admin')
            ->expectsQuestion('Identifiant (login) de l\'administrateur', 'Admin.Plateforme')
            ->expectsQuestion('Nom et prénom', 'Admin Test')
            ->expectsQuestion('Mot de passe (8 caractères au moins)', 'Secret2026')
            ->expectsQuestion('Confirmez le mot de passe', 'Secret2026')
            ->assertSuccessful();

        $this->postJson('/api/admin/connexion', ['login' => 'admin.plateforme', 'motDePasse' => 'Secret2026'])->assertOk();

        $this->artisan('gestionhotel:admin')
            ->expectsQuestion('Identifiant (login) de l\'administrateur', 'admin.plateforme')
            ->expectsConfirmation('L\'administrateur « admin.plateforme » existe déjà. Changer son mot de passe ?', 'yes')
            ->expectsQuestion('Mot de passe (8 caractères au moins)', 'court')
            ->assertFailed();
    }
}
