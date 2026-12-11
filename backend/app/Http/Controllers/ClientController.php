<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\hotel\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fiches clients de l'hotel (base de l'hotel : client).
 *
 * Lecture : tous les roles. Creation et modification : gerant et receptionniste.
 * Suppression : gerant, et seulement pour un client sans reservation ni sejour.
 */
class ClientController extends Controller
{
    /** Nombre de clients par page de la liste. */
    private const PAR_PAGE_DEFAUT = 25;

    private const PAR_PAGE_MAX = 100;

    /**
     * GET /api/clients?recherche=&page=&parPage=
     * La recherche porte sur le nom, le telephone et le numero de piece.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $parametres = $request->validate([
            'recherche' => ['nullable', 'string', 'max:100'],
            'parPage' => ['nullable', 'integer', 'min:1', 'max:'.self::PAR_PAGE_MAX],
        ]);

        $recherche = trim($parametres['recherche'] ?? '');

        $clients = Client::query()
            ->withCount(['reservations', 'occupations'])
            ->when($recherche !== '', function ($requete) use ($recherche) {
                $motif = '%'.addcslashes($recherche, '%_\\').'%';
                $motifPiece = '%'.addcslashes(mb_strtoupper(str_replace(' ', '', $recherche)), '%_\\').'%';

                $requete->where(fn ($ou) => $ou
                    ->where('nomPrenom', 'like', $motif)
                    ->orWhere('telephone', 'like', $motif)
                    ->orWhere('numeroPiece', 'like', $motifPiece));
            })
            ->orderBy('nomPrenom')
            ->orderBy('idClient')
            ->paginate($parametres['parPage'] ?? self::PAR_PAGE_DEFAUT);

        return ClientResource::collection($clients);
    }

    /**
     * GET /api/clients/{idClient}
     */
    public function show(int $idClient): ClientResource
    {
        return new ClientResource($this->trouver($idClient));
    }

    /**
     * POST /api/clients
     */
    public function store(ClientRequest $request): ClientResource
    {
        $client = Client::create($request->validated());

        return new ClientResource($client->loadCount(['reservations', 'occupations']));
    }

    /**
     * PUT /api/clients/{idClient}
     */
    public function update(ClientRequest $request, int $idClient): ClientResource
    {
        $client = $this->trouver($idClient);
        $client->update($request->validated());

        return new ClientResource($client->loadCount(['reservations', 'occupations']));
    }

    /**
     * DELETE /api/clients/{idClient} (gerant)
     * Refuse (409) si le client a deja des reservations ou des sejours.
     */
    public function destroy(int $idClient): JsonResponse
    {
        $client = $this->trouver($idClient);

        if ($client->reservations_count > 0 || $client->occupations_count > 0) {
            abort(Response::HTTP_CONFLICT, "Impossible de supprimer {$client->nomPrenom} : "
                .'ce client a déjà des réservations ou des séjours.');
        }

        $client->delete();

        return response()->json(['message' => 'Le client a été supprimé.']);
    }

    // ------------------------------------------------------------------

    private function trouver(int $idClient): Client
    {
        return Client::withCount(['reservations', 'occupations'])->findOrFail($idClient);
    }
}
