<?php

namespace Database\Seeders;

use App\Models\central\Formule;
use Illuminate\Database\Seeder;

/**
 * Formules d'abonnement proposees par la plateforme (base CENTRALE), avec leurs valeurs de depart.
 * Une formule n'est creee que si elle n'existe pas : le prix et les limites reglees ensuite par
 * l'administrateur (ecran Formules) ne sont jamais ecrases, meme si l'installateur est relance.
 */
class FormuleSeeder extends Seeder
{
    /**
     * designation => [prixMensuel (FCFA), nombreChambresMax (null = illimite), nombreUtilisateursMax], a la creation
     */
    private const FORMULES = [
        'Basique' => [15000, 15, 2],
        'Standard' => [35000, 50, 5],
        'Premium' => [75000, null, 20],
    ];

    public function run(): void
    {
        foreach (self::FORMULES as $designation => [$prixMensuel, $nombreChambresMax, $nombreUtilisateursMax]) {
            Formule::firstOrCreate(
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
