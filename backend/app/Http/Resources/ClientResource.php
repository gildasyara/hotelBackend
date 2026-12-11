<?php

namespace App\Http\Resources;

use App\Models\hotel\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Fiche client, avec le nombre de reservations et de sejours quand ils ont ete comptes.
 *
 * @mixin Client
 */
class ClientResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'idClient' => $this->idClient,
            'nomPrenom' => $this->nomPrenom,
            'dateNaissance' => $this->dateNaissance?->toDateString(),
            'lieuNaissance' => $this->lieuNaissance,
            'nationalite' => $this->nationalite,
            'profession' => $this->profession,
            'adresse' => $this->adresse,
            'telephone' => $this->telephone,
            'typePiece' => $this->typePiece?->value,
            'typePieceLibelle' => $this->typePiece?->libelle(),
            'numeroPiece' => $this->numeroPiece,
            'dateDelivrancePiece' => $this->dateDelivrancePiece?->toDateString(),
            'lieuDelivrancePiece' => $this->lieuDelivrancePiece,
            'nombreReservations' => $this->whenCounted('reservations'),
            'nombreOccupations' => $this->whenCounted('occupations'),
            'dateCreation' => $this->dateCreation?->toIso8601String(),
        ];
    }
}
