<?php

namespace App\Http\Controllers;

use App\Enums\EtatChambre;
use App\Http\Requests\ChambreRequest;
use App\Http\Requests\EtatChambreRequest;
use App\Http\Resources\ChambreResource;
use App\Models\hotel\Chambre;
use App\Services\AbonnementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chambres de l'hotel (base de l'hotel : chambre).
 *
 * Lecture : tous les roles.
 * Creation, modification, suppression : gerant.
 * Changement d'etat (libre, a nettoyer, en maintenance) : gerant et receptionniste.
 */
class ChambreController extends Controller
{
    /**
     * GET /api/chambres?idCategorieChambre=&etat=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filtres = $request->validate([
            'idCategorieChambre' => ['sometimes', 'integer'],
            'etat' => ['sometimes', Rule::enum(EtatChambre::class)],
        ]);

        $chambres = Chambre::query()
            ->with('categorieChambre')
            ->when($filtres['idCategorieChambre'] ?? null, fn ($requete, $id) => $requete->where('idCategorieChambre', $id))
            ->when($filtres['etat'] ?? null, fn ($requete, $etat) => $requete->where('etat', $etat))
            // Tri "naturel" : 2 avant 10, 101 avant 1001.
            ->orderByRaw('LENGTH(numeroChambre), numeroChambre')
            ->get();

        return ChambreResource::collection($chambres);
    }

    /**
     * GET /api/chambres/{idChambre}
     */
    public function show(int $idChambre): ChambreResource
    {
        return new ChambreResource($this->trouver($idChambre));
    }

    /**
     * POST /api/chambres
     */
    public function store(ChambreRequest $request, AbonnementService $abonnements): ChambreResource
    {
        // Limite de la formule d'abonnement (M7).
        $abonnements->verifierAjoutChambre($request->user()->societe);

        $chambre = Chambre::create([
            ...$request->validated(),
            'etat' => $request->validated('etat', EtatChambre::LIBRE->value),
        ]);

        return new ChambreResource($chambre->load('categorieChambre'));
    }

    /**
     * PUT /api/chambres/{idChambre} (l'etat n'est pas modifie ici)
     */
    public function update(ChambreRequest $request, int $idChambre): ChambreResource
    {
        $chambre = $this->trouver($idChambre);
        $chambre->update($request->validated());

        return new ChambreResource($chambre->load('categorieChambre'));
    }

    /**
     * PATCH /api/chambres/{idChambre}/etat
     * Une chambre occupee ne se libere qu'au depart du client (M5).
     */
    public function changerEtat(EtatChambreRequest $request, int $idChambre): ChambreResource
    {
        $chambre = $this->trouver($idChambre);

        if ($chambre->etat === EtatChambre::OCCUPEE) {
            throw ValidationException::withMessages([
                'etat' => 'Cette chambre est occupée : elle sera libérée au départ du client.',
            ]);
        }

        $chambre->update(['etat' => $request->validated('etat')]);

        return new ChambreResource($chambre);
    }

    /**
     * DELETE /api/chambres/{idChambre}
     * Refuse (409) si la chambre est occupee ou a deja un historique (reservations, sejours).
     */
    public function destroy(int $idChambre): JsonResponse
    {
        $chambre = $this->trouver($idChambre);

        if ($chambre->etat === EtatChambre::OCCUPEE) {
            abort(Response::HTTP_CONFLICT, "Impossible de supprimer la chambre {$chambre->numeroChambre} : elle est occupée.");
        }

        if ($chambre->reservations()->exists() || $chambre->occupations()->exists()) {
            abort(Response::HTTP_CONFLICT, "Impossible de supprimer la chambre {$chambre->numeroChambre} : "
                .'elle a déjà des réservations ou des séjours. Passez-la plutôt « En maintenance ».');
        }

        $chambre->delete();

        return response()->json(['message' => 'La chambre a été supprimée.']);
    }

    // ------------------------------------------------------------------

    private function trouver(int $idChambre): Chambre
    {
        return Chambre::with('categorieChambre')->findOrFail($idChambre);
    }
}
