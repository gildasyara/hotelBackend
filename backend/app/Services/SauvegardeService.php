<?php

namespace App\Services;

use App\Enums\TypeSauvegarde;
use App\Models\central\Societe;
use App\Support\BaseSql;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;
use ZipArchive;

/**
 * Sauvegarde et restauration des donnees (M8).
 *
 * Une sauvegarde est un fichier .zip qui contient :
 *  - sauvegarde.json : portee (hotel ou centrale), hotel, type, date, moteur de base ;
 *  - base.sql        : toute la base (voir App\Support\BaseSql) ;
 *  - fichiers/...    : pour un hotel, ses fichiers (logo...) : storage/hotel_<id>/app.
 *
 * Rangement : <dossier>/hotel_<idSociete>/AAAA-MM-JJ_HHMMSS_TYPE.zip et <dossier>/centrale/...
 * (dossier : config gestionhotel.sauvegardes.dossier).
 *
 * La base centrale (comptes, abonnements) n'est pas dans la sauvegarde d'un hotel : restaurer un hotel
 * ne touche qu'a ses donnees d'exploitation (chambres, clients, sejours...) et a ses fichiers.
 */
class SauvegardeService
{
    public const PORTEE_HOTEL = 'hotel';

    public const PORTEE_CENTRALE = 'centrale';

    private const APPLICATION = 'Gestion Hotel';

    private const FICHIER_INFOS = 'sauvegarde.json';

    private const FICHIER_BASE = 'base.sql';

    private const DOSSIER_FICHIERS = 'fichiers/';

    private const DOSSIER_CENTRALE = 'centrale';

    private const FORMAT_DATE = 'Y-m-d_His';

    /** Nom d'un fichier de sauvegarde : rien d'autre n'est accepte (pas de "../"). */
    private const MOTIF_NOM = '/^(\d{4}-\d{2}-\d{2}_\d{6})(_\d+)?_(MANUELLE|AUTOMATIQUE|AVANT_RESTAURATION)\.zip$/';

    /** Duree maximale d'une sauvegarde ou d'une restauration (verrou). */
    private const DUREE_VERROU_SECONDES = 1800;

    // ------------------------------------------------------------------
    // Sauvegarde
    // ------------------------------------------------------------------

    /**
     * @return array{nom: string, type: string, typeLibelle: string, date: string, taille: int}
     */
    public function sauvegarderHotel(Societe $societe, TypeSauvegarde $type = TypeSauvegarde::MANUELLE): array
    {
        return $this->avecVerrou($this->cleVerrou($societe), 60, fn () => $this->creerSauvegardeHotel($societe, $type));
    }

    /**
     * @return array{nom: string, type: string, typeLibelle: string, date: string, taille: int}
     */
    public function sauvegarderCentrale(TypeSauvegarde $type = TypeSauvegarde::MANUELLE): array
    {
        return $this->avecVerrou($this->cleVerrou(null), 60, fn () => $this->creerSauvegardeCentrale($type));
    }

    /**
     * Sauvegarde la base centrale puis chaque hotel. Un echec n'arrete pas les suivants.
     *
     * @param  (callable(string): void)|null  $suivi  appele avec le nom de chaque element sauvegarde
     * @return array{reussies: int, echecs: list<string>}
     */
    public function toutSauvegarder(TypeSauvegarde $type, ?callable $suivi = null): array
    {
        $reussies = 0;
        $echecs = [];

        $elements = ['Base centrale' => null];
        foreach (Societe::query()->orderBy('idSociete')->get() as $societe) {
            $elements[$societe->designation.' (n° '.$societe->idSociete.')'] = $societe;
        }

        foreach ($elements as $libelle => $societe) {
            try {
                $societe === null ? $this->sauvegarderCentrale($type) : $this->sauvegarderHotel($societe, $type);
                $reussies++;
                $suivi && $suivi($libelle);
            } catch (Throwable $e) {
                Log::error("Sauvegarde impossible : {$libelle}", ['exception' => $e]);
                $echecs[] = $libelle.' : '.$e->getMessage();
            }
        }

        return ['reussies' => $reussies, 'echecs' => $echecs];
    }

    // ------------------------------------------------------------------
    // Consultation
    // ------------------------------------------------------------------

    /**
     * Sauvegardes d'un hotel (ou de la base centrale si $societe est null), de la plus recente a la plus ancienne.
     *
     * @return list<array{nom: string, type: string, typeLibelle: string, date: string, taille: int}>
     */
    public function lister(?Societe $societe): array
    {
        $dossier = $this->dossier($societe);
        $sauvegardes = [];

        foreach (File::isDirectory($dossier) ? File::files($dossier) : [] as $fichier) {
            if (preg_match(self::MOTIF_NOM, $fichier->getFilename())) {
                $sauvegardes[] = $this->infos($fichier->getPathname());
            }
        }

        usort($sauvegardes, fn ($a, $b) => strcmp($b['nom'], $a['nom']));

        return $sauvegardes;
    }

    /**
     * Chemin complet d'une sauvegarde existante ; 404 si le nom est invalide ou le fichier absent.
     */
    public function chemin(?Societe $societe, string $nom): string
    {
        $chemin = $this->dossier($societe).DIRECTORY_SEPARATOR.$nom;

        if (! preg_match(self::MOTIF_NOM, $nom) || ! File::isFile($chemin)) {
            abort(Response::HTTP_NOT_FOUND, 'Sauvegarde introuvable.');
        }

        return $chemin;
    }

    /** Nom propose au telechargement, ex. sauvegarde_hotel-les-palmiers_2026-12-12_020000.zip */
    public function nomTelechargement(?Societe $societe, string $nom): string
    {
        $sujet = $societe === null ? 'centrale' : (str($societe->designation)->slug()->value() ?: 'hotel-'.$societe->idSociete);

        return 'sauvegarde_'.$sujet.'_'.substr($nom, 0, 17).'.zip';
    }

    // ------------------------------------------------------------------
    // Restauration
    // ------------------------------------------------------------------

    /**
     * Remplace les donnees de l'hotel par celles de la sauvegarde $nom.
     * Une sauvegarde AVANT_RESTAURATION est faite juste avant ; si la restauration echoue,
     * cette sauvegarde est remise en place automatiquement.
     *
     * @return array{nom: string, type: string, typeLibelle: string, date: string, taille: int} la sauvegarde de securite
     */
    public function restaurerHotel(Societe $societe, string $nom): array
    {
        $chemin = $this->chemin($societe, $nom);

        return $this->avecVerrou($this->cleVerrou($societe), 0, function () use ($societe, $chemin) {
            $this->verifierArchive($chemin, $societe);
            $this->creerBaseSiAbsente($societe);
            $securite = $this->creerSauvegardeHotel($societe, TypeSauvegarde::AVANT_RESTAURATION);

            try {
                $this->appliquerHotel($societe, $chemin);
            } catch (Throwable $e) {
                $this->revenirEnArriere(fn () => $this->appliquerHotel($societe, $this->chemin($societe, $securite['nom'])), $e);
            }

            return $securite;
        });
    }

    /**
     * Remplace la base centrale (comptes, abonnements...) : uniquement depuis la commande gestionhotel:restaurer.
     *
     * @return array{nom: string, type: string, typeLibelle: string, date: string, taille: int} la sauvegarde de securite
     */
    public function restaurerCentrale(string $nom): array
    {
        $chemin = $this->chemin(null, $nom);

        return $this->avecVerrou($this->cleVerrou(null), 0, function () use ($chemin) {
            $this->verifierArchive($chemin, null);
            $securite = $this->creerSauvegardeCentrale(TypeSauvegarde::AVANT_RESTAURATION);

            try {
                $this->appliquerCentrale($chemin);
            } catch (Throwable $e) {
                $this->revenirEnArriere(fn () => $this->appliquerCentrale($this->chemin(null, $securite['nom'])), $e);
            }

            return $securite;
        });
    }

    // ------------------------------------------------------------------
    // Conservation
    // ------------------------------------------------------------------

    /**
     * Supprime les sauvegardes plus anciennes que la duree de conservation.
     * La plus recente de chaque hotel (et de la base centrale) est toujours gardee.
     *
     * @return int nombre de fichiers supprimes
     */
    public function purger(): int
    {
        $limite = now()->subDays(max(1, (int) config('gestionhotel.sauvegardes.conservationJours')));
        $supprimees = 0;

        foreach (File::isDirectory($this->racine()) ? File::directories($this->racine()) : [] as $dossier) {
            $noms = array_values(array_filter(
                array_map(fn ($f) => $f->getFilename(), File::files($dossier)),
                fn ($nom) => preg_match(self::MOTIF_NOM, $nom),
            ));
            rsort($noms);

            foreach (array_slice($noms, 1) as $nom) {
                if ($this->dateDuNom($nom)->lt($limite)) {
                    File::delete($dossier.DIRECTORY_SEPARATOR.$nom);
                    $supprimees++;
                }
            }
        }

        return $supprimees;
    }

    // ------------------------------------------------------------------
    // Creation des archives
    // ------------------------------------------------------------------

    private function creerSauvegardeHotel(Societe $societe, TypeSauvegarde $type): array
    {
        [$sql, $tables, $moteur] = $societe->run(fn () => $this->exporterBase(DB::connection('tenant')));
        $fichiers = $societe->run(fn () => storage_path('app'));

        return $this->creerArchive($this->dossier($societe), $type, $sql, [
            'portee' => self::PORTEE_HOTEL,
            'idSociete' => $societe->idSociete,
            'hotel' => $societe->designation,
            'tables' => $tables,
            'moteur' => $moteur,
        ], $fichiers);
    }

    private function creerSauvegardeCentrale(TypeSauvegarde $type): array
    {
        [$sql, $tables, $moteur] = $this->exporterBase($this->connexionCentrale());

        return $this->creerArchive($this->dossier(null), $type, $sql, [
            'portee' => self::PORTEE_CENTRALE,
            'tables' => $tables,
            'moteur' => $moteur,
        ]);
    }

    /**
     * @return array{0: string, 1: int, 2: string} fichier SQL temporaire, nombre de tables, moteur
     */
    private function exporterBase($connexion): array
    {
        $sql = $this->fichierTemporaire();
        $flux = fopen($sql, 'wb');
        try {
            $tables = BaseSql::exporter($connexion, $flux);
        } finally {
            fclose($flux);
        }

        return [$sql, $tables, $connexion->getDriverName()];
    }

    /**
     * Assemble le .zip (ecrit sous un nom provisoire puis renomme : jamais de sauvegarde a moitie ecrite).
     */
    private function creerArchive(string $dossier, TypeSauvegarde $type, string $sql, array $infos, ?string $dossierFichiers = null): array
    {
        File::ensureDirectoryExists($dossier);
        $date = now();
        $nom = $this->nomLibre($dossier, $date, $type);
        $chemin = $dossier.DIRECTORY_SEPARATOR.$nom;
        $provisoire = $chemin.'.partiel';

        try {
            $zip = new ZipArchive;
            if ($zip->open($provisoire, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Impossible de créer le fichier de sauvegarde.');
            }

            $zip->addFromString(self::FICHIER_INFOS, json_encode([
                'application' => self::APPLICATION,
                'versionFormat' => 1,
                ...$infos,
                'type' => $type->value,
                'date' => $date->toJSON(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $zip->addFile($sql, self::FICHIER_BASE);

            if ($dossierFichiers !== null && File::isDirectory($dossierFichiers)) {
                $this->ajouterDossier($zip, $dossierFichiers);
            }

            if (! $zip->close()) {
                throw new RuntimeException('Impossible d\'écrire le fichier de sauvegarde.');
            }

            File::move($provisoire, $chemin);
        } finally {
            File::delete([$sql, $provisoire]);
        }

        return $this->infos($chemin);
    }

    private function ajouterDossier(ZipArchive $zip, string $dossier): void
    {
        $iterateur = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterateur as $fichier) {
            if ($fichier->isFile()) {
                $relatif = str_replace('\\', '/', substr($fichier->getPathname(), strlen($dossier) + 1));
                $zip->addFile($fichier->getPathname(), self::DOSSIER_FICHIERS.$relatif);
            }
        }
    }

    private function nomLibre(string $dossier, Carbon $date, TypeSauvegarde $type): string
    {
        $base = $date->format(self::FORMAT_DATE);
        $nom = "{$base}_{$type->value}.zip";

        for ($n = 2; File::exists($dossier.DIRECTORY_SEPARATOR.$nom); $n++) {
            $nom = "{$base}_{$n}_{$type->value}.zip";
        }

        return $nom;
    }

    // ------------------------------------------------------------------
    // Application d'une archive
    // ------------------------------------------------------------------

    /**
     * Verifie que l'archive est bien une sauvegarde de cet hotel (ou de la base centrale),
     * faite avec le meme moteur de base.
     */
    private function verifierArchive(string $chemin, ?Societe $societe): void
    {
        $zip = $this->ouvrirArchive($chemin);
        $infos = json_decode((string) $zip->getFromName(self::FICHIER_INFOS), true);
        $contientBase = $zip->locateName(self::FICHIER_BASE) !== false;
        $zip->close();

        $porteeAttendue = $societe === null ? self::PORTEE_CENTRALE : self::PORTEE_HOTEL;
        $moteur = $societe === null
            ? $this->connexionCentrale()->getDriverName()
            : $societe->run(fn () => DB::connection('tenant')->getDriverName());

        $valide = is_array($infos) && $contientBase
            && ($infos['application'] ?? null) === self::APPLICATION
            && ($infos['portee'] ?? null) === $porteeAttendue
            && ($societe === null || (int) ($infos['idSociete'] ?? 0) === $societe->idSociete)
            && ($infos['moteur'] ?? null) === $moteur;

        if (! $valide) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Ce fichier n\'est pas une sauvegarde valide de '
                .($societe === null ? 'la base centrale.' : 'cet hôtel.'));
        }
    }

    /**
     * Serveur reinstalle : apres la restauration de la base centrale, les hotels existent mais pas leurs bases.
     * On cree alors une base vide, que la restauration remplit.
     */
    private function creerBaseSiAbsente(Societe $societe): void
    {
        $gestionnaire = $societe->database()->manager();

        if (! $gestionnaire->databaseExists((string) $societe->database()->getName())) {
            $gestionnaire->createDatabase($societe);
        }
    }

    private function appliquerHotel(Societe $societe, string $chemin): void
    {
        $zip = $this->ouvrirArchive($chemin);
        $sql = $this->extraireBase($zip);

        try {
            $societe->run(fn () => BaseSql::importer(DB::connection('tenant'), $sql));
        } finally {
            File::delete($sql);
        }

        // Une sauvegarde ancienne est mise a niveau avec les migrations ajoutees depuis.
        Artisan::call('tenants:migrate', ['--tenants' => [$societe->getTenantKey()], '--force' => true]);

        $dossierFichiers = $societe->run(fn () => storage_path('app'));
        $this->restaurerFichiers($zip, $dossierFichiers);
        $zip->close();

        $this->recalerLogo($societe, $dossierFichiers);
    }

    /**
     * Le logo est un fichier de l'hotel mais sa reference est dans la base centrale (societe.logo) :
     * apres une restauration, elle doit designer le logo restaure (ou aucun).
     */
    private function recalerLogo(Societe $societe, string $dossierFichiers): void
    {
        $logos = File::isDirectory($dossierFichiers.DIRECTORY_SEPARATOR.Societe::DOSSIER_LOGO)
            ? File::files($dossierFichiers.DIRECTORY_SEPARATOR.Societe::DOSSIER_LOGO)
            : [];

        $societe->logo = $logos === [] ? null : Societe::DOSSIER_LOGO.'/'.$logos[0]->getFilename();
        $societe->save();
    }

    private function appliquerCentrale(string $chemin): void
    {
        $zip = $this->ouvrirArchive($chemin);
        $sql = $this->extraireBase($zip);
        $zip->close();

        try {
            BaseSql::importer($this->connexionCentrale(), $sql);
        } finally {
            File::delete($sql);
        }

        Artisan::call('migrate', ['--force' => true]);
    }

    /** Remplace les fichiers de l'hotel par ceux de l'archive. */
    private function restaurerFichiers(ZipArchive $zip, string $destination): void
    {
        File::deleteDirectory($destination);
        File::ensureDirectoryExists($destination);

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entree = (string) $zip->getNameIndex($i);
            if (! str_starts_with($entree, self::DOSSIER_FICHIERS) || str_ends_with($entree, '/')) {
                continue;
            }

            $relatif = substr($entree, strlen(self::DOSSIER_FICHIERS));
            // Aucun chemin ne doit sortir du dossier de l'hotel.
            if ($relatif === '' || str_contains($relatif, '..') || str_contains($relatif, '\\') || str_contains($relatif, ':')
                || str_starts_with($relatif, '/')) {
                continue;
            }

            $cible = $destination.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relatif);
            File::ensureDirectoryExists(dirname($cible));

            $source = $zip->getStream($entree);
            $sortie = fopen($cible, 'wb');
            stream_copy_to_stream($source, $sortie);
            fclose($sortie);
            fclose($source);
        }
    }

    private function extraireBase(ZipArchive $zip): string
    {
        $source = $zip->getStream(self::FICHIER_BASE);
        if ($source === false) {
            throw new RuntimeException('La sauvegarde ne contient pas de base.');
        }

        $sql = $this->fichierTemporaire();
        $sortie = fopen($sql, 'wb');
        stream_copy_to_stream($source, $sortie);
        fclose($sortie);
        fclose($source);

        return $sql;
    }

    private function ouvrirArchive(string $chemin): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($chemin, ZipArchive::RDONLY) !== true) {
            abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Le fichier de sauvegarde est illisible ou abîmé.');
        }

        return $zip;
    }

    /**
     * La restauration a echoue : on remet la sauvegarde de securite puis on signale l'erreur.
     *
     * @return never
     */
    private function revenirEnArriere(callable $remettre, Throwable $erreur): void
    {
        Log::error('Restauration echouee', ['exception' => $erreur]);

        try {
            $remettre();
        } catch (Throwable $e) {
            Log::critical('Retour en arriere impossible apres une restauration echouee', ['exception' => $e]);

            throw new HttpException(Response::HTTP_INTERNAL_SERVER_ERROR, 'La restauration a échoué et les données '
                .'d\'avant n\'ont pas pu être remises automatiquement. Utilisez la sauvegarde « Avant restauration ».', $erreur);
        }

        // HttpException : son message est montre a l'utilisateur, meme en production.
        throw new HttpException(Response::HTTP_INTERNAL_SERVER_ERROR,
            'La restauration a échoué ; les données d\'avant ont été remises en place.', $erreur);
    }

    // ------------------------------------------------------------------
    // Outils
    // ------------------------------------------------------------------

    /**
     * Une seule sauvegarde ou restauration a la fois pour un meme hotel.
     */
    private function avecVerrou(string $cle, int $attenteSecondes, callable $action): mixed
    {
        $verrou = Cache::lock($cle, self::DUREE_VERROU_SECONDES);

        try {
            $obtenu = $attenteSecondes > 0 ? $verrou->block($attenteSecondes) : $verrou->get();
        } catch (LockTimeoutException) {
            $obtenu = false;
        }

        if (! $obtenu) {
            abort(Response::HTTP_CONFLICT, 'Une sauvegarde ou une restauration est déjà en cours. Réessayez dans quelques minutes.');
        }

        // Sous PHP-FPM, un script est arrete apres 30 s par defaut : trop court pour un gros hotel.
        @set_time_limit(self::DUREE_VERROU_SECONDES);

        try {
            return $action();
        } finally {
            $verrou->release();
        }
    }

    private function cleVerrou(?Societe $societe): string
    {
        return 'sauvegarde:'.($societe === null ? self::DOSSIER_CENTRALE : 'hotel_'.$societe->idSociete);
    }

    private function racine(): string
    {
        return rtrim((string) config('gestionhotel.sauvegardes.dossier'), '/\\');
    }

    private function dossier(?Societe $societe): string
    {
        return $this->racine().DIRECTORY_SEPARATOR.($societe === null ? self::DOSSIER_CENTRALE : 'hotel_'.$societe->idSociete);
    }

    /**
     * @return array{nom: string, type: string, typeLibelle: string, date: string, taille: int}
     */
    private function infos(string $chemin): array
    {
        $nom = basename($chemin);
        preg_match(self::MOTIF_NOM, $nom, $parties);
        $type = TypeSauvegarde::from($parties[3]);

        return [
            'nom' => $nom,
            'type' => $type->value,
            'typeLibelle' => $type->libelle(),
            'date' => $this->dateDuNom($nom)->toJSON(),
            'taille' => (int) File::size($chemin),
        ];
    }

    private function dateDuNom(string $nom): Carbon
    {
        return Carbon::createFromFormat(self::FORMAT_DATE, substr($nom, 0, 17), 'UTC');
    }

    private function connexionCentrale()
    {
        return DB::connection(config('tenancy.database.central_connection'));
    }

    private function fichierTemporaire(): string
    {
        return tempnam(sys_get_temp_dir(), 'gh_sauvegarde_');
    }
}
