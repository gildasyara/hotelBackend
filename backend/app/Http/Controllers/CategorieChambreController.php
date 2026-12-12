<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategorieChambreRequest;
use App\Http\Resources\CategorieChambreResource;
use App\Models\hotel\CategorieChambre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Categories de chambres de l'hotel (base de l'hotel : categoriechambre).
 * Lecture : tous les roles. Ecriture : gerant (middleware role:GERANT).
 */
class CategorieChambreController extends Controller
{
    /**
     * GET /api/categories
     */
    public function index(): AnonymousResourceCollection
    {
        $categories = CategorieChambre::query()->withCount('chambres')->orderBy('designation')->get();

        return CategorieChambreResource::collection($categories);
    }

    /**
     * POST /api/categories
     */
    public function store(CategorieChambreRequest $request): CategorieChambreResource
    {
        $categorie = CategorieChambre::create($request->validated());

        return new CategorieChambreResource($categorie->loadCount('chambres'));
    }

    /**
     * PUT /api/categories/{idCategorieChambre}
     */
    public function update(CategorieChambreRequest $request, int $idCategorieChambre): CategorieChambreResource
    {
        $categorie = CategorieChambre::findOrFail($idCategorieChambre);
        $categorie->update($request->validated());

        return new CategorieChambreResource($categorie->loadCount('chambres'));
    }

    /**
     * DELETE /api/categories/{idCategorieChambre}
     * Refuse (409) si des chambres utilisent encore la categorie.
     */
    public function destroy(int $idCategorieChambre): JsonResponse
    {
        $categorie = CategorieChambre::withCount('chambres')->findOrFail($idCategorieChambre);

        if ($categorie->chambres_count > 0) {
            abort(Response::HTTP_CONFLICT, sprintf(
                'Impossible de supprimer « %s » : %d chambre(s) utilisent cette catégorie.',
                $categorie->designation,
                $categorie->chambres_count,
            ));
        }

        $categorie->delete();

        return response()->json(['message' => 'La catégorie a été supprimée.']);
    }
}
