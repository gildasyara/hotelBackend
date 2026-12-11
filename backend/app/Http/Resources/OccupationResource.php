<?php

namespace App\Http\Resources;

use App\Models\hotel\Occupation;
use App\Services\OccupationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Sejour tel que renvoye par l'API.
 *
 * En cours : nombreNuitees / montantTotal sont ceux de la duree prevue, et "auDepart" donne
 * ce que coute le sejour si le client part aujourd'hui. Termine : valeurs facturees.
 *
 * @mixin Occupation
 */
class OccupationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $enCours = $this->estEnCours();

        return [
            'idOccupation' => $this->idOccupation,
            'numeroOccupation' => $this->numeroOccupation,
            'enCours' => $enCours,
            'dateArrivee' => $this->dateArrivee->toDateString(),
            'heureArrivee' => substr((string) $this->heureArrivee, 0, 5),
            'dateDepartPrevue' => $this->dateDepartPrevue()->toDateString(),
            // En cours et depart prevu depasse : le client aurait du partir.
            'departDepasse' => $enCours && $this->dateDepartPrevue()->lt(Carbon::today()),
            'dateDepart' => $this->dateDepart?->toDateString(),
            'heureDepart' => $this->heureDepart === null ? null : substr($this->heureDepart, 0, 5),
            'nombreNuitees' => $this->nombreNuitees,
            'nombrePersonnes' => $this->nombrePersonnes,
            'prixNuitee' => (float) $this->prixNuitee,
            'montantTotal' => (float) $this->montantTotal,
            'montantVerse' => (float) $this->montantVerse,
            'resteAPayer' => $this->resteAPayer(),
            'auDepart' => $enCours ? app(OccupationService::class)->soldeAuDepart($this->resource) : null,
            'provenance' => $this->provenance,
            'destination' => $this->destination,
            'motif' => $this->motif,
            'moyenTransport' => $this->moyenTransport?->value,
            'moyenTransportLibelle' => $this->moyenTransport?->libelle(),
            'immatriculation' => $this->immatriculation,
            'idClient' => $this->idClient,
            'idChambre' => $this->idChambre,
            'idReservation' => $this->idReservation,
            'numeroReservation' => $this->whenLoaded('reservation', fn () => $this->reservation?->numeroReservation),
            'client' => new ClientResource($this->whenLoaded('client')),
            'chambre' => new ChambreResource($this->whenLoaded('chambre')),
            'paiements' => PaiementOccupationResource::collection($this->whenLoaded('paiements')),
            'dateCreation' => $this->dateCreation?->toIso8601String(),
        ];
    }
}
