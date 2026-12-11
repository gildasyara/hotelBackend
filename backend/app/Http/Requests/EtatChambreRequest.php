<?php

namespace App\Http\Requests;

use App\Enums\EtatChambre;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changement manuel de l'etat d'une chambre (gerant ou receptionniste).
 * "Occupee" n'est jamais choisi a la main : il est pose a l'arrivee du client (M5).
 */
class EtatChambreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT,RECEPTIONNISTE
    }

    public function rules(): array
    {
        return [
            'etat' => ['required', Rule::in(EtatChambre::etatsManuels())],
        ];
    }

    public function messages(): array
    {
        return [
            'etat.in' => 'L\'état « Occupée » est posé automatiquement à l\'arrivée du client.',
        ];
    }
}
