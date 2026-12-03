<?php

namespace App\Enums;

/**
 * Moyen de transport du client (fiche de police, base hotel).
 */
enum MoyenTransport: string
{
    case VOITURE = 'VOITURE';
    case MOTO = 'MOTO';
    case CAR = 'CAR';
    case AVION = 'AVION';
    case AUTRE = 'AUTRE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::VOITURE => 'Voiture',
            self::MOTO => 'Moto',
            self::CAR => 'Car',
            self::AVION => 'Avion',
            self::AUTRE => 'Autre',
        };
    }

    /**
     * Liste des valeurs (utile pour la validation : Rule::in(...)).
     *
     * @return list<string>
     */
    public static function valeurs(): array
    {
        return array_column(self::cases(), 'value');
    }
}
