<?php

namespace App\Support;

/**
 * Mot de passe provisoire, a dicter au telephone ou a envoyer par SMS : 10 caracteres, lettres et
 * chiffres, sans les caracteres qui se confondent (0 et O, 1, l et I).
 * Il respecte les regles des mots de passe (8 caracteres minimum, lettres et chiffres).
 */
final class MotDePasseProvisoire
{
    private const LONGUEUR = 10;

    private const LETTRES = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';

    private const CHIFFRES = '23456789';

    public static function generer(): string
    {
        // Au moins 2 lettres et 2 chiffres, le reste au hasard, puis melange.
        $caracteres = [
            self::tirer(self::LETTRES), self::tirer(self::LETTRES),
            self::tirer(self::CHIFFRES), self::tirer(self::CHIFFRES),
        ];
        while (count($caracteres) < self::LONGUEUR) {
            $caracteres[] = self::tirer(self::LETTRES.self::CHIFFRES);
        }

        // Melange de Fisher-Yates avec random_int (aleatoire cryptographique).
        for ($i = count($caracteres) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$caracteres[$i], $caracteres[$j]] = [$caracteres[$j], $caracteres[$i]];
        }

        return implode('', $caracteres);
    }

    private static function tirer(string $alphabet): string
    {
        return $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
}
