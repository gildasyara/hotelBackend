<?php

namespace App\Support;

/**
 * Ecriture sure de variables dans un fichier .env.
 *
 * Les valeurs sont entourees de guillemets lorsque c'est necessaire, pour qu'un mot de passe
 * contenant @, $, #, espaces ou guillemets soit relu a l'identique par Laravel.
 */
class FichierEnv
{
    /**
     * Remplace (ou ajoute a la fin) les variables donnees.
     *
     * @param  array<string, string>  $valeurs
     */
    public static function ecrire(string $chemin, array $valeurs): void
    {
        $contenu = file_get_contents($chemin);

        foreach ($valeurs as $cle => $valeur) {
            $ligne = $cle.'='.self::formaterValeur($valeur);
            $motif = '/^'.preg_quote($cle, '/').'=.*$/m';

            $contenu = preg_match($motif, $contenu)
                ? preg_replace_callback($motif, fn () => $ligne, $contenu)
                : rtrim($contenu).PHP_EOL.$ligne.PHP_EOL;
        }

        file_put_contents($chemin, $contenu);
    }

    public static function formaterValeur(string $valeur): string
    {
        if ($valeur === '' || preg_match('/^[A-Za-z0-9_.\-\/:]+$/', $valeur)) {
            return $valeur;
        }

        // Guillemets simples : valeur prise telle quelle (ni $, ni #, ni \ interpretes).
        if (! str_contains($valeur, "'")) {
            return "'".$valeur."'";
        }

        // Sinon guillemets doubles, avec echappement de \, " et $.
        return '"'.str_replace(['\\', '"', '$'], ['\\\\', '\\"', '\\$'], $valeur).'"';
    }
}
