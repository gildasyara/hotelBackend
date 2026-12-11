<?php

namespace App\Services;

use App\Models\central\Societe;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Generation des documents PDF de l'hotel (factures, fiches de police, etats).
 * Chaque vue etend resources/views/pdf/document.blade.php (en-tete et logo de l'hotel).
 */
class DocumentPdfService
{
    /**
     * @param  'portrait'|'landscape'  $orientation
     */
    public function generer(string $vue, array $donnees, Societe $hotel, string $nomFichier, string $orientation = 'portrait'): Response
    {
        $pdf = Pdf::loadView($vue, [
            ...$donnees,
            'hotel' => $hotel,
            'logo' => $this->logoEnLigne($hotel),
            'imprimeLe' => Carbon::now()->locale('fr'),
        ])->setPaper('a4', $orientation)
            // N'embarque que les caracteres utilises : quelques Ko au lieu de la police entiere.
            ->setOption('isFontSubsettingEnabled', true);

        // "inline" : le navigateur l'affiche ; l'utilisateur l'imprime ou l'enregistre.
        return $pdf->stream($nomFichier);
    }

    /**
     * Logo integre au PDF (data URI) : aucune requete externe pendant la generation.
     */
    private function logoEnLigne(Societe $hotel): ?string
    {
        $disque = Storage::disk('local');

        if ($hotel->logo === null || ! $disque->exists($hotel->logo)) {
            return null;
        }

        $type = $disque->mimeType($hotel->logo) ?: 'image/png';

        return 'data:'.$type.';base64,'.base64_encode($disque->get($hotel->logo));
    }
}
