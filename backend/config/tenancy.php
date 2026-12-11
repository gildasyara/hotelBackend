<?php

declare(strict_types=1);

use App\Models\central\Societe;
use Stancl\Tenancy\Database\Models\Domain;

/*
|--------------------------------------------------------------------------
| Multi-base par hotel (stancl/tenancy, mode multi-database)
|--------------------------------------------------------------------------
|
| - Le "tenant" est la Societe (un hotel), stockee dans la base CENTRALE.
| - Chaque Societe possede sa propre base MySQL, dont le nom est stocke
|   dans la colonne Societe.nomBase (ex. gestionhotel_hotel_1).
| - L'hotel courant n'est PAS deduit du nom de domaine : il est deduit de
|   l'utilisateur authentifie (middleware App\Http\Middleware\InitialiserHotel).
|
*/

return [
    'tenant_model' => Societe::class,

    // idSociete est un entier auto-incremente par MySQL : pas de generateur d'identifiant.
    'id_generator' => null,

    // Non utilise (identification par utilisateur, pas par domaine), mais requis par le package.
    'domain_model' => Domain::class,

    'central_domains' => [
        '127.0.0.1',
        'localhost',
    ],

    /*
     * Actions executees lorsqu'on bascule sur la base d'un hotel.
     */
    'bootstrappers' => [
        // Bascule la connexion par defaut vers la base de l'hotel.
        Stancl\Tenancy\Bootstrappers\DatabaseTenancyBootstrapper::class,
        // Desactive : necessite un cache avec "tags" (Redis / Memcached). A reactiver en production (M8).
        // Stancl\Tenancy\Bootstrappers\CacheTenancyBootstrapper::class,
        // Isole les fichiers de chaque hotel (storage/hotel_<id>/...).
        Stancl\Tenancy\Bootstrappers\FilesystemTenancyBootstrapper::class,
        // Les jobs en file d'attente memorisent l'hotel qui les a crees.
        Stancl\Tenancy\Bootstrappers\QueueTenancyBootstrapper::class,
    ],

    'database' => [
        // Connexion de la base centrale (voir config/database.php).
        'central_connection' => env('DB_CONNECTION', 'central'),

        // null = la connexion centrale sert de modele (meme serveur, memes identifiants).
        'template_tenant_connection' => null,

        // Nom genere pour la base d'un hotel : prefixe + idSociete + suffixe.
        'prefix' => env('TENANCY_DB_PREFIX', 'gestionhotel_hotel_'),
        'suffix' => '',

        'managers' => [
            'sqlite' => Stancl\Tenancy\TenantDatabaseManagers\SQLiteDatabaseManager::class,
            'mysql' => Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager::class,
            'mariadb' => Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager::class,
            'pgsql' => Stancl\Tenancy\TenantDatabaseManagers\PostgreSQLDatabaseManager::class,
        ],
    ],

    'cache' => [
        'tag_base' => 'hotel_',
    ],

    /*
     * Fichiers de chaque hotel (logo...) : storage/hotel_<idSociete>/app/.
     * En test, un autre prefixe (phpunit.xml) evite de toucher aux dossiers des vrais hotels.
     */
    'filesystem' => [
        'suffix_base' => env('TENANCY_STORAGE_PREFIX', 'hotel_'),
        'disks' => [
            'local',
            'public',
        ],
        'root_override' => [
            'local' => '%storage_path%/app/',
            'public' => '%storage_path%/app/public/',
        ],
        'suffix_storage_path' => true,
        'asset_helper_tenancy' => false,
    ],

    'redis' => [
        'prefix_base' => 'hotel_',
        'prefixed_connections' => [],
    ],

    'features' => [],

    // Pas de fichier routes/tenant.php : toutes les routes sont dans routes/api.php.
    'routes' => false,

    /*
     * Parametres de "php artisan tenants:migrate" : migrations propres aux hotels.
     */
    'migration_parameters' => [
        '--force' => true,
        '--path' => [database_path('migrations/hotel')],
        '--realpath' => true,
    ],

    /*
     * Parametres de "php artisan tenants:seed".
     */
    'seeder_parameters' => [
        '--class' => 'Database\\Seeders\\HotelSeeder',
    ],
];
