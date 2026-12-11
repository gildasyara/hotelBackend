<?php

namespace App\Http\Requests;

use App\Enums\ModePaiement;
use App\Models\hotel\Chambre;
use App\Models\hotel\Client;
use App\Models\hotel\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creation (POST) ou modification (PUT) d'une reservation (gerant, receptionniste).
 *
 * Les montants (nuitees, total, reste a payer) sont calcules par ReservationService ;
 * la capacite, la disponibilite de la chambre et le plafond de l'avance y sont aussi verifies.
 */
class ReservationRequest extends FormRequest
{
    /** Duree maximale d'une reservation, en nuitees. */
    public const NUITEES_MAX = 365;

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT,RECEPTIONNISTE
    }

    protected function prepareForValidation(): void
    {
        $nettoyes = [];

        foreach (['heureArriveePrevue', 'heureDepartPrevue', 'modePaiement', 'prixNuitee', 'avancePayee'] as $champ) {
            if (is_string($this->input($champ)) && trim($this->input($champ)) === '') {
                $nettoyes[$champ] = null;
            }
        }

        // "14:30:00" accepte comme "14:30"
        foreach (['heureArriveePrevue', 'heureDepartPrevue'] as $champ) {
            $heure = $this->input($champ);
            if (is_string($heure) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $heure)) {
                $nettoyes[$champ] = substr($heure, 0, 5);
            }
        }

        $this->merge($nettoyes);
    }

    public function rules(): array
    {
        return [
            'idClient' => ['required', 'integer', Rule::exists(Client::class, 'idClient')],
            'idChambre' => ['required', 'integer', Rule::exists(Chambre::class, 'idChambre')],
            'dateArriveePrevue' => ['required', 'date_format:Y-m-d', ...$this->regleArriveeNonPassee()],
            'heureArriveePrevue' => ['nullable', 'date_format:H:i'],
            'dateDepartPrevue' => [
                'required', 'date_format:Y-m-d', 'after:dateArriveePrevue',
                function (string $attribut, mixed $valeur, \Closure $echec) {
                    $arrivee = strtotime((string) $this->input('dateArriveePrevue'));
                    $depart = strtotime((string) $valeur);
                    if ($arrivee && $depart && ($depart - $arrivee) / 86400 > self::NUITEES_MAX) {
                        $echec('Une réservation ne peut pas dépasser '.self::NUITEES_MAX.' nuitées.');
                    }
                },
            ],
            'heureDepartPrevue' => ['nullable', 'date_format:H:i'],
            'nombrePersonnes' => ['required', 'integer', 'min:1', 'max:20'],
            'prixNuitee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'avancePayee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'modePaiement' => [
                Rule::requiredIf(fn () => (float) $this->input('avancePayee', 0) > 0),
                'nullable',
                Rule::enum(ModePaiement::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'dateArriveePrevue.after_or_equal' => 'La date d\'arrivée ne peut pas être passée.',
            'dateDepartPrevue.after' => 'La date de départ doit être après la date d\'arrivée.',
            'modePaiement.required' => 'Indiquez le mode de paiement de l\'avance.',
            'idClient.exists' => 'Ce client est introuvable.',
            'idChambre.exists' => 'Cette chambre est introuvable.',
        ];
    }

    /**
     * A la creation, l'arrivee ne peut pas etre passee. A la modification, une date d'arrivee
     * deja passee peut etre conservee (ex. : on corrige l'avance d'un client en retard).
     *
     * @return list<string>
     */
    private function regleArriveeNonPassee(): array
    {
        $idReservation = $this->route('idReservation');

        if ($idReservation !== null) {
            $actuelle = Reservation::query()->whereKey($idReservation)->value('dateArriveePrevue');
            if ($actuelle !== null && substr((string) $actuelle, 0, 10) === $this->input('dateArriveePrevue')) {
                return [];
            }
        }

        return ['after_or_equal:today'];
    }
}
