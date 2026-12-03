<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Inscription d'un hotel :
 * {
 *   "hotel":  { "designation", "telephone", "email"?, "adresse"? },
 *   "gerant": { "nomPrenom", "login", "motDePasse", "confirmationMotDePasse" }
 * }
 */
class InscriptionRequest extends FormRequest
{
    use ReglesUtilisateur;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_array($this->input('gerant'))) {
            $this->merge(['gerant' => [
                ...$this->input('gerant'),
                'login' => $this->normaliserLogin($this->input('gerant.login')),
            ]]);
        }
    }

    public function rules(): array
    {
        return [
            'hotel' => ['required', 'array'],
            'hotel.designation' => ['required', 'string', 'max:150'],
            'hotel.telephone' => ['required', 'string', 'max:30'],
            'hotel.email' => ['nullable', 'email', 'max:150'],
            'hotel.adresse' => ['nullable', 'string', 'max:255'],

            'gerant' => ['required', 'array'],
            'gerant.nomPrenom' => ['required', 'string', 'max:150'],
            'gerant.login' => $this->reglesLogin(),
            'gerant.motDePasse' => $this->reglesMotDePasse(),
            'gerant.confirmationMotDePasse' => ['required', 'same:gerant.motDePasse'],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->messagesLogin('gerant.login'),
            'gerant.confirmationMotDePasse.same' => 'Les deux mots de passe ne sont pas identiques.',
            'gerant.confirmationMotDePasse.required' => 'Veuillez confirmer le mot de passe.',
        ];
    }
}
