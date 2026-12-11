<?php

namespace App\Services;

use App\Etats\Etat;
use App\Models\central\Societe;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Sortie d'un etat : PDF (impression, meme en-tete que les factures) ou Excel (.xlsx).
 */
class ExportEtatService
{
    public const FORMATS = ['pdf', 'xlsx'];

    /** Format Excel des montants : 125 000 F. */
    private const FORMAT_MONTANT = '#,##0 "F"';

    public function __construct(private readonly DocumentPdfService $pdf) {}

    public function pdf(Etat $etat, Societe $hotel, string $suffixe): Response
    {
        return $this->pdf->generer('pdf.etat', ['etat' => $etat], $hotel, $etat->nomFichier($suffixe).'.pdf', $etat->orientation);
    }

    public function excel(Etat $etat, Societe $hotel, string $suffixe): BinaryFileResponse
    {
        $fichier = tempnam(sys_get_temp_dir(), 'etat');
        $options = new Options;
        foreach (array_keys($etat->colonnes) as $index) {
            $options->setColumnWidth(18, $index + 1);
        }

        $gras = new Style(fontBold: true);
        $titre = new Style(fontBold: true, fontSize: 14);
        $entete = new Style(fontBold: true, backgroundColor: 'EEF3F8');

        $classeur = new Writer($options);
        $classeur->openToFile($fichier);
        $classeur->addRow(Row::fromValuesWithStyle([$hotel->designation], $gras));
        $classeur->addRow(Row::fromValuesWithStyle([$etat->titre], $titre));
        $classeur->addRow(Row::fromValues([$etat->periode]));

        foreach ($etat->tableaux as $tableau) {
            $classeur->addRow(Row::fromValues([]));
            $classeur->addRow(Row::fromValuesWithStyle([$tableau['titre']], $gras));
            $this->ecrireTableau($classeur, $tableau['colonnes'], $tableau['lignes'], $tableau['totaux'], $entete, $gras);
        }

        $classeur->addRow(Row::fromValues([]));
        if ($etat->tableaux !== []) {
            $classeur->addRow(Row::fromValuesWithStyle(['Détail'], $gras));
        }
        $this->ecrireTableau($classeur, $etat->colonnes, $etat->lignes, $etat->totaux, $entete, $gras);

        $classeur->addRow(Row::fromValues([]));
        $classeur->addRow(Row::fromValues(['Exporté le '.Carbon::now()->format('d/m/Y à H:i')]));
        $classeur->close();

        return response()
            ->download($fichier, $etat->nomFichier($suffixe).'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend();
    }

    /**
     * @param  list<array{cle: string, libelle: string, type: string}>  $colonnes
     */
    private function ecrireTableau(Writer $classeur, array $colonnes, array $lignes, array $totaux, Style $entete, Style $gras): void
    {
        $classeur->addRow(Row::fromValuesWithStyle(array_column($colonnes, 'libelle'), $entete));

        foreach ($lignes as $ligne) {
            $classeur->addRow($this->ligne($colonnes, $ligne, null));
        }

        foreach ($totaux as $total) {
            $classeur->addRow($this->ligne($colonnes, $total, $gras));
        }
    }

    private function ligne(array $colonnes, array $valeurs, ?Style $style): Row
    {
        $cellules = [];
        $styles = [];

        foreach ($colonnes as $index => $colonne) {
            $valeur = $valeurs[$colonne['cle']] ?? null;
            $cellules[] = match ($colonne['type']) {
                'montant', 'nombre' => $valeur === null ? null : (float) $valeur,
                'date' => $valeur ? Carbon::parse($valeur)->format('d/m/Y') : null,
                'dateHeure' => $valeur ? Carbon::parse($valeur)->format('d/m/Y H:i') : null,
                default => $valeur,
            };

            $styleCellule = $style ?? new Style;
            $styles[$index] = $colonne['type'] === 'montant' ? $styleCellule->withFormat(self::FORMAT_MONTANT) : $styleCellule;
        }

        return Row::fromValuesWithStyles($cellules, $styles);
    }
}
