<?php

namespace Database\Seeders;

use App\Models\central\Formule;
use Illuminate\Database\Seeder;

/**
 * Formules d'abonnement proposees par la plateforme (base CENTRALE).
 * Idempotent : peut etre relance sans creer de doublons.
 */
class FormuleSeeder extends Seeder
{
    /**
     * designation => [prixMensuel (FCFA), nombreChambresMax (null = illimite), nombreUtilisateursMax]
     */
    private const FORMULES = [
        'Basique' => [15000, 15, 2],
        'Standard' => [35000, 50, 5],
        'Premium' => [75000, null, 20],
    ];

    public function run(): void
    {
        foreach (self::FORMULES as $designation => [$prixMensuel, $nombreChambresMax, $nombreUtilisateursMax]) {
            Formule::updateOrCreate(
                ['designation' => $designation],
                [
                    'prixMensuel' => $prixMensuel,
                    'nombreChambresMax' => $nombreChambresMax,
                    'nombreUtilisateursMax' => $nombreUtilisateursMax,
                ],
            );
        }
    }
}
