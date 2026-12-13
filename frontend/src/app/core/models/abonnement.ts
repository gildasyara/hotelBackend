import { ModePaiement, RoleUtilisateur, StatutSociete } from './enums';

/** État d'un hôtel vis-à-vis de son abonnement (AbonnementService côté backend). */
export type EtatAbonnement = 'ESSAI' | 'ACTIF' | 'GRACE' | 'EXPIRE';

export interface Formule {
  idFormule: number;
  designation: string;
  prixMensuel: number;
  /** null = chambres illimitées. */
  nombreChambresMax: number | null;
  nombreUtilisateursMax: number;
}

/** Formule vue par l'administrateur : avec le nombre d'hôtels qui l'utilisent aujourd'hui. */
export interface FormuleAdmin extends Formule {
  nombreHotels: number;
}

/** Réglages d'une formule modifiables par l'administrateur (le nom ne change pas). */
export interface DonneesFormule {
  prixMensuel: number;
  nombreChambresMax: number | null;
  nombreUtilisateursMax: number;
}

/** Hôtel qui dépasse déjà une limite abaissée : il garde tout, mais ne peut plus rien ajouter. */
export interface HotelAuDessus {
  idSociete: number;
  designation: string;
  chambres: number;
  utilisateurs: number;
}

export interface ReponseModificationFormule extends Formule {
  hotelsAuDessus: HotelAuDessus[];
}

/** Situation de l'abonnement, renvoyée avec la session (/moi) et par /abonnement. */
export interface SituationAbonnement {
  etat: EtatAbonnement;
  etatLibelle: string;
  /** Délai de grâce dépassé : plus aucun enregistrement possible. */
  lectureSeule: boolean;
  /** Fin proche, grâce ou expiration : bandeau d'avertissement. */
  alerte: boolean;
  /** Texte à afficher dans le bandeau (null : rien à signaler). */
  message: string | null;
  /** Fin des droits (AAAA-MM-JJ). */
  dateFin: string | null;
  joursRestants: number | null;
  finGrace: string | null;
  /** Formule dont les limites s'appliquent. */
  formule: Formule;
}

export interface PaiementAbonnement {
  idPaiementAbonnement: number;
  /** Date et heure ISO 8601. */
  datePaiement: string;
  montant: number;
  modePaiement: ModePaiement;
  modePaiementLibelle: string;
  reference: string | null;
  /** Espace administrateur seulement. */
  saisiPar?: string | null;
}

/** Période d'abonnement : essai offert ou période payée. */
export interface PeriodeAbonnement {
  idAbonnement: number;
  dateDebut: string;
  dateFin: string;
  /** Durée en mois. */
  periodicite: number;
  statut: 'ESSAI' | 'ACTIF';
  statutLibelle: string;
  formule: string;
  paiements: PaiementAbonnement[];
}

export interface UtilisationFormule {
  chambres: number;
  utilisateurs: number;
}

/** GET /abonnement (gérant). */
export interface PageAbonnement {
  situation: SituationAbonnement;
  utilisation: UtilisationFormule;
  historique: PeriodeAbonnement[];
  formules: Formule[];
  contact: { nom: string; telephone: string | null; email: string | null };
}

// ---------------------------------------------------------------------
// Espace administrateur de la plateforme
// ---------------------------------------------------------------------

export interface Administrateur {
  idAdministrateur: number;
  nomPrenom: string;
  login: string;
}

export interface ReponseSessionAdministrateur {
  jeton: string;
  expiration: string;
  administrateur: Administrateur;
}

/** Hôtel dans la liste de l'administrateur. */
export interface HotelAdmin {
  idSociete: number;
  designation: string;
  telephone: string | null;
  dateInscription: string | null;
  statut: StatutSociete;
  statutLibelle: string;
  gerant: string | null;
  abonnement: SituationAbonnement;
}

/** Fiche d'un hôtel pour l'administrateur. */
export interface FicheHotelAdmin extends HotelAdmin {
  email: string | null;
  adresse: string | null;
  utilisation: UtilisationFormule;
  utilisateurs: UtilisateurHotelAdmin[];
  historique: PeriodeAbonnement[];
}

/** Corps de POST /admin/hotels/{id}/paiements. */
export interface DonneesPaiementAbonnement {
  idFormule: number;
  nombreMois: number;
  /** null : prix mensuel × nombre de mois. */
  montant: number | null;
  modePaiement: ModePaiement;
  reference: string | null;
}

/** Limite affichée : « 12 / 15 » ou « 12 / illimité ». */
export function libelleLimite(utilise: number, maximum: number | null): string {
  return `${utilise} / ${maximum === null ? 'illimité' : maximum}`;
}

/** Compte d'un hôtel, vu par l'administrateur (fiche de l'hôtel). */
export interface UtilisateurHotelAdmin {
  idUtilisateur: number;
  nomPrenom: string;
  login: string;
  role: RoleUtilisateur;
  roleLibelle: string;
  actif: boolean;
  motDePasseProvisoire: boolean;
}

/** Réponse de la réinitialisation : le mot de passe provisoire n'est donné qu'une fois. */
export interface MotDePasseProvisoire {
  login: string;
  motDePasseProvisoire: string;
}
