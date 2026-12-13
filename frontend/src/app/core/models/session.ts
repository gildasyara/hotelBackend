import { SituationAbonnement } from './abonnement';
import { RoleUtilisateur, StatutSociete } from './enums';

/** Utilisateur tel que renvoyé par l'API (UtilisateurResource). */
export interface Utilisateur {
  idUtilisateur: number;
  nomPrenom: string;
  login: string;
  role: RoleUtilisateur;
  roleLibelle: string;
  actif: boolean;
  /** Mot de passe fixé par quelqu'un d'autre : l'utilisateur doit en choisir un avant de continuer. */
  motDePasseProvisoire: boolean;
  dateCreation: string | null;
}

/** Hôtel de l'utilisateur connecté (HotelResource). */
export interface Hotel {
  idSociete: number;
  designation: string;
  telephone: string | null;
  email: string | null;
  adresse: string | null;
  /** Texte imprimé en haut des factures et fiches de police. */
  entete: string | null;
  /** Le logo s'obtient par GET /api/hotel/logo (HotelService). */
  possedeLogo: boolean;
  statut: StatutSociete;
  dateInscription: string | null;
}

/** Réponse de POST /api/connexion et POST /api/inscription. */
export interface ReponseSession {
  jeton: string;
  expiration: string;
  utilisateur: Utilisateur;
  hotel: Hotel;
  abonnement: SituationAbonnement;
}

/** Réponse de GET /api/moi. */
export interface ReponseMoi {
  utilisateur: Utilisateur;
  hotel: Hotel;
  abonnement: SituationAbonnement;
}

/** Corps de POST /api/inscription. */
export interface DonneesInscription {
  hotel: {
    designation: string;
    telephone: string;
    email: string | null;
    adresse: string | null;
  };
  gerant: {
    nomPrenom: string;
    login: string;
    motDePasse: string;
    confirmationMotDePasse: string;
  };
}

/** Format des erreurs renvoyées par l'API. */
export interface ErreurApi {
  message: string;
  errors?: Record<string, string[]>;
}
