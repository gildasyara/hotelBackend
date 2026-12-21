<?php

namespace App\Http\Resources;

use App\Models\central\PaiementAbonnement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Paiement d'un abonnement. L'administrateur qui l'a saisi n'est visible que dans l'espace administrateur.
 *
 * @mixin PaiementAbonnement
 */
class PaiementAbonnementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idPaiementAbonnement' => $this->idPaiementAbonnement,
            'datePaiement' => $this->datePaiement->toIso8601String(),
            'montant' => (float) $this->montant,
            'modePaiement' => $this->modePaiement->value,
            'modePaiementLibelle' => $this->modePaiement->libelle(),
            'reference' => $this->reference,
            'saisiPar' => $this->whenLoaded('administrateur', fn () => $this->administrateur?->nomPrenom),
            // Paye en ligne par le gerant (Orange Money, Moov Money).
            'enLigne' => $this->whenLoaded('transaction', fn () => $this->transaction !== null),
        ];
    }
}
