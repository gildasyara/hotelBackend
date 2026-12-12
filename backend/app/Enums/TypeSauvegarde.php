<?php

namespace App\Enums;

/**
 * Origine d'une sauvegarde (M8). Elle fait partie du nom du fichier.
 */
enum TypeSauvegarde: string
{
    /** Demandee par l'administrateur, le gerant ou la commande gestionhotel:sauvegarder. */
    case MANUELLE = 'MANUELLE';
    /** Faite chaque nuit par le planificateur. */
    case AUTOMATIQUE = 'AUTOMATIQUE';
    /** Faite juste avant une restauration, pour pouvoir revenir en arriere. */
    case AVANT_RESTAURATION = 'AVANT_RESTAURATION';

    public function libelle(): string
    {
        return match ($this) {
            self::MANUELLE => 'Manuelle',
            self::AUTOMATIQUE => 'Automatique',
            self::AVANT_RESTAURATION => 'Avant restauration',
        };
    }

    /**
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
