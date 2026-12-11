<?php

namespace App\Http\Resources;

use App\Models\hotel\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Reservation telle que renvoyee par l'API, avec le client et la chambre quand ils sont charges.
 *
 * @mixin Reservation
 */
class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idReservation' => $this->idReservation,
            'numeroReservation' => $this->numeroReservation,
            'dateReservation' => $this->dateReservation?->toDateString(),
            'dateArriveePrevue' => $this->dateArriveePrevue?->toDateString(),
            'heureArriveePrevue' => $this->heure($this->heureArriveePrevue),
            'dateDepartPrevue' => $this->dateDepartPrevue?->toDateString(),
            'heureDepartPrevue' => $this->heure($this->heureDepartPrevue),
            'nombreNuitees' => $this->nombreNuitees,
            'nombrePersonnes' => $this->nombrePersonnes,
            'prixNuitee' => (float) $this->prixNuitee,
            'montantTotal' => (float) $this->montantTotal,
            'avancePayee' => (float) $this->avancePayee,
            'resteAPayer' => (float) $this->resteAPayer,
            'modePaiement' => $this->modePaiement?->value,
            'modePaiementLibelle' => $this->modePaiement?->libelle(),
            'statut' => $this->statut->value,
            'statutLibelle' => $this->statut->libelle(),
            // En attente ou confirmee : encore modifiable et annulable.
            'modifiable' => $this->statut->estActif(),
            'idClient' => $this->idClient,
            'idChambre' => $this->idChambre,
            'client' => new ClientResource($this->whenLoaded('client')),
            'chambre' => new ChambreResource($this->whenLoaded('chambre')),
            'dateCreation' => $this->dateCreation?->toIso8601String(),
        ];
    }

    /** "14:30:00" -> "14:30" */
    private function heure(?string $heure): ?string
    {
        return $heure === null ? null : substr($heure, 0, 5);
    }
}
