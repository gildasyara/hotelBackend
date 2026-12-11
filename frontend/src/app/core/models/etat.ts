import { Occupation } from './occupation';
import { Reservation } from './reservation';

/** Type d'une colonne d'état, identique à Etat::TYPES côté backend. */
export type TypeColonneEtat = 'texte' | 'date' | 'dateHeure' | 'nombre' | 'montant';

export interface ColonneEtat {
  cle: string;
  libelle: string;
  type: TypeColonneEtat;
}

/** Valeurs d'une ligne : dates AAAA-MM-JJ (ou AAAA-MM-JJ HH:MM), montants en nombre. */
export type LigneEtat = Record<string, string | number | null>;

/** Tableau de synthèse affiché avant le détail (ex. recettes par mode de paiement). */
export interface TableauEtat {
  titre: string;
  colonnes: ColonneEtat[];
  lignes: LigneEtat[];
  totaux: LigneEtat[];
}

/** État imprimable tel que renvoyé par l'API (Etat::versTableau()). */
export interface Etat {
  code: string;
  titre: string;
  periode: string;
  colonnes: ColonneEtat[];
  lignes: LigneEtat[];
  totaux: LigneEtat[];
  tableaux: TableauEtat[];
  messageVide: string;
}

/** Formats d'export, identiques à ExportEtatService::FORMATS. */
export type FormatEtat = 'pdf' | 'xlsx';

/** Tableau de bord (GET /tableau-de-bord). */
export interface TableauDeBord {
  chambres: {
    total: number;
    /** Nombre de chambres par EtatChambre. */
    parEtat: Record<string, number>;
    /** Chambres occupées / chambres hors maintenance, en % ; null sans chambre utilisable. */
    tauxOccupation: number | null;
  };
  activite: {
    /** Séjours en cours et personnes hébergées. */
    clients: number;
    personnes: number;
    /** Arrivées et départs enregistrés aujourd'hui. */
    arrivees: number;
    departs: number;
  };
  /** Réservations dont le client est attendu aujourd'hui (ou en retard). */
  arriveesAttendues: Reservation[];
  /** Séjours en cours dont le départ est prévu aujourd'hui ou dépassé. */
  departsPrevus: Occupation[];
  /** Argent encaissé ; null pour le réceptionniste. */
  recettes: {
    aujourdHui: number;
    moisEnCours: number;
    /** Ce que doivent les clients présents s'ils partaient aujourd'hui. */
    aEncaisser: number;
  } | null;
}

const NOMBRES = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

/** Valeur d'une cellule telle qu'affichée (mêmes formats que le PDF). */
export function formaterValeurEtat(valeur: string | number | null | undefined, type: TypeColonneEtat): string {
  if (valeur === null || valeur === undefined || valeur === '') {
    return '';
  }
  switch (type) {
    case 'montant':
      return `${NOMBRES.format(Number(valeur))} F`;
    case 'nombre':
      return NOMBRES.format(Number(valeur));
    case 'date':
    case 'dateHeure': {
      const [date, heure] = String(valeur).split(' ');
      const [annee, mois, jour] = date.split('-');
      if (!jour) {
        return String(valeur);
      }
      return `${jour}/${mois}/${annee}` + (type === 'dateHeure' && heure ? ` ${heure.slice(0, 5)}` : '');
    }
    default:
      return String(valeur);
  }
}

/** Les nombres et les montants sont alignés à droite. */
export function estAligneADroite(type: TypeColonneEtat): boolean {
  return type === 'nombre' || type === 'montant';
}
