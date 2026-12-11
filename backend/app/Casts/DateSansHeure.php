<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Colonne DATE : lue comme une date Carbon (a minuit), enregistree au format "2026-12-24".
 *
 * Le cast "date" de Laravel enregistre "2026-12-24 00:00:00" : sans effet sur MySQL (colonne DATE),
 * mais il fausse les comparaisons de dates sous SQLite (base des tests).
 */
class DateSansHeure implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? null : Carbon::parse($value)->toDateString();
    }
}
