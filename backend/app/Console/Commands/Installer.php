<?php

namespace App\Console\Commands;

use App\Services\AbonnementService;
use App\Support\FichierEnv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Installation ET mise a jour du backend, en une commande :
 *
 *   php artisan gestionhotel:installer
 *
 * Peut etre relancee sans risque (idempotente), notamment apres chaque "git pull" :
 *  1. verifie PHP et ses extensions ;
 *  2. cree .env a partir de .env.example et genere APP_KEY si besoin ;
 *  3. verifie la connexion MySQL (demande les identifiants s'ils sont absents ou faux) ;
 *  4. cree la base centrale si elle n'existe pas ;
 *  5. lance les migrations centrales et le seeder des formules ;
 *  6. applique les migrations "hotel" a toutes les bases d'hotel existantes ;
 *  7. donne une periode d'essai aux hotels inscrits avant les abonnements (M7).
 *
 * Ne supprime jamais rien.
 */
class Installer extends Command
{
    protected $signature = 'gestionhotel:installer';

    protected $description = 'Installe ou met a jour le backend (base centrale, migrations, formules, bases hotel)';

    private const VERSION_PHP_MIN = '8.4.0';

    private const VERSION_MYSQL_MIN = '8.0.0';

    /** Extensions sans lesquelles l'application ne fonctionne pas. */
    private const EXTENSIONS_OBLIGATOIRES = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype'];

    /** Extensions utilisees par les modules a venir (dates en francais, PDF, sauvegardes). */
    private const EXTENSIONS_RECOMMANDEES = ['intl', 'zip', 'gd', 'sodium'];

    private const CONNEXION_CENTRALE = 'central';

    public function handle(): int
    {
        $this->newLine();
        $this->line('<options=bold>Installation de Gestion Hotel (backend)</>');
        $this->newLine();

        $etapes = [
            'Verification de PHP' => fn () => $this->verifierPhp(),
            'Fichier .env' => fn () => $this->preparerEnv(),
            'Connexion a MySQL' => fn () => $this->verifierConnexionMysql(),
            'Base centrale' => fn () => $this->creerBaseCentrale(),
            'Migrations centrales' => fn () => $this->executer('migrate', ['--force' => true]),
            'Formules d\'abonnement' => fn () => $this->executer('db:seed', ['--force' => true], 'Formules a jour'),
            'Bases des hotels' => fn () => $this->migrerBasesHotel(),
            'Abonnements' => fn () => $this->demarrerEssaisManquants(),
        ];

        foreach ($etapes as $libelle => $etape) {
            $this->line("<fg=cyan>></> {$libelle}");
            if (! $etape()) {
                $this->newLine();
                $this->error('Installation interrompue. Corrigez le probleme ci-dessus puis relancez : php artisan gestionhotel:installer');

                return self::FAILURE;
            }
        }

        $this->newLine();
        // En production, Nginx et PHP-FPM servent l'application : seule la mise en cache reste a faire.
        $this->info(app()->environment('production')
            ? 'Installation terminee. Mettez la configuration en cache avec : php artisan optimize'
            : 'Installation terminee. Lancez le serveur avec : php artisan serve');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // 1. PHP
    // ------------------------------------------------------------------

    private function verifierPhp(): bool
    {
        if (version_compare(PHP_VERSION, self::VERSION_PHP_MIN, '<')) {
            $this->erreur('PHP '.PHP_VERSION.' detecte, PHP '.self::VERSION_PHP_MIN.' minimum requis.');

            return false;
        }

        $manquantes = array_values(array_filter(self::EXTENSIONS_OBLIGATOIRES, fn ($e) => ! extension_loaded($e)));
        if ($manquantes !== []) {
            $this->erreur('Extensions PHP manquantes : '.implode(', ', $manquantes));
            $this->conseil('Activez-les dans '.(php_ini_loaded_file() ?: 'php.ini').' (retirer le ";" devant extension=...).');

            return false;
        }

        $recommandees = array_values(array_filter(self::EXTENSIONS_RECOMMANDEES, fn ($e) => ! extension_loaded($e)));
        if ($recommandees !== []) {
            $this->warn('    Extensions recommandees absentes (necessaires aux modules suivants) : '.implode(', ', $recommandees));
        }

        $this->ok('PHP '.PHP_VERSION);

        return true;
    }

    // ------------------------------------------------------------------
    // 2. .env
    // ------------------------------------------------------------------

    private function preparerEnv(): bool
    {
        $env = base_path('.env');

        if (! file_exists($env)) {
            copy(base_path('.env.example'), $env);
            $this->ok('.env cree a partir de .env.example');
        }

        if (empty(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
            $this->ok('Cle d\'application (APP_KEY) generee');
        } else {
            $this->ok('.env present');
        }

        return true;
    }

    // ------------------------------------------------------------------
    // 3. MySQL
    // ------------------------------------------------------------------

    private function verifierConnexionMysql(): bool
    {
        for ($tentative = 1; $tentative <= 3; $tentative++) {
            $erreur = $this->testerConnexionServeur();

            if ($erreur === null) {
                $version = DB::connection('installation')->selectOne('SELECT VERSION() AS v')->v;
                if (version_compare($version, self::VERSION_MYSQL_MIN, '<')) {
                    $this->warn("    MySQL {$version} detecte : MySQL ".self::VERSION_MYSQL_MIN.' ou plus est recommande.');
                }
                $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);
                $this->ok("MySQL {$version} ({$cfg['username']}@{$cfg['host']}:{$cfg['port']})");

                return true;
            }

            $this->erreur('Connexion impossible : '.$erreur);

            if (! $this->estInteractif()) {
                $this->conseil('Renseignez DB_HOST, DB_PORT, DB_USERNAME et DB_PASSWORD dans backend/.env, verifiez que MySQL est demarre,');
                $this->conseil('puis relancez : php artisan gestionhotel:installer (les identifiants vous seront alors demandes).');

                return false;
            }

            $this->demanderIdentifiants();
        }

        return false;
    }

    /**
     * Teste la connexion au SERVEUR MySQL (sans choisir de base, car la base centrale peut ne pas encore exister).
     *
     * @return string|null message d'erreur, ou null si la connexion fonctionne
     */
    private function testerConnexionServeur(): ?string
    {
        config(['database.connections.installation' => array_merge(
            config('database.connections.'.self::CONNEXION_CENTRALE),
            ['database' => 'information_schema'],
        )]);
        DB::purge('installation');

        try {
            DB::connection('installation')->getPdo();

            return null;
        } catch (Throwable $e) {
            return $e->getPrevious()?->getMessage() ?? $e->getMessage();
        }
    }

    /**
     * Demande les identifiants MySQL et les enregistre dans .env (jamais versionne).
     */
    private function demanderIdentifiants(): void
    {
        $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);

        $this->line('    Saisissez vos identifiants MySQL (ils seront enregistres uniquement dans backend/.env) :');
        $valeurs = [
            'DB_HOST' => $this->ask('    Hote', $cfg['host']),
            'DB_PORT' => $this->ask('    Port', (string) $cfg['port']),
            'DB_USERNAME' => $this->ask('    Utilisateur', $cfg['username']),
            'DB_PASSWORD' => (string) $this->secret('    Mot de passe'),
        ];

        FichierEnv::ecrire(base_path('.env'), $valeurs);

        config([
            'database.connections.'.self::CONNEXION_CENTRALE.'.host' => $valeurs['DB_HOST'],
            'database.connections.'.self::CONNEXION_CENTRALE.'.port' => $valeurs['DB_PORT'],
            'database.connections.'.self::CONNEXION_CENTRALE.'.username' => $valeurs['DB_USERNAME'],
            'database.connections.'.self::CONNEXION_CENTRALE.'.password' => $valeurs['DB_PASSWORD'],
        ]);
        DB::purge(self::CONNEXION_CENTRALE);
    }

    /**
     * Les questions ne sont posees que si un humain est devant un vrai terminal
     * (pas avec --no-interaction, ni quand la commande est lancee par composer ou un script).
     */
    private function estInteractif(): bool
    {
        return $this->input->isInteractive() && defined('STDIN') && stream_isatty(STDIN);
    }

    // ------------------------------------------------------------------
    // 4. Base centrale
    // ------------------------------------------------------------------

    private function creerBaseCentrale(): bool
    {
        $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);
        $nomBase = $cfg['database'];

        if (! preg_match('/^[A-Za-z0-9_]+$/', (string) $nomBase)) {
            $this->erreur("Nom de base invalide dans DB_DATABASE : \"{$nomBase}\" (lettres, chiffres et _ uniquement).");

            return false;
        }

        $existe = DB::connection('installation')->selectOne(
            'SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [$nomBase]
        );

        if ($existe) {
            $this->ok("Base {$nomBase} deja presente");

            return true;
        }

        try {
            DB::connection('installation')->statement(
                "CREATE DATABASE `{$nomBase}` CHARACTER SET `{$cfg['charset']}` COLLATE `{$cfg['collation']}`"
            );
        } catch (Throwable $e) {
            $this->erreur("Impossible de creer la base {$nomBase} : ".($e->getPrevious()?->getMessage() ?? $e->getMessage()));
            $this->conseil('L\'utilisateur MySQL doit avoir le droit CREATE (necessaire aussi pour creer la base de chaque hotel).');

            return false;
        }

        DB::purge(self::CONNEXION_CENTRALE);
        $this->ok("Base {$nomBase} creee");

        return true;
    }

    // ------------------------------------------------------------------
    // 5-6. Migrations
    // ------------------------------------------------------------------

    private function migrerBasesHotel(): bool
    {
        $nombre = tenancy()->query()->count();

        if ($nombre === 0) {
            $this->ok('Aucun hotel inscrit pour le moment');

            return true;
        }

        return $this->executer('tenants:migrate', [], "{$nombre} base(s) d'hotel a jour");
    }

    private function demarrerEssaisManquants(): bool
    {
        try {
            $nombre = app(AbonnementService::class)->demarrerEssaisManquants();
        } catch (Throwable $e) {
            $this->erreur($e->getMessage());

            return false;
        }

        $this->ok($nombre === 0
            ? 'Chaque hotel a un abonnement'
            : "{$nombre} hotel(s) sans abonnement : periode d'essai de ".AbonnementService::DUREE_ESSAI_JOURS.' jours offerte');

        return true;
    }

    /**
     * @param  array<string, mixed>  $parametres
     */
    private function executer(string $commande, array $parametres, ?string $messageSucces = null): bool
    {
        try {
            $code = Artisan::call($commande, $parametres + ['--no-interaction' => true]);
        } catch (Throwable $e) {
            $this->erreur($e->getMessage());

            return false;
        }

        $sortie = trim(Artisan::output());

        if ($code !== self::SUCCESS) {
            $this->erreur("La commande \"{$commande}\" a echoue :");
            $this->line($sortie);

            return false;
        }

        $this->ok($messageSucces ?? $this->resumer($sortie));

        return true;
    }

    private function resumer(string $sortie): string
    {
        $executees = preg_match_all('/\bDONE\b/', $sortie);

        if (str_contains($sortie, 'Nothing to migrate')) {
            return 'Deja a jour';
        }

        return $executees > 0 ? "{$executees} element(s) execute(s)" : 'OK';
    }

    // ------------------------------------------------------------------
    // Affichage
    // ------------------------------------------------------------------

    private function ok(string $message): void
    {
        $this->line("    <fg=green>OK</> {$message}");
    }

    private function erreur(string $message): void
    {
        $this->line("    <fg=red>ERREUR</> {$message}");
    }

    private function conseil(string $message): void
    {
        $this->line("    <fg=yellow>-></> {$message}");
    }
}
