<?php

namespace App\Enums;

/**
 * Etat d'une chambre (base hotel).
 */
enum EtatChambre: string
{
    case LIBRE = 'LIBRE';
    case OCCUPEE = 'OCCUPEE';
    case A_NETTOYER = 'A_NETTOYER';
    case EN_MAINTENANCE = 'EN_MAINTENANCE';

    /**
     * Libelle lisible a afficher dans l'interface.
     */
    public function libelle(): string
    {
        return match ($this) {
            self::LIBRE => 'Libre',
            self::OCCUPEE => 'Occupée',
            self::A_NETTOYER => 'À nettoyer',
            self::EN_MAINTENANCE => 'En maintenance',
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

    /**
     * Etats qu'un utilisateur peut choisir lui-meme.
     * OCCUPEE est pose et retire automatiquement par l'arrivee et le depart du client (M5).
     *
     * @return list<string>
     */
    public static function etatsManuels(): array
    {
        return [self::LIBRE->value, self::A_NETTOYER->value, self::EN_MAINTENANCE->value];
    }
}
