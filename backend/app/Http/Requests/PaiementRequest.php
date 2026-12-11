<?php

namespace App\Http\Requests;

use App\Enums\ModePaiement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Versement pendant un sejour (POST /api/occupations/{id}/paiements)
 * ou dernier versement au depart (POST /api/occupations/{id}/depart, montant facultatif).
 */
class PaiementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT,RECEPTIONNISTE
    }

    public function rules(): array
    {
        $auDepart = $this->routeIs('occupations.depart');

        return [
            'montant' => [$auDepart ? 'nullable' : 'required', 'numeric', $auDepart ? 'min:0' : 'gt:0', 'max:9999999999'],
            'modePaiement' => [
                Rule::requiredIf(fn () => ! $auDepart || (float) $this->input('montant', 0) > 0),
                'nullable',
                Rule::enum(ModePaiement::class),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'montant.gt' => 'Le montant doit être supérieur à 0.',
            'modePaiement.required' => 'Indiquez le mode de paiement.',
        ];
    }
}
