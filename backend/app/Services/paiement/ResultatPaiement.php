<?php

namespace App\Services\paiement;

/**
 * Reponse de l'operateur : paiement accepte (avec son numero de transaction) ou refuse (avec le motif).
 */
final readonly class ResultatPaiement
{
    private function __construct(
        public bool $reussi,
        public ?string $referenceOperateur,
        public ?string $message,
    ) {}

    public static function accepte(string $referenceOperateur): self
    {
        return new self(true, $referenceOperateur, null);
    }

    public static function refuse(string $message, ?string $referenceOperateur = null): self
    {
        return new self(false, $referenceOperateur, $message);
    }
}
