<?php

namespace App\Http\Requests;

use App\Enums\ModePaiement;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Reservation;
use Illuminate\Validation\Rule;

/**
 * Arrivee d'un client (POST /api/occupations), avec ou sans reservation.
 *
 * Avec idReservation, le client est celui de la reservation ; le prix propose est le sien.
 * La date et l'heure d'arrivee sont celles du serveur (maintenant).
 */
class ArriveeRequest extends SejourRequest
{
    public function rules(): array
    {
        $avecReservation = $this->filled('idReservation');

        return [
            ...parent::rules(),
            'idReservation' => ['nullable', 'integer', Rule::exists(Reservation::class, 'idReservation')],
            'idClient' => [$avecReservation ? 'nullable' : 'required', 'integer', Rule::exists(Client::class, 'idClient')],
            'idChambre' => ['required', 'integer', Rule::exists(Chambre::class, 'idChambre')],
            // Sans prix, celui de la reservation ou de la chambre.
            'prixNuitee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'montantVerse' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'modePaiement' => [
                Rule::requiredIf(fn () => (float) $this->input('montantVerse', 0) > 0),
                'nullable',
                Rule::enum(ModePaiement::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'modePaiement.required' => 'Indiquez le mode de paiement du versement.',
            'idClient.required' => 'Choisissez le client.',
            'idClient.exists' => 'Ce client est introuvable.',
            'idChambre.exists' => 'Cette chambre est introuvable.',
            'idReservation.exists' => 'Cette réservation est introuvable.',
        ];
    }
}
