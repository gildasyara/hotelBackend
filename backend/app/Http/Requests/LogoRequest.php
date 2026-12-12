<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Envoi du logo de l'hotel (image imprimee sur les factures et fiches de police).
 */
class LogoRequest extends FormRequest
{
    /** Taille maximale du logo, en Ko. */
    public const TAILLE_MAX_KO = 2048;

    public function authorize(): bool
    {
        return true; // l'acces est controle par le middleware role:GERANT
    }

    public function rules(): array
    {
        return [
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:'.self::TAILLE_MAX_KO],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.required' => 'Choisissez une image.',
            // Fichier refuse par PHP avant Laravel (upload_max_filesize de php.ini depasse).
            'logo.uploaded' => 'Le logo n\'a pas pu être envoyé : il ne doit pas dépasser 2 Mo.',
            'logo.mimes' => 'Le logo doit être une image PNG, JPG ou WEBP.',
            'logo.max' => 'Le logo ne doit pas dépasser 2 Mo.',
        ];
    }
}
