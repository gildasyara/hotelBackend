import { TypePiece } from './enums';

/** Fiche client telle que renvoyée par l'API (ClientResource). */
export interface Client {
  idClient: number;
  nomPrenom: string;
  /** Dates au format AAAA-MM-JJ. */
  dateNaissance: string | null;
  lieuNaissance: string | null;
  nationalite: string | null;
  profession: string | null;
  adresse: string | null;
  telephone: string | null;
  typePiece: TypePiece | null;
  typePieceLibelle: string | null;
  numeroPiece: string | null;
  dateDelivrancePiece: string | null;
  lieuDelivrancePiece: string | null;
  nombreReservations?: number;
  nombreOccupations?: number;
  dateCreation: string | null;
}

/** Libellés des types de pièce, identiques à TypePiece::libelle() côté backend. */
export const LIBELLES_TYPE_PIECE: Record<TypePiece, string> = {
  [TypePiece.CNIB]: 'CNIB',
  [TypePiece.PASSEPORT]: 'Passeport',
  [TypePiece.PERMIS_CONDUIRE]: 'Permis de conduire',
  [TypePiece.CARTE_CONSULAIRE]: 'Carte consulaire',
};

/** Nationalités proposées à la saisie (la saisie libre reste possible). */
export const NATIONALITES_COURANTES = [
  'Burkinabè',
  'Ivoirienne',
  'Malienne',
  'Nigérienne',
  'Togolaise',
  'Béninoise',
  'Ghanéenne',
  'Sénégalaise',
  'Guinéenne',
  'Nigériane',
  'Française',
];
