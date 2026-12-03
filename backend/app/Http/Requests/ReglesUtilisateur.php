<?php

namespace App\Http\Requests;

use App\Models\central\Utilisateur;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Regles communes aux formulaires qui manipulent un utilisateur
 * (inscription, gestion des utilisateurs, changement de mot de passe).
 */
trait ReglesUtilisateur
{
    /**
     * Login : unique sur TOUTE la plateforme (on identifie l'utilisateur avant de connaitre son hotel).
     */
    protected function reglesLogin(?int $idUtilisateurIgnore = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:50',
            'regex:/^[a-z0-9._-]+$/',
            Rule::unique(Utilisateur::class, 'login')->ignore($idUtilisateurIgnore, 'idUtilisateur'),
        ];
    }

    protected function reglesMotDePasse(bool $obligatoire = true): array
    {
        return [$obligatoire ? 'required' : 'nullable', 'string', 'max:100', Password::defaults()];
    }

    /**
     * Login saisi : espaces retires, en minuscules ("Awa.Traore " -> "awa.traore").
     */
    protected function normaliserLogin(?string $login): ?string
    {
        return $login === null ? null : mb_strtolower(trim($login));
    }

    protected function messagesLogin(string $champ): array
    {
        return [
            "{$champ}.regex" => 'L\'identifiant ne peut contenir que des lettres sans accent, des chiffres, des points, des tirets et des underscores.',
            "{$champ}.unique" => 'Cet identifiant est déjà utilisé. Choisissez-en un autre.',
        ];
    }
}
