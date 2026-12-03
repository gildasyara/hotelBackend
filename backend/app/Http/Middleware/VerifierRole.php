<?php

namespace App\Http\Middleware;

use App\Enums\RoleUtilisateur;
use App\Models\central\Utilisateur;
use Closure;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reserve une route a certains roles.
 *
 *   Route::middleware('role:GERANT')->...
 *   Route::middleware('role:GERANT,COMPTABLE')->...
 *
 * A placer apres "auth:sanctum".
 */
class VerifierRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $rolesAutorises = array_map(
            fn (string $role) => RoleUtilisateur::tryFrom($role)
                ?? throw new InvalidArgumentException("Role inconnu dans la route : {$role}"),
            $roles,
        );

        /** @var Utilisateur|null $utilisateur */
        $utilisateur = $request->user();

        if ($utilisateur === null || ! $utilisateur->aLeRole(...$rolesAutorises)) {
            abort(Response::HTTP_FORBIDDEN, 'Accès réservé : '.implode(', ', array_map(
                fn (RoleUtilisateur $role) => $role->libelle(),
                $rolesAutorises,
            )).'.');
        }

        return $next($request);
    }
}
