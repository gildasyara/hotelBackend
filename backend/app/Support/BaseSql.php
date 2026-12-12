<?php

namespace App\Support;

use Illuminate\Database\Connection;
use RuntimeException;

/**
 * Export et import d'une base complete en SQL, sans outil externe (pas de mysqldump) (M8).
 *
 * Format du fichier produit :
 *  - une instruction par ligne (les retours a la ligne des valeurs sont echappes) ;
 *  - uniquement DROP TABLE IF EXISTS, CREATE TABLE, INSERT INTO et CREATE [UNIQUE] INDEX ;
 *  - les lignes commencant par "--" sont des commentaires ;
 *  - MySQL : en tete et en fin, des commentaires executables "/*!40014 ..." (comme mysqldump) desactivent puis
 *    reactivent les cles etrangeres quand le fichier est rejoue a la main. L'import ci-dessous les ignore :
 *    il gere lui-meme les cles etrangeres.
 *
 * Fonctionne avec MySQL (production) et SQLite (tests automatiques).
 * Un fichier MySQL peut aussi etre rejoue a la main : mysql -u root -p nom_base < base.sql
 */
final class BaseSql
{
    /** Nombre de lignes regroupees dans un meme INSERT. */
    private const LIGNES_PAR_INSERT = 200;

    /** Seules instructions acceptees a l'import : un fichier modifie ne peut rien faire d'autre. */
    private const INSTRUCTIONS_AUTORISEES = '/^(DROP TABLE IF EXISTS |CREATE TABLE |INSERT INTO |CREATE (UNIQUE )?INDEX )/';

    private function __construct() {}

    /**
     * Ecrit toute la base de la connexion dans le flux ouvert $flux.
     *
     * @param  resource  $flux
     * @return int nombre de tables exportees
     */
    public static function exporter(Connection $connexion, $flux): int
    {
        $mysql = self::estMysql($connexion);
        $tables = self::tables($connexion);
        $index = [];

        fwrite($flux, '-- Gestion Hotel : sauvegarde SQL ('.$connexion->getDriverName().') du '.now()->toDateTimeString()."\n");
        if ($mysql) {
            fwrite($flux, "/*!40101 SET NAMES utf8mb4 */;\n/*!40014 SET FOREIGN_KEY_CHECKS=0 */;\n");
        }

        foreach ($tables as $table) {
            $q = self::nomProtege($table, $mysql);
            fwrite($flux, "\n-- Table {$table}\n");
            fwrite($flux, "DROP TABLE IF EXISTS {$q};\n");
            fwrite($flux, self::uneLigne(self::creation($connexion, $table, $mysql)).";\n");

            if (! $mysql) {
                $index = array_merge($index, self::indexSqlite($connexion, $table));
            }

            self::exporterLignes($connexion, $flux, $table, $mysql);
        }

        foreach ($index as $creationIndex) {
            fwrite($flux, self::uneLigne($creationIndex).";\n");
        }

        if ($mysql) {
            fwrite($flux, "\n/*!40014 SET FOREIGN_KEY_CHECKS=1 */;\n");
        }

        return count($tables);
    }

    /**
     * Remplace tout le contenu de la base par celui du fichier SQL (toutes les tables actuelles sont supprimees).
     * Le fichier est d'abord entierement verifie : s'il contient autre chose que des instructions autorisees,
     * rien n'est modifie.
     */
    public static function importer(Connection $connexion, string $cheminSql): void
    {
        self::verifierFichier($cheminSql);

        $schema = $connexion->getSchemaBuilder();
        $schema->disableForeignKeyConstraints();

        try {
            $mysql = self::estMysql($connexion);
            foreach (self::tables($connexion) as $table) {
                $connexion->unprepared('DROP TABLE '.self::nomProtege($table, $mysql));
            }

            $fichier = fopen($cheminSql, 'rb');
            try {
                while (($ligne = fgets($fichier)) !== false) {
                    $instruction = self::instruction($ligne);
                    if ($instruction !== null) {
                        $connexion->unprepared($instruction);
                    }
                }
            } finally {
                fclose($fichier);
            }
        } finally {
            $schema->enableForeignKeyConstraints();
        }
    }

    // ------------------------------------------------------------------

    private static function verifierFichier(string $cheminSql): void
    {
        $fichier = @fopen($cheminSql, 'rb');
        if ($fichier === false) {
            throw new RuntimeException('Fichier SQL illisible.');
        }

        try {
            $numero = 0;
            $instructions = 0;
            while (($ligne = fgets($fichier)) !== false) {
                $numero++;
                $instruction = self::instruction($ligne);
                if ($instruction === null) {
                    continue;
                }
                if (! preg_match(self::INSTRUCTIONS_AUTORISEES, $instruction)) {
                    throw new RuntimeException("Fichier SQL refusé : instruction non autorisée à la ligne {$numero}.");
                }
                $instructions++;
            }
            if ($instructions === 0) {
                throw new RuntimeException('Fichier SQL vide.');
            }
        } finally {
            fclose($fichier);
        }
    }

    /** L'instruction d'une ligne, sans le ";" final, ou null pour une ligne vide ou un commentaire (ignore). */
    private static function instruction(string $ligne): ?string
    {
        $ligne = rtrim($ligne, "\r\n");
        if (trim($ligne) === '' || str_starts_with($ligne, '--') || str_starts_with($ligne, '/*!')) {
            return null;
        }

        return str_ends_with($ligne, ';') ? substr($ligne, 0, -1) : $ligne;
    }

    /** @return list<string> */
    private static function tables(Connection $connexion): array
    {
        if (self::estMysql($connexion)) {
            $lignes = $connexion->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");

            $tables = array_map(fn ($ligne) => (string) array_values((array) $ligne)[0], $lignes);
        } else {
            $tables = array_map(
                fn ($ligne) => (string) $ligne->name,
                $connexion->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"),
            );
        }

        sort($tables);

        return $tables;
    }

    private static function creation(Connection $connexion, string $table, bool $mysql): string
    {
        if ($mysql) {
            $ligne = (array) $connexion->selectOne('SHOW CREATE TABLE '.self::nomProtege($table, true));

            return (string) $ligne['Create Table'];
        }

        return (string) $connexion->selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table])->sql;
    }

    /** @return list<string> */
    private static function indexSqlite(Connection $connexion, string $table): array
    {
        return array_map(
            fn ($ligne) => (string) $ligne->sql,
            $connexion->select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = ? AND sql IS NOT NULL", [$table]),
        );
    }

    /**
     * @param  resource  $flux
     */
    private static function exporterLignes(Connection $connexion, $flux, string $table, bool $mysql): void
    {
        $q = self::nomProtege($table, $mysql);
        $colonnes = null;
        $paquet = [];

        foreach ($connexion->table($table)->cursor() as $ligne) {
            $ligne = (array) $ligne;
            $colonnes ??= implode(', ', array_map(fn ($c) => self::nomProtege($c, $mysql), array_keys($ligne)));
            $paquet[] = '('.implode(', ', array_map(fn ($v) => self::valeur($v, $mysql), $ligne)).')';

            if (count($paquet) === self::LIGNES_PAR_INSERT) {
                fwrite($flux, "INSERT INTO {$q} ({$colonnes}) VALUES ".implode(', ', $paquet).";\n");
                $paquet = [];
            }
        }

        if ($paquet !== []) {
            fwrite($flux, "INSERT INTO {$q} ({$colonnes}) VALUES ".implode(', ', $paquet).";\n");
        }
    }

    /** Valeur ecrite en SQL, toujours sur une seule ligne. */
    private static function valeur(mixed $valeur, bool $mysql): string
    {
        if ($valeur === null) {
            return 'NULL';
        }
        if (is_bool($valeur)) {
            return $valeur ? '1' : '0';
        }
        if (is_int($valeur) || is_float($valeur)) {
            return (string) $valeur;
        }

        $texte = (string) $valeur;

        // Donnee binaire : ecrite en hexadecimal.
        if (! mb_check_encoding($texte, 'UTF-8')) {
            return $mysql ? '0x'.bin2hex($texte) : "X'".bin2hex($texte)."'";
        }

        if ($mysql) {
            return "'".strtr($texte, [
                '\\' => '\\\\',
                "'" => "\\'",
                "\n" => '\\n',
                "\r" => '\\r',
                "\0" => '\\0',
                "\x1a" => '\\Z',
            ])."'";
        }

        // SQLite n'a pas d'echappement par "\" : les retours a la ligne deviennent char(10) / char(13).
        return "'".strtr(str_replace("'", "''", $texte), [
            "\n" => "' || char(10) || '",
            "\r" => "' || char(13) || '",
        ])."'";
    }

    private static function nomProtege(string $nom, bool $mysql): string
    {
        return $mysql ? '`'.str_replace('`', '``', $nom).'`' : '"'.str_replace('"', '""', $nom).'"';
    }

    /** Les CREATE TABLE sont sur plusieurs lignes : on les ramene a une seule. */
    private static function uneLigne(string $sql): string
    {
        return trim((string) preg_replace('/\s*\R\s*/', ' ', $sql));
    }

    private static function estMysql(Connection $connexion): bool
    {
        return in_array($connexion->getDriverName(), ['mysql', 'mariadb'], true);
    }
}
