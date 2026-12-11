<?php

namespace App\Services;

use App\Models\central\Societe;
use App\Models\hotel\Occupation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Documents PDF d'un sejour : facture et fiche de police, avec l'en-tete et le logo de l'hotel.
 * Les vues sont dans resources/views/pdf.
 */
class DocumentSejourService
{
    public function facture(Occupation $occupation, Societe $hotel): Response
    {
        $solde = $occupation->estEnCours() ? app(OccupationService::class)->soldeAuDepart($occupation) : null;

        return $this->pdf('pdf.facture', [
            'occupation' => $occupation,
            'solde' => $solde,
        ], $hotel, "facture-{$occupation->numeroOccupation}.pdf");
    }

    public function fichePolice(Occupation $occupation, Societe $hotel): Response
    {
        return $this->pdf('pdf.fiche-police', [
            'occupation' => $occupation,
        ], $hotel, "fiche-police-{$occupation->numeroOccupation}.pdf");
    }

    // ------------------------------------------------------------------

    private function pdf(string $vue, array $donnees, Societe $hotel, string $nomFichier): Response
    {
        $pdf = Pdf::loadView($vue, [
            ...$donnees,
            'hotel' => $hotel,
            'logo' => $this->logoEnLigne($hotel),
            'imprimeLe' => Carbon::now()->locale('fr'),
        ])->setPaper('a4')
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
