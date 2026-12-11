<?php

namespace App\Http\Controllers;

use App\Http\Requests\HotelRequest;
use App\Http\Requests\LogoRequest;
use App\Http\Resources\HotelResource;
use App\Models\central\Societe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Informations de l'hotel de l'utilisateur connecte (base centrale : societe).
 *
 * Le logo est un fichier prive de l'hotel : storage/hotel_<idSociete>/app/logo/.
 * Il n'est pas publie sur le web ; il est servi par GET /api/hotel/logo aux utilisateurs connectes.
 */
class HotelController extends Controller
{
    /** Dossier du logo dans les fichiers de l'hotel (disque "local" de l'hotel courant). */
    private const DOSSIER_LOGO = 'logo';

    /**
     * GET /api/hotel
     */
    public function show(Request $request): HotelResource
    {
        return new HotelResource($this->monHotel($request));
    }

    /**
     * PUT /api/hotel (gerant)
     */
    public function update(HotelRequest $request): HotelResource
    {
        $societe = $this->monHotel($request);
        $societe->update($request->validated());

        return new HotelResource($societe);
    }

    /**
     * GET /api/hotel/logo : l'image du logo, ou 404 si l'hotel n'en a pas.
     */
    public function afficherLogo(Request $request): StreamedResponse
    {
        $societe = $this->monHotel($request);

        if ($societe->logo === null || ! Storage::disk('local')->exists($societe->logo)) {
            abort(Response::HTTP_NOT_FOUND, 'Cet hôtel n\'a pas de logo.');
        }

        return Storage::disk('local')->response($societe->logo, null, [
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    /**
     * POST /api/hotel/logo (gerant, multipart) : remplace le logo.
     */
    public function envoyerLogo(LogoRequest $request): HotelResource
    {
        $societe = $this->monHotel($request);
        $fichier = $request->file('logo');

        $this->supprimerFichierLogo($societe);

        $societe->logo = $fichier->storeAs(self::DOSSIER_LOGO, 'logo.'.$fichier->extension(), 'local');
        $societe->save();

        return new HotelResource($societe);
    }

    /**
     * DELETE /api/hotel/logo (gerant)
     */
    public function supprimerLogo(Request $request): HotelResource
    {
        $societe = $this->monHotel($request);

        $this->supprimerFichierLogo($societe);
        $societe->logo = null;
        $societe->save();

        return new HotelResource($societe);
    }

    // ------------------------------------------------------------------

    private function monHotel(Request $request): Societe
    {
        return $request->user()->societe;
    }

    private function supprimerFichierLogo(Societe $societe): void
    {
        if ($societe->logo !== null) {
            Storage::disk('local')->delete($societe->logo);
        }
    }
}
