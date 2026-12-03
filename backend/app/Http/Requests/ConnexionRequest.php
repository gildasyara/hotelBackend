<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConnexionRequest extends FormRequest
{
    use ReglesUtilisateur;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['login' => $this->normaliserLogin($this->input('login'))]);
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:50'],
            'motDePasse' => ['required', 'string', 'max:100'],
        ];
    }
}
