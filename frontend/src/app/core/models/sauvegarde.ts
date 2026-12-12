/** Origine d'une sauvegarde (module M8). */
export type TypeSauvegarde = 'MANUELLE' | 'AUTOMATIQUE' | 'AVANT_RESTAURATION';

/** Une sauvegarde (fichier .zip) d'un hôtel ou de la base centrale. */
export interface Sauvegarde {
  /** Nom du fichier sur le serveur, ex. 2026-12-12_020000_AUTOMATIQUE.zip */
  nom: string;
  type: TypeSauvegarde;
  typeLibelle: string;
  /** Date et heure de la sauvegarde (ISO). */
  date: string;
  /** Taille en octets. */
  taille: number;
}

export interface ReponseCreationSauvegarde {
  sauvegarde: Sauvegarde;
  sauvegardes: Sauvegarde[];
}

export interface ReponseRestauration {
  message: string;
  sauvegardeDeSecurite: Sauvegarde;
  sauvegardes: Sauvegarde[];
}

const UNITES = ['o', 'Ko', 'Mo', 'Go'];

/** Taille lisible : 512 o, 12,4 Ko, 3,2 Mo... */
export function libelleTaille(octets: number): string {
  let valeur = octets;
  let unite = 0;
  while (valeur >= 1024 && unite < UNITES.length - 1) {
    valeur /= 1024;
    unite++;
  }
  const texte = unite === 0 ? String(valeur) : valeur.toFixed(1).replace('.', ',');
  return `${texte} ${UNITES[unite]}`;
}
