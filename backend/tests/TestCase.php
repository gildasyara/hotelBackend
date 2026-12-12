<?php

namespace Tests;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use App\Services\InscriptionService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    protected const MOT_DE_PASSE = 'Secret2026';

    /** RefreshDatabase : formules d'abonnement presentes (periode d'essai a l'inscription, M7). */
    protected bool $seed = true;

    protected function tearDown(): void
    {
        if (function_exists('tenancy') && tenancy()->initialized) {
            tenancy()->end();
        }

        $this->supprimerBasesHotelDeTest();

        parent::tearDown();
    }

    /**
     * En test, chaque base d'hotel est un fichier SQLite database/test_hotel_<id>,
     * et ses fichiers (logo...) sont dans storage/test_hotel_<id> : on supprime les deux.
     */
    protected function supprimerBasesHotelDeTest(): void
    {
        foreach (glob(database_path('test_hotel_*')) ?: [] as $fichier) {
            @unlink($fichier);
        }

        foreach (glob(base_path('storage/test_hotel_*'), GLOB_ONLYDIR) ?: [] as $dossier) {
            File::deleteDirectory($dossier);
        }
    }

    /**
     * Inscrit un hotel (base comprise) et renvoie son gerant.
     */
    protected function inscrireHotel(string $nom = 'Hotel Test', string $login = 'gerant.test'): Utilisateur
    {
        return app(InscriptionService::class)->inscrire(
            ['designation' => $nom, 'telephone' => '70000000'],
            ['nomPrenom' => 'Gerant '.$nom, 'login' => $login, 'motDePasse' => self::MOT_DE_PASSE],
        );
    }

    protected function ajouterUtilisateur(Utilisateur $gerant, string $login, RoleUtilisateur $role, bool $actif = true): Utilisateur
    {
        return Utilisateur::create([
            'nomPrenom' => 'Utilisateur '.$login,
            'login' => $login,
            'motDePasse' => self::MOT_DE_PASSE,
            'role' => $role,
            'actif' => $actif,
            'idSociete' => $gerant->idSociete,
        ]);
    }

    /**
     * En-tetes d'une requete authentifiee avec un nouveau jeton de l'utilisateur.
     *
     * @return array<string, string>
     */
    protected function entetesConnecte(Utilisateur $utilisateur): array
    {
        return ['Authorization' => 'Bearer '.$utilisateur->createToken('test')->plainTextToken];
    }

    /**
     * Entre deux requetes d'un meme test, oublie l'utilisateur memorise par Laravel
     * (sinon une requete sans jeton serait encore consideree comme connectee).
     */
    protected function nouvelleRequete(): void
    {
        $this->app['auth']->forgetGuards();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }
}
