import { Chambre } from './chambre';
import { Client } from './client';
import { ModePaiement, MoyenTransport } from './enums';

/** Versement d'un séjour (montant négatif : remboursement du trop-perçu). */
export interface PaiementOccupation {
  idPaiementOccupation: number;
  /** Date et heure ISO 8601. */
  datePaiement: string;
  montant: number;
  modePaiement: ModePaiement;
  modePaiementLibelle: string;
  libelle: string | null;
}

/** Ce que coûte un séjour en cours si le client part aujourd'hui. */
export interface SoldeAuDepart {
  nombreNuitees: number;
  montantTotal: number;
  montantVerse: number;
  /** Négatif : somme à rendre au client. */
  resteAPayer: number;
}

/** Séjour tel que renvoyé par l'API (OccupationResource). */
export interface Occupation {
  idOccupation: number;
  numeroOccupation: string;
  enCours: boolean;
  /** Dates AAAA-MM-JJ, heures HH:MM. */
  dateArrivee: string;
  heureArrivee: string;
  dateDepartPrevue: string;
  /** En cours et départ prévu dépassé. */
  departDepasse: boolean;
  dateDepart: string | null;
  heureDepart: string | null;
  /** En cours : nuits prévues ; terminé : nuits facturées. */
  nombreNuitees: number;
  nombrePersonnes: number;
  prixNuitee: number;
  montantTotal: number;
  montantVerse: number;
  resteAPayer: number;
  auDepart: SoldeAuDepart | null;
  provenance: string | null;
  destination: string | null;
  motif: string | null;
  moyenTransport: MoyenTransport | null;
  moyenTransportLibelle: string | null;
  immatriculation: string | null;
  idClient: number;
  idChambre: number;
  idReservation: number | null;
  numeroReservation?: string | null;
  client?: Client;
  chambre?: Chambre;
  paiements?: PaiementOccupation[];
  dateCreation: string | null;
}

/** Libellés des moyens de transport, identiques à MoyenTransport::libelle() côté backend. */
export const LIBELLES_MOYEN_TRANSPORT: Record<MoyenTransport, string> = {
  [MoyenTransport.VOITURE]: 'Voiture',
  [MoyenTransport.MOTO]: 'Moto',
  [MoyenTransport.CAR]: 'Car',
  [MoyenTransport.AVION]: 'Avion',
  [MoyenTransport.AUTRE]: 'Autre',
};
