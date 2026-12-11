/**
 * Dates « calendrier » au format AAAA-MM-JJ (celui de l'API et des champs <input type="date">).
 * Les calculs se font en UTC pour ne jamais être décalés par le fuseau horaire du navigateur.
 */

/** Date du jour en heure locale, au format AAAA-MM-JJ. */
export function aujourdHui(): string {
  const maintenant = new Date();
  const decalage = maintenant.getTimezoneOffset() * 60_000;
  return new Date(maintenant.getTime() - decalage).toISOString().slice(0, 10);
}

/** Ajoute (ou retire) des jours à une date AAAA-MM-JJ. */
export function ajouterJours(date: string, jours: number): string {
  const [annee, mois, jour] = date.split('-').map(Number);
  return new Date(Date.UTC(annee, mois - 1, jour + jours)).toISOString().slice(0, 10);
}

/** Nombre de nuits entre deux dates AAAA-MM-JJ (0 si l'une est absente ou invalide). */
export function nombreNuits(arrivee: string, depart: string): number {
  const debut = Date.parse(`${arrivee}T00:00:00Z`);
  const fin = Date.parse(`${depart}T00:00:00Z`);
  if (Number.isNaN(debut) || Number.isNaN(fin)) {
    return 0;
  }
  return Math.round((fin - debut) / 86_400_000);
}
