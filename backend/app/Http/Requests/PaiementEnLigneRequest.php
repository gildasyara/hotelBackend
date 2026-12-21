<?php

namespace App\Http\Requests;

use App\Models\central\Formule;
use App\Services\AbonnementService;
use App\Services\PaiementEnLigneService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Paiement en ligne de l'abonnement : { idFormule, nombreMois, operateur, numeroTelephone, codeOtp }.
 * Le montant n'est pas demande : il est calcule a partir de la formule et du nombre de mois.
 */
class PaiementEnLigneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Numero saisi avec espaces, points ou tirets, ou avec l'indicatif du Burkina (+226, 00226) :
     * on garde les 8 chiffres.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('numeroTelephone'))) {
            $numero = preg_replace('/[\s.\-]/', '', $this->input('numeroTelephone'));
            $numero = preg_replace('/^(\+|00)226(?=\d{8}$)/', '', $numero);
            $this->merge(['numeroTelephone' => $numero]);
        }

        if (is_string($this->input('codeOtp'))) {
            $this->merge(['codeOtp' => preg_replace('/\s/', '', $this->input('codeOtp'))]);
        }
    }

    public function rules(): array
    {
        return [
            'idFormule' => ['required', 'integer', Rule::exists(Formule::class, 'idFormule')],
            'nombreMois' => ['required', 'integer', 'min:1', 'max:'.AbonnementService::MOIS_MAX],
            'operateur' => ['required', Rule::in(array_map(fn ($operateur) => $operateur->value, PaiementEnLigneService::OPERATEURS))],
            'numeroTelephone' => ['required', 'string', 'regex:/^\d{8}$/'],
            'codeOtp' => ['required', 'string', 'regex:/^\d{4,8}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'operateur.in' => 'Le paiement en ligne se fait par Orange Money.',
            'numeroTelephone.regex' => 'Le numéro doit avoir 8 chiffres.',
            'codeOtp.regex' => 'Le code de paiement est fait de 4 à 8 chiffres.',
        ];
    }
}
