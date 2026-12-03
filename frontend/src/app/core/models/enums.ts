/**
 * Miroir TypeScript des enums PHP du backend (app/Enums).
 * Les valeurs doivent rester identiques à celles stockées en base.
 */
export enum EtatChambre {
  LIBRE = 'LIBRE',
  OCCUPEE = 'OCCUPEE',
  A_NETTOYER = 'A_NETTOYER',
  EN_MAINTENANCE = 'EN_MAINTENANCE',
}

export enum TypePiece {
  CNIB = 'CNIB',
  PASSEPORT = 'PASSEPORT',
  PERMIS_CONDUIRE = 'PERMIS_CONDUIRE',
  CARTE_CONSULAIRE = 'CARTE_CONSULAIRE',
}

export enum ModePaiement {
  ESPECES = 'ESPECES',
  ORANGE_MONEY = 'ORANGE_MONEY',
  MOOV_MONEY = 'MOOV_MONEY',
  CARTE_BANCAIRE = 'CARTE_BANCAIRE',
}

export enum StatutReservation {
  EN_ATTENTE = 'EN_ATTENTE',
  CONFIRMEE = 'CONFIRMEE',
  ANNULEE = 'ANNULEE',
  CONVERTIE = 'CONVERTIE',
}

export enum MoyenTransport {
  VOITURE = 'VOITURE',
  MOTO = 'MOTO',
  CAR = 'CAR',
  AVION = 'AVION',
  AUTRE = 'AUTRE',
}

export enum RoleUtilisateur {
  GERANT = 'GERANT',
  RECEPTIONNISTE = 'RECEPTIONNISTE',
  COMPTABLE = 'COMPTABLE',
}

export enum StatutAbonnement {
  ESSAI = 'ESSAI',
  ACTIF = 'ACTIF',
  EXPIRE = 'EXPIRE',
  RESILIE = 'RESILIE',
}

export enum StatutSociete {
  ACTIVE = 'ACTIVE',
  SUSPENDUE = 'SUSPENDUE',
}
