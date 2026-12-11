import { Chambre } from './chambre';
import { Client } from './client';
import { ModePaiement, StatutReservation } from './enums';

/** Réservation telle que renvoyée par l'API (ReservationResource). */
export interface Reservation {
  idReservation: number;
  numeroReservation: string;
  /** Dates au format AAAA-MM-JJ, heures au format HH:MM. */
  dateReservation: string;
  dateArriveePrevue: string;
  heureArriveePrevue: string | null;
  dateDepartPrevue: string;
  heureDepartPrevue: string | null;
  nombreNuitees: number;
  nombrePersonnes: number;
  prixNuitee: number;
  montantTotal: number;
  avancePayee: number;
  resteAPayer: number;
  modePaiement: ModePaiement | null;
  modePaiementLibelle: string | null;
  statut: StatutReservation;
  statutLibelle: string;
  /** En attente ou confirmée : encore modifiable et annulable. */
  modifiable: boolean;
  idClient: number;
  idChambre: number;
  client?: Client;
  chambre?: Chambre;
  dateCreation: string | null;
}

/** Libellés des statuts, identiques à StatutReservation::libelle() côté backend. */
export const LIBELLES_STATUT_RESERVATION: Record<StatutReservation, string> = {
  [StatutReservation.EN_ATTENTE]: 'En attente',
  [StatutReservation.CONFIRMEE]: 'Confirmée',
  [StatutReservation.ANNULEE]: 'Annulée',
  [StatutReservation.CONVERTIE]: 'Convertie en occupation',
};

/** Libellés des modes de paiement, identiques à ModePaiement::libelle() côté backend. */
export const LIBELLES_MODE_PAIEMENT: Record<ModePaiement, string> = {
  [ModePaiement.ESPECES]: 'Espèces',
  [ModePaiement.ORANGE_MONEY]: 'Orange Money',
  [ModePaiement.MOOV_MONEY]: 'Moov Money',
  [ModePaiement.CARTE_BANCAIRE]: 'Carte bancaire',
};
