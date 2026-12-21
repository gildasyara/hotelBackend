<?php

namespace Tests\Feature;

use App\Models\central\Formule;
use Database\Seeders\FormuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Garantit que les migrations (centrales ET hotel) s'executent et s'annulent sans erreur.
 * A lancer apres toute modification de migration : php artisan test
 */
class MigrationTest extends TestCase
{
    use RefreshDatabase;

    private const TABLES_CENTRALES = [
        'societe' => 'idSociete',
        'utilisateur' => 'idUtilisateur',
        'formule' => 'idFormule',
        'abonnement' => 'idAbonnement',
        'paiementabonnement' => 'idPaiementAbonnement',
        'transactionpaiement' => 'idTransactionPaiement',
    ];

    private const TABLES_HOTEL = [
        'categoriechambre' => 'idCategorieChambre',
        'chambre' => 'idChambre',
        'client' => 'idClient',
        'reservation' => 'idReservation',
        'occupation' => 'idOccupation',
        'paiementoccupation' => 'idPaiementOccupation',
    ];

    public function test_les_migrations_centrales_creent_toutes_les_tables(): void
    {
        foreach (self::TABLES_CENTRALES as $table => $clePrimaire) {
            $this->assertTrue(Schema::hasTable($table), "Table centrale manquante : {$table}");
            $this->assertTrue(Schema::hasColumn($table, $clePrimaire), "Cle primaire manquante : {$table}.{$clePrimaire}");
        }
    }

    public function test_les_migrations_hotel_s_executent_puis_s_annulent(): void
    {
        $parametres = ['--path' => database_path('migrations/hotel'), '--realpath' => true];

        $this->assertSame(0, Artisan::call('migrate', $parametres), Artisan::output());

        foreach (self::TABLES_HOTEL as $table => $clePrimaire) {
            $this->assertTrue(Schema::hasTable($table), "Table hotel manquante : {$table}");
            $this->assertTrue(Schema::hasColumn($table, $clePrimaire), "Cle primaire manquante : {$table}.{$clePrimaire}");
        }

        $this->assertSame(0, Artisan::call('migrate:rollback', $parametres), Artisan::output());

        foreach (array_keys(self::TABLES_HOTEL) as $table) {
            $this->assertFalse(Schema::hasTable($table), "La methode down() n'a pas supprime : {$table}");
        }
    }

    public function test_les_noms_de_tables_sont_en_minuscules(): void
    {
        // Regle de nommage : identique sous Windows et Linux (voir README).
        $fichiers = array_merge(
            glob(database_path('migrations/*.php')),
            glob(database_path('migrations/hotel/*.php')),
        );

        foreach ($fichiers as $fichier) {
            preg_match_all("/Schema::create\('([^']+)'/", file_get_contents($fichier), $resultats);
            foreach ($resultats[1] as $table) {
                $this->assertSame(strtolower($table), $table, "Table \"{$table}\" pas en minuscules dans ".basename($fichier));
            }
        }
    }

    public function test_le_seeder_cree_les_trois_formules_sans_doublon(): void
    {
        $this->seed(FormuleSeeder::class);
        $this->seed(FormuleSeeder::class); // relance : ne doit pas dupliquer

        $this->assertSame(3, DB::table('formule')->count());

        $premium = Formule::where('designation', 'Premium')->firstOrFail();
        $this->assertNull($premium->nombreChambresMax, 'Premium doit etre illimite (NULL)');
        $this->assertSame(20, $premium->nombreUtilisateursMax);
        $this->assertSame('75000.00', $premium->prixMensuel);
    }
}
