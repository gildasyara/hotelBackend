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
 *  3. verifie la connexion MySQL avec les identifiants de .env ; si MySQL les refuse et que la
 *     commande tourne dans un terminal, demande l'utilisateur et le mot de passe (3 essais) et
 *     n'ecrit .env que si la connexion reussit ;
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

    /** Nombre de saisies de l'utilisateur et du mot de passe MySQL avant d'abandonner. */
    private const ESSAIS_IDENTIFIANTS = 3;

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
            'Formules d\'abonnement' => fn () => $this->executer('db:seed', ['--force' => true], 'Formules presentes (prix et limites conserves)'),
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

    /**
     * Connexion au serveur MySQL avec les identifiants de .env.
     * S'ils sont refuses (et seulement dans ce cas), l'utilisateur et le mot de passe sont demandes,
     * chaque saisie est testee, et .env n'est modifie qu'apres une connexion reussie.
     */
    private function verifierConnexionMysql(): bool
    {
        $erreur = $this->testerConnexionServeur();
        if ($erreur === null) {
            return $this->connexionMysqlReussie();
        }

        $this->afficherErreurMysql($erreur);

        // MySQL injoignable : un autre mot de passe n'y changerait rien.
        if (! $this->estAccesRefuse($erreur)) {
            return false;
        }

        if (! $this->estInteractif()) {
            $this->conseil('Ouvrez backend/.env, renseignez DB_USERNAME et DB_PASSWORD (entre guillemets),');
            $this->conseil('puis relancez : php artisan gestionhotel:installer');
            $this->conseil('(lancee ainsi, directement, la commande peut aussi vous demander l\'utilisateur et le mot de passe).');

            return false;
        }

        for ($tentative = 1; $tentative <= self::ESSAIS_IDENTIFIANTS; $tentative++) {
            $identifiants = $this->demanderIdentifiants($tentative);
            $erreur = $this->testerConnexionServeur();

            if ($erreur === null) {
                FichierEnv::ecrire(base_path('.env'), $identifiants);
                $this->ok('Identifiants enregistres dans backend/.env');

                return $this->connexionMysqlReussie();
            }

            $this->afficherErreurMysql($erreur);
            if (! $this->estAccesRefuse($erreur)) {
                return false;
            }
        }

        $this->conseil(self::ESSAIS_IDENTIFIANTS.' essais sans succes : backend/.env n\'a pas ete modifie.');
        $this->conseil('Verifiez le mot de passe (par exemple en vous connectant avec MySQL Workbench), ou ecrivez-le');
        $this->conseil('directement dans backend/.env : DB_PASSWORD="votre_mot_de_passe", puis relancez la commande.');

        return false;
    }

    private function connexionMysqlReussie(): bool
    {
        $version = DB::connection('installation')->selectOne('SELECT VERSION() AS v')->v;
        if (version_compare($version, self::VERSION_MYSQL_MIN, '<')) {
            $this->warn("    MySQL {$version} detecte : MySQL ".self::VERSION_MYSQL_MIN.' ou plus est recommande.');
        }
        $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);
        $this->ok("MySQL {$version} ({$cfg['username']}@{$cfg['host']}:{$cfg['port']})");

        return true;
    }

    /** MySQL repond mais refuse l'utilisateur ou le mot de passe (erreur 1045). */
    private function estAccesRefuse(string $erreur): bool
    {
        return str_contains($erreur, '1045');
    }

    private function afficherErreurMysql(string $erreur): void
    {
        $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);

        if ($this->estAccesRefuse($erreur)) {
            $this->erreur("MySQL refuse l'utilisateur \"{$cfg['username']}\" ou son mot de passe.");

            return;
        }

        $this->erreur("MySQL ne repond pas sur {$cfg['host']}:{$cfg['port']} ({$erreur}).");
        $this->conseil('Verifiez que MySQL est demarre, et DB_HOST / DB_PORT dans backend/.env');
        $this->conseil('(en general DB_HOST=127.0.0.1 et DB_PORT=3306), puis relancez : php artisan gestionhotel:installer');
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
     * Demande l'utilisateur et le mot de passe MySQL (l'adresse et le port restent ceux de .env).
     * Ils ne sont enregistres dans .env qu'apres une connexion reussie.
     *
     * @return array{DB_USERNAME: string, DB_PASSWORD: string}
     */
    private function demanderIdentifiants(int $tentative): array
    {
        $cfg = config('database.connections.'.self::CONNEXION_CENTRALE);

        $this->newLine();
        $this->line("    Identifiants MySQL (essai {$tentative} sur ".self::ESSAIS_IDENTIFIANTS.") pour le serveur {$cfg['host']}:{$cfg['port']}.");
        $this->line('    Ils seront enregistres uniquement dans backend/.env, si la connexion reussit.');

        $identifiants = [
            'DB_USERNAME' => trim((string) $this->ask('    Utilisateur MySQL', $cfg['username'] ?: 'root')),
            'DB_PASSWORD' => (string) $this->secret('    Mot de passe MySQL (la saisie reste invisible, c\'est normal ; Entree pour valider)'),
        ];

        config([
            'database.connections.'.self::CONNEXION_CENTRALE.'.username' => $identifiants['DB_USERNAME'],
            'database.connections.'.self::CONNEXION_CENTRALE.'.password' => $identifiants['DB_PASSWORD'],
        ]);
        DB::purge(self::CONNEXION_CENTRALE);

        return $identifiants;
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
