<?php

namespace Tests\Feature;

use App\Enums\RoleUtilisateur;
use App\Enums\TypeSauvegarde;
use App\Models\central\Abonnement;
use App\Models\central\Administrateur;
use App\Models\central\Societe;
use App\Models\central\Utilisateur;
use App\Models\hotel\CategorieChambre;
use App\Models\hotel\Client;
use App\Services\SauvegardeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * M8 : sauvegarde et restauration des hotels, telechargement par le gerant, sauvegardes automatiques.
 */
class SauvegardeTest extends TestCase
{
    use RefreshDatabase;

    private const ADRESSE = "Secteur 15, rue de l'Hôtel\nOuagadougou \\ Burkina";

    private string $dossier;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dossier = storage_path('framework/testing/sauvegardes');
        File::deleteDirectory($this->dossier);
        config(['gestionhotel.sauvegardes.dossier' => $this->dossier]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dossier);
        parent::tearDown();
    }

    private function entetes(Utilisateur|Administrateur $compte): array
    {
        $this->nouvelleRequete();

        return ['Authorization' => 'Bearer '.$compte->createToken('test')->plainTextToken];
    }

    private function administrateur(): Administrateur
    {
        return Administrateur::create(['nomPrenom' => 'Admin Plateforme', 'login' => 'admin', 'motDePasse' => self::MOT_DE_PASSE]);
    }

    /** Une categorie, un client (texte avec apostrophe, retour a la ligne, barre oblique) et un logo. */
    private function remplirHotel(Societe $societe): void
    {
        $societe->run(function () {
            CategorieChambre::create(['designation' => "Suite d'honneur"]);
            Client::create(['nomPrenom' => 'Awa Ouédraogo', 'typePiece' => 'CNIB', 'numeroPiece' => 'B123', 'adresse' => self::ADRESSE]);
            Storage::disk('local')->put('logo/logo.png', 'IMAGE-ORIGINALE');
        });
        $societe->update(['logo' => 'logo/logo.png']);
    }

    public function test_l_administrateur_sauvegarde_puis_restaure_un_hotel(): void
    {
        $societe = $this->inscrireHotel()->societe;
        $this->remplirHotel($societe);
        $admin = $this->entetes($this->administrateur());

        $reponse = $this->postJson("/api/admin/hotels/{$societe->idSociete}/sauvegardes", [], $admin)
            ->assertCreated()
            ->assertJsonPath('sauvegarde.type', 'MANUELLE')
            ->assertJsonCount(1, 'sauvegardes');
        $nom = $reponse->json('sauvegarde.nom');

        // Les donnees changent apres la sauvegarde.
        $societe->run(function () {
            Client::query()->delete();
            CategorieChambre::create(['designation' => 'Ajoutée après']);
            Storage::disk('local')->delete('logo/logo.png');
        });
        $societe->update(['logo' => null]);

        $this->postJson("/api/admin/hotels/{$societe->idSociete}/sauvegardes/{$nom}/restaurer", ['confirmation' => 'Autre nom'], $admin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('confirmation');

        $this->postJson("/api/admin/hotels/{$societe->idSociete}/sauvegardes/{$nom}/restaurer", ['confirmation' => 'Hotel Test'], $admin)
            ->assertOk()
            ->assertJsonPath('sauvegardeDeSecurite.type', 'AVANT_RESTAURATION')
            ->assertJsonCount(2, 'sauvegardes');

        $societe->run(function () {
            $this->assertSame(["Suite d'honneur"], CategorieChambre::query()->pluck('designation')->all());
            $this->assertSame(self::ADRESSE, Client::query()->sole()->adresse);
            $this->assertSame('IMAGE-ORIGINALE', Storage::disk('local')->get('logo/logo.png'));
            // L'hotel fonctionne normalement apres la restauration.
            CategorieChambre::create(['designation' => 'Nouvelle']);
        });
        // La reference du logo (base centrale) suit les fichiers restaures.
        $this->assertSame('logo/logo.png', $societe->fresh()->logo);

        // On peut revenir a l'etat d'avant la restauration.
        $securite = collect($this->getJson("/api/admin/hotels/{$societe->idSociete}/sauvegardes", $admin)->json())
            ->firstWhere('type', 'AVANT_RESTAURATION')['nom'];
        $this->postJson("/api/admin/hotels/{$societe->idSociete}/sauvegardes/{$securite}/restaurer", ['confirmation' => 'Hotel Test'], $admin)
            ->assertOk();
        $societe->run(fn () => $this->assertSame(0, Client::query()->count()));
        $this->assertNull($societe->fresh()->logo);

        $this->get("/api/admin/hotels/{$societe->idSociete}/sauvegardes/{$nom}", $admin)
            ->assertOk()
            ->assertDownload('sauvegarde_hotel-test_'.substr($nom, 0, 17).'.zip');
    }

    public function test_le_gerant_telecharge_une_sauvegarde_meme_en_consultation_seule(): void
    {
        $gerant = $this->inscrireHotel();
        $this->remplirHotel($gerant->societe);
        $receptionniste = $this->ajouterUtilisateur($gerant, 'recep', RoleUtilisateur::RECEPTIONNISTE);
        Abonnement::query()->where('idSociete', $gerant->idSociete)->update([
            'dateDebut' => Carbon::today()->subDays(60)->toDateString(),
            'dateFin' => Carbon::today()->subDays(30)->toDateString(),
        ]);

        $this->get('/api/sauvegarde', $this->entetes($receptionniste))->assertForbidden();

        $reponse = $this->get('/api/sauvegarde', $this->entetes($gerant))->assertOk();
        $this->assertStringContainsString('sauvegarde_hotel-test_', (string) $reponse->headers->get('Content-Disposition'));

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($reponse->baseResponse->getFile()->getPathname()));
        $infos = json_decode($zip->getFromName('sauvegarde.json'), true);
        $this->assertSame(['hotel', $gerant->idSociete, 'MANUELLE'], [$infos['portee'], $infos['idSociete'], $infos['type']]);
        $this->assertStringContainsString('INSERT INTO "client"', $zip->getFromName('base.sql'));
        $this->assertSame('IMAGE-ORIGINALE', $zip->getFromName('fichiers/logo/logo.png'));
        $zip->close();
    }

    public function test_une_sauvegarde_invalide_est_refusee_sans_rien_perdre(): void
    {
        $societeA = $this->inscrireHotel('Hotel A', 'gerant.a')->societe;
        $societeB = $this->inscrireHotel('Hotel B', 'gerant.b')->societe;
        $this->remplirHotel($societeB);
        $service = app(SauvegardeService::class);
        $admin = $this->entetes($this->administrateur());

        // Une sauvegarde de l'hotel A ne peut pas etre restauree dans l'hotel B.
        $nomA = $service->sauvegarderHotel($societeA)['nom'];
        File::ensureDirectoryExists("{$this->dossier}/hotel_{$societeB->idSociete}");
        File::copy("{$this->dossier}/hotel_{$societeA->idSociete}/{$nomA}", "{$this->dossier}/hotel_{$societeB->idSociete}/2026-01-01_000000_MANUELLE.zip");
        $this->postJson("/api/admin/hotels/{$societeB->idSociete}/sauvegardes/2026-01-01_000000_MANUELLE.zip/restaurer", ['confirmation' => 'Hotel B'], $admin)
            ->assertUnprocessable();

        // Un fichier modifie a la main (instruction non autorisee) : refuse, les donnees restent intactes.
        $nomB = $service->sauvegarderHotel($societeB)['nom'];
        $zip = new ZipArchive;
        $zip->open("{$this->dossier}/hotel_{$societeB->idSociete}/{$nomB}");
        $zip->addFromString('base.sql', $zip->getFromName('base.sql')."DELETE FROM client;\n");
        $zip->close();

        $this->postJson("/api/admin/hotels/{$societeB->idSociete}/sauvegardes/{$nomB}/restaurer", ['confirmation' => 'Hotel B'], $admin)
            ->assertStatus(500)
            ->assertJsonPath('message', 'La restauration a échoué ; les données d\'avant ont été remises en place.');
        $societeB->run(fn () => $this->assertSame(1, Client::query()->count()));

        // Noms de fichiers : rien en dehors du dossier des sauvegardes.
        $this->get("/api/admin/hotels/{$societeB->idSociete}/sauvegardes/..%2F..%2F.env", $admin)->assertNotFound();
        $this->get("/api/admin/hotels/{$societeB->idSociete}/sauvegardes/2026-01-01_000000_INCONNU.zip", $admin)->assertNotFound();

        // Le gerant n'a pas acces aux routes d'administration des sauvegardes.
        $gerant = Utilisateur::query()->where('login', 'gerant.b')->sole();
        $this->getJson("/api/admin/hotels/{$societeB->idSociete}/sauvegardes", $this->entetes($gerant))->assertForbidden();
    }

    public function test_la_sauvegarde_automatique_sauvegarde_tout_et_supprime_les_anciennes(): void
    {
        $societe = $this->inscrireHotel()->societe;
        $this->inscrireHotel('Hotel Deux', 'gerant.deux');

        // Deux anciennes sauvegardes de l'hotel : seule la plus ancienne des deux sera supprimee apres la nouvelle.
        $ancien = now()->subDays(20)->format('Y-m-d_His');
        $moinsAncien = now()->subDays(15)->format('Y-m-d_His');
        $recent = now()->subDays(3)->format('Y-m-d_His');
        File::ensureDirectoryExists("{$this->dossier}/hotel_{$societe->idSociete}");
        foreach ([$ancien, $moinsAncien, $recent] as $date) {
            File::put("{$this->dossier}/hotel_{$societe->idSociete}/{$date}_AUTOMATIQUE.zip", 'x');
        }
        // Base centrale : une seule sauvegarde ancienne, sans autre plus recente avant la nuit.
        File::ensureDirectoryExists("{$this->dossier}/centrale");
        File::put("{$this->dossier}/centrale/{$ancien}_MANUELLE.zip", 'x');

        $this->artisan('gestionhotel:sauvegarder', ['--automatique' => true])
            ->expectsOutputToContain('sauvegardé : Base centrale')
            ->expectsOutputToContain('anciennes sauvegardes supprimées : 3')
            ->assertSuccessful();

        $noms = array_column(app(SauvegardeService::class)->lister($societe), 'nom');
        $this->assertCount(2, $noms);
        $this->assertSame(TypeSauvegarde::AUTOMATIQUE->value, app(SauvegardeService::class)->lister($societe)[0]['type']);
        $this->assertContains("{$recent}_AUTOMATIQUE.zip", $noms);
        $this->assertCount(1, app(SauvegardeService::class)->lister(null));
        $this->assertCount(1, File::files("{$this->dossier}/hotel_".($societe->idSociete + 1)));
    }

    public function test_la_commande_restaure_un_hotel(): void
    {
        $societe = $this->inscrireHotel()->societe;
        $this->remplirHotel($societe);
        $nom = app(SauvegardeService::class)->sauvegarderHotel($societe)['nom'];
        $societe->run(fn () => Client::query()->delete());

        $this->artisan('gestionhotel:restaurer', ['--hotel' => $societe->idSociete])
            ->expectsChoice('Sauvegarde à restaurer', $nom, [$nom])
            ->expectsConfirmation('Continuer ?', 'yes')
            ->expectsOutputToContain('Restauration terminée')
            ->assertSuccessful();

        $societe->run(fn () => $this->assertSame(1, Client::query()->count()));
    }

    public function test_la_restauration_recree_la_base_d_un_hotel_disparue(): void
    {
        $societe = $this->inscrireHotel()->societe;
        $this->remplirHotel($societe);
        $nom = app(SauvegardeService::class)->sauvegarderHotel($societe)['nom'];

        // Serveur reinstalle : l'hotel existe dans la base centrale, mais plus sa base.
        DB::purge('tenant');
        File::delete(database_path($societe->database()->getName()));
        $this->assertFileDoesNotExist(database_path($societe->database()->getName()));

        $this->artisan('gestionhotel:restaurer', ['--hotel' => $societe->idSociete, '--fichier' => $nom])
            ->expectsConfirmation('Continuer ?', 'yes')
            ->assertSuccessful();

        $societe->run(fn () => $this->assertSame(1, Client::query()->count()));
    }
}
