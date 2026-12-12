<?php

namespace App\Http\Resources;

use App\Models\hotel\PaiementOccupation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Versement d'un sejour (montant negatif : remboursement).
 *
 * @mixin PaiementOccupation
 */
class PaiementOccupationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idPaiementOccupation' => $this->idPaiementOccupation,
            'datePaiement' => $this->datePaiement?->toIso8601String(),
            'montant' => (float) $this->montant,
            'modePaiement' => $this->modePaiement->value,
            'modePaiementLibelle' => $this->modePaiement->libelle(),
            'libelle' => $this->libelle,
        ];
    }
}
