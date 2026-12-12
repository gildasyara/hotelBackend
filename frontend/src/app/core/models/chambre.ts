import { EtatChambre } from './enums';

/** Catégorie de chambre (CategorieChambreResource). */
export interface CategorieChambre {
  idCategorieChambre: number;
  designation: string;
  /** Présent dans la liste des catégories. */
  nombreChambres?: number;
}

/** Chambre telle que renvoyée par l'API (ChambreResource). */
export interface Chambre {
  idChambre: number;
  numeroChambre: string;
  nombreLits: number;
  capacite: number;
  climatisation: boolean;
  television: boolean;
  ventile: boolean;
  prix: number;
  etat: EtatChambre;
  etatLibelle: string;
  idCategorieChambre: number;
  categorie?: CategorieChambre;
}

/** Libellés des états, identiques à EtatChambre::libelle() côté backend. */
export const LIBELLES_ETAT_CHAMBRE: Record<EtatChambre, string> = {
  [EtatChambre.LIBRE]: 'Libre',
  [EtatChambre.OCCUPEE]: 'Occupée',
  [EtatChambre.A_NETTOYER]: 'À nettoyer',
  [EtatChambre.EN_MAINTENANCE]: 'En maintenance',
};

/**
 * États qu'un utilisateur peut choisir lui-même.
 * « Occupée » est posé et retiré automatiquement à l'arrivée et au départ du client (M5).
 */
export const ETATS_MANUELS: readonly EtatChambre[] = [
  EtatChambre.LIBRE,
  EtatChambre.A_NETTOYER,
  EtatChambre.EN_MAINTENANCE,
];
