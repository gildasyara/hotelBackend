<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Numeros lisibles attribues par annee : RES-2026-00001, SEJ-2026-00001...
 * La numerotation recommence a 1 chaque annee. L'unicite est garantie par un index unique en base.
 */
class Numerotation
{
    /** Nombre de chiffres du compteur. */
    public const CHIFFRES = 5;

    /**
     * @param  class-string<Model>  $modele
     */
    public static function prochain(string $modele, string $colonne, string $prefixe): string
    {
        $debut = $prefixe.'-'.Carbon::today()->year.'-';

        $dernier = $modele::query()
            ->where($colonne, 'like', $debut.'%')
            ->orderByDesc($colonne)
            ->value($colonne);

        $suivant = $dernier === null ? 1 : ((int) substr($dernier, strlen($debut))) + 1;

        return $debut.str_pad((string) $suivant, self::CHIFFRES, '0', STR_PAD_LEFT);
    }
}
