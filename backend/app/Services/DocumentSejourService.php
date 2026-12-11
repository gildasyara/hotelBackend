<?php

namespace App\Services;

use App\Models\central\Societe;
use App\Models\hotel\Occupation;
use Illuminate\Http\Response;

/**
 * Documents PDF d'un sejour : facture et fiche de police (vues dans resources/views/pdf).
 */
class DocumentSejourService
{
    public function __construct(
        private readonly DocumentPdfService $pdf,
        private readonly OccupationService $occupations,
    ) {}

    public function facture(Occupation $occupation, Societe $hotel): Response
    {
        $solde = $occupation->estEnCours() ? $this->occupations->soldeAuDepart($occupation) : null;

        return $this->pdf->generer('pdf.facture', [
            'occupation' => $occupation,
            'solde' => $solde,
        ], $hotel, "facture-{$occupation->numeroOccupation}.pdf");
    }

    public function fichePolice(Occupation $occupation, Societe $hotel): Response
    {
        return $this->pdf->generer('pdf.fiche-police', [
            'occupation' => $occupation,
        ], $hotel, "fiche-police-{$occupation->numeroOccupation}.pdf");
    }
}
