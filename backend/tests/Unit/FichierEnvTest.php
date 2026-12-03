<?php

namespace Tests\Unit;

use App\Support\FichierEnv;
use Dotenv\Dotenv;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Un mot de passe saisi dans l'installateur doit etre relu A L'IDENTIQUE par Laravel.
 */
class FichierEnvTest extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function valeursDifficiles(): array
    {
        return [
            'vide' => [''],
            'simple' => ['root'],
            'arobase' => ['Mot@dePasse2026'],
            'dollar' => ['a$b${HOME}c'],
            'diese' => ['avant#apres'],
            'espaces' => ['mot de passe'],
            'guillemet simple' => ["l'hotel"],
            'guillemet simple et dollar' => ["l'h\$tel"],
            'guillemet double' => ['dit "bonjour"'],
            'antislash' => ['C:\\dossier\\fichier'],
            'tout melange' => ["a'b\"c\$d#e@f\\g h"],
        ];
    }

    #[DataProvider('valeursDifficiles')]
    public function test_une_valeur_ecrite_est_relue_a_l_identique(string $valeur): void
    {
        $fichier = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($fichier, "APP_NAME=Test\nDB_PASSWORD=\nDB_HOST=127.0.0.1\n");

        FichierEnv::ecrire($fichier, ['DB_PASSWORD' => $valeur]);
        $relu = Dotenv::parse(file_get_contents($fichier));
        unlink($fichier);

        $this->assertSame($valeur, $relu['DB_PASSWORD']);
        $this->assertSame('127.0.0.1', $relu['DB_HOST'], 'Les autres variables ne doivent pas etre modifiees');
    }

    public function test_une_variable_absente_est_ajoutee(): void
    {
        $fichier = tempnam(sys_get_temp_dir(), 'env');
        file_put_contents($fichier, "APP_NAME=Test\n");

        FichierEnv::ecrire($fichier, ['DB_PORT' => '3307']);
        $relu = Dotenv::parse(file_get_contents($fichier));
        unlink($fichier);

        $this->assertSame('3307', $relu['DB_PORT']);
        $this->assertSame('Test', $relu['APP_NAME']);
    }
}
