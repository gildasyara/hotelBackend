<?php

namespace App\Http\Controllers;

use App\Enums\RoleUtilisateur;
use App\Http\Requests\UtilisateurRequest;
use App\Http\Resources\UtilisateurResource;
use App\Models\central\Utilisateur;
use App\Services\AbonnementService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gestion des utilisateurs de l'hotel, par le GERANT (middleware role:GERANT).
 *
 * Un gerant ne voit et ne modifie QUE les utilisateurs de sa propre societe :
 * les utilisateurs sont dans la base centrale, commune a tous les hotels.
 *
 * Pas de suppression : un utilisateur est desactive, pour conserver l'historique
 * (reservations, occupations... qu'il a enregistrees).
 */
class UtilisateurController extends Controller
{
    /**
     * GET /api/utilisateurs
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $utilisateurs = $this->utilisateursDeMonHotel($request)
            ->orderByDesc('actif')
            ->orderBy('nomPrenom')
            ->get();

        return UtilisateurResource::collection($utilisateurs);
    }

    /**
     * POST /api/utilisateurs
     * Le mot de passe est choisi par le gerant : il est provisoire, la personne en choisit un autre
     * a sa premiere connexion.
     */
    public function store(UtilisateurRequest $request, AbonnementService $abonnements): UtilisateurResource
    {
        // Limite de la formule d'abonnement (M7) : utilisateurs actifs.
        if ($request->validated('actif', true)) {
            $abonnements->verifierAjoutUtilisateur($request->user()->societe);
        }

        $utilisateur = Utilisateur::create([
            ...$request->safe()->only(['nomPrenom', 'login', 'role', 'motDePasse']),
            'actif' => $request->validated('actif', true),
            'motDePasseProvisoire' => true,
            'idSociete' => $request->user()->idSociete,
        ]);

        return new UtilisateurResource($utilisateur);
    }

    /**
     * GET /api/utilisateurs/{idUtilisateur}
     */
    public function show(Request $request, int $idUtilisateur): UtilisateurResource
    {
        return new UtilisateurResource($this->trouver($request, $idUtilisateur));
    }

    /**
     * PUT /api/utilisateurs/{idUtilisateur}
     * Le mot de passe n'est modifie que s'il est renseigne (reinitialisation par le gerant).
     */
    public function update(UtilisateurRequest $request, int $idUtilisateur, AbonnementService $abonnements): UtilisateurResource
    {
        $utilisateur = $this->trouver($request, $idUtilisateur);
        $nouveauRole = RoleUtilisateur::from($request->validated('role'));
        $nouvelActif = (bool) $request->validated('actif', $utilisateur->actif);

        $this->verifierModificationAutorisee($request->user(), $utilisateur, $nouveauRole, $nouvelActif);

        if ($nouvelActif && ! $utilisateur->actif) {
            $abonnements->verifierAjoutUtilisateur($request->user()->societe);
        }

        $utilisateur->fill([
            ...$request->safe()->only(['nomPrenom', 'login']),
            'role' => $nouveauRole,
            'actif' => $nouvelActif,
        ]);

        $motDePasseReinitialise = $request->filled('motDePasse');
        if ($motDePasseReinitialise) {
            $utilisateur->motDePasse = $request->validated('motDePasse');
            // Fixe par le gerant pour quelqu'un d'autre : provisoire. Pour lui-meme : c'est son choix.
            $utilisateur->motDePasseProvisoire = $utilisateur->isNot($request->user());
        }

        $utilisateur->save();

        // Compte desactive ou mot de passe reinitialise : ses sessions ouvertes sont fermees.
        if (! $utilisateur->actif || $motDePasseReinitialise) {
            $utilisateur->tokens()->delete();
        }

        return new UtilisateurResource($utilisateur);
    }

    // ------------------------------------------------------------------

    /**
     * Regles de protection :
     *  - un gerant ne peut ni se desactiver ni changer son propre role (eviter de se bloquer) ;
     *  - l'hotel doit toujours garder au moins un gerant actif.
     */
    private function verifierModificationAutorisee(
        Utilisateur $gerantConnecte,
        Utilisateur $cible,
        RoleUtilisateur $nouveauRole,
        bool $nouvelActif,
    ): void {
        if ($cible->is($gerantConnecte)) {
            if (! $nouvelActif) {
                throw ValidationException::withMessages(['actif' => 'Vous ne pouvez pas désactiver votre propre compte.']);
            }
            if ($nouveauRole !== $cible->role) {
                throw ValidationException::withMessages(['role' => 'Vous ne pouvez pas modifier votre propre rôle.']);
            }
        }

        $perdLeRoleDeGerantActif = $cible->role === RoleUtilisateur::GERANT && $cible->actif
            && ($nouveauRole !== RoleUtilisateur::GERANT || ! $nouvelActif);

        if ($perdLeRoleDeGerantActif) {
            $autreGerantActif = Utilisateur::query()
                ->where('idSociete', $cible->idSociete)
                ->where('role', RoleUtilisateur::GERANT)
                ->where('actif', true)
                ->whereKeyNot($cible->getKey())
                ->exists();

            if (! $autreGerantActif) {
                throw ValidationException::withMessages(['role' => 'L\'hôtel doit garder au moins un gérant actif.']);
            }
        }
    }

    /**
     * @return Builder<Utilisateur>
     */
    private function utilisateursDeMonHotel(Request $request): Builder
    {
        return Utilisateur::query()->where('idSociete', $request->user()->idSociete);
    }

    /**
     * Un utilisateur d'un autre hotel est traite comme inexistant (404), sans reveler qu'il existe.
     */
    private function trouver(Request $request, int $idUtilisateur): Utilisateur
    {
        return $this->utilisateursDeMonHotel($request)->findOr(
            $idUtilisateur,
            fn () => abort(Response::HTTP_NOT_FOUND),
        );
    }
}
