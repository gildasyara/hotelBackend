<?php

namespace App\Etats;

/**
 * Un etat imprimable (recettes, sejours, clients presents), independant du format de sortie :
 * le meme objet est renvoye en JSON, imprime en PDF ou exporte en Excel.
 *
 * - colonnes : ['cle' => ..., 'libelle' => ..., 'type' => texte|date|dateHeure|nombre|montant]
 * - lignes : une valeur par cle de colonne (dates au format AAAA-MM-JJ, montants en nombre)
 * - totaux : lignes de total, alignees sur les memes colonnes (cles absentes = vide) ;
 *   le libelle ("Total") est place dans une colonne de type texte
 * - tableaux : tableaux de synthese places avant le detail (ex. recettes par mode de paiement)
 */
final class Etat
{
    public const TYPES = ['texte', 'date', 'dateHeure', 'nombre', 'montant'];

    /**
     * @param  list<array{cle: string, libelle: string, type: string}>  $colonnes
     * @param  list<array<string, mixed>>  $lignes
     * @param  list<array<string, mixed>>  $totaux
     * @param  list<array{titre: string, colonnes: list<array{cle: string, libelle: string, type: string}>, lignes: list<array<string, mixed>>, totaux: list<array<string, mixed>>}>  $tableaux
     * @param  'portrait'|'landscape'  $orientation
     */
    public function __construct(
        public readonly string $code,
        public readonly string $titre,
        public readonly string $periode,
        public readonly array $colonnes,
        public readonly array $lignes,
        public readonly array $totaux = [],
        public readonly array $tableaux = [],
        public readonly string $orientation = 'portrait',
        public readonly string $messageVide = 'Aucune donnée sur cette période.',
    ) {}

    /** Nom de fichier sans extension : recettes-2026-12-01-au-2026-12-31. */
    public function nomFichier(string $suffixe): string
    {
        return $this->code.'-'.$suffixe;
    }

    public function versTableau(): array
    {
        return [
            'code' => $this->code,
            'titre' => $this->titre,
            'periode' => $this->periode,
            'colonnes' => $this->colonnes,
            'lignes' => $this->lignes,
            'totaux' => $this->totaux,
            'tableaux' => $this->tableaux,
            'messageVide' => $this->messageVide,
        ];
    }

    /** Colonne : raccourci de construction. */
    public static function colonne(string $cle, string $libelle, string $type = 'texte'): array
    {
        return ['cle' => $cle, 'libelle' => $libelle, 'type' => $type];
    }
}
