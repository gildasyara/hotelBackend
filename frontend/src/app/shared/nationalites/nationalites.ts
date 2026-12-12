/**
 * Nationalités proposées à la saisie d'une fiche client (forme féminine : « nationalité ivoirienne »).
 *
 * - NATIONALITES_FREQUENTES : affichées en premier (Afrique de l'Ouest et voisins).
 * - NATIONALITES : tous les États membres de l'ONU, plus quelques cas courants.
 * La saisie libre reste possible (apatride, double nationalité...).
 */
export const NATIONALITES_FREQUENTES: readonly string[] = [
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

export const NATIONALITES: readonly string[] = [
  'Afghane', 'Albanaise', 'Algérienne', 'Allemande', 'Américaine', 'Andorrane', 'Angolaise',
  'Antiguaise et barbudienne', 'Argentine', 'Arménienne', 'Australienne', 'Autrichienne', 'Azerbaïdjanaise',
  'Bahaméenne', 'Bahreïnienne', 'Bangladaise', 'Barbadienne', 'Belge', 'Bélizienne', 'Béninoise', 'Bhoutanaise',
  'Biélorusse', 'Birmane', 'Bolivienne', 'Bosnienne', 'Botswanaise', 'Brésilienne', 'Britannique', 'Brunéienne',
  'Bulgare', 'Burkinabè', 'Burundaise', 'Cambodgienne', 'Camerounaise', 'Canadienne', 'Cap-verdienne',
  'Centrafricaine', 'Chilienne', 'Chinoise', 'Chypriote', 'Colombienne', 'Comorienne', 'Congolaise (Brazzaville)',
  'Congolaise (RD Congo)', 'Costaricienne', 'Croate', 'Cubaine', 'Danoise', 'Djiboutienne', 'Dominicaine',
  'Dominiquaise', 'Égyptienne', 'Émirienne', 'Équatorienne', 'Érythréenne', 'Espagnole', 'Estonienne',
  'Eswatinienne', 'Éthiopienne', 'Fidjienne', 'Finlandaise', 'Française', 'Gabonaise', 'Gambienne', 'Géorgienne',
  'Ghanéenne', 'Grecque', 'Grenadienne', 'Guatémaltèque', 'Guinéenne', 'Bissau-guinéenne', 'Équato-guinéenne',
  'Guyanienne', 'Haïtienne', 'Hondurienne', 'Hongroise', 'Indienne', 'Indonésienne', 'Irakienne', 'Iranienne',
  'Irlandaise', 'Islandaise', 'Israélienne', 'Italienne', 'Ivoirienne', 'Jamaïcaine', 'Japonaise', 'Jordanienne',
  'Kazakhe', 'Kényane', 'Kirghize', 'Kiribatienne', 'Koweïtienne', 'Laotienne', 'Lesothane', 'Lettone',
  'Libanaise', 'Libérienne', 'Libyenne', 'Liechtensteinoise', 'Lituanienne', 'Luxembourgeoise', 'Macédonienne',
  'Malgache', 'Malaisienne', 'Malawite', 'Maldivienne', 'Malienne', 'Maltaise', 'Marocaine', 'Marshallaise',
  'Mauricienne', 'Mauritanienne', 'Mexicaine', 'Micronésienne', 'Moldave', 'Monégasque', 'Mongole',
  'Monténégrine', 'Mozambicaine', 'Namibienne', 'Nauruane', 'Népalaise', 'Nicaraguayenne', 'Nigérienne',
  'Nigériane', 'Nord-coréenne', 'Norvégienne', 'Néo-zélandaise', 'Omanaise', 'Ougandaise', 'Ouzbèke',
  'Pakistanaise', 'Palaosienne', 'Palestinienne', 'Panaméenne', 'Papouasienne', 'Paraguayenne', 'Néerlandaise',
  'Péruvienne', 'Philippine', 'Polonaise', 'Portugaise', 'Qatarienne', 'Roumaine', 'Russe', 'Rwandaise',
  'Saint-lucienne', 'Kittitienne et névicienne', 'Saint-marinaise', 'Saint-vincentaise', 'Salomonaise',
  'Salvadorienne', 'Samoane', 'Santoméenne', 'Saoudienne', 'Sénégalaise', 'Serbe', 'Seychelloise',
  'Sierra-léonaise', 'Singapourienne', 'Slovaque', 'Slovène', 'Somalienne', 'Soudanaise', 'Sud-africaine',
  'Sud-coréenne', 'Sud-soudanaise', 'Sri-lankaise', 'Suédoise', 'Suisse', 'Surinamaise', 'Syrienne',
  'Tadjike', 'Tanzanienne', 'Tchadienne', 'Tchèque', 'Thaïlandaise', 'Timoraise', 'Togolaise', 'Tongienne',
  'Trinidadienne', 'Tunisienne', 'Turkmène', 'Turque', 'Tuvaluane', 'Ukrainienne', 'Uruguayenne', 'Vanuatuane',
  'Vaticane', 'Vénézuélienne', 'Vietnamienne', 'Yéménite', 'Zambienne', 'Zimbabwéenne',
  'Apatride',
];

/** Texte comparable : sans accents, sans majuscules, sans espaces en trop. */
export function normaliser(texte: string): string {
  return texte
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase()
    .trim();
}

/**
 * Suggestions pour une saisie : les fréquentes si rien n'est tapé ; sinon celles qui commencent
 * par la saisie, puis celles qui la contiennent (accents et majuscules ignorés).
 */
export function suggererNationalites(saisie: string, maximum = 12): string[] {
  const recherche = normaliser(saisie);
  if (!recherche) {
    return [...NATIONALITES_FREQUENTES];
  }

  const debut: string[] = [];
  const milieu: string[] = [];
  for (const nationalite of NATIONALITES) {
    const valeur = normaliser(nationalite);
    if (valeur.startsWith(recherche)) {
      debut.push(nationalite);
    } else if (valeur.includes(recherche)) {
      milieu.push(nationalite);
    }
  }
  return [...debut, ...milieu].slice(0, maximum);
}

/**
 * Écriture officielle d'une nationalité saisie à la main (« burkinabe » → « Burkinabè »),
 * ou la saisie telle quelle si elle n'est pas dans la liste.
 */
export function nationaliteOfficielle(saisie: string): string {
  const recherche = normaliser(saisie);
  return NATIONALITES.find((nationalite) => normaliser(nationalite) === recherche) ?? saisie.trim();
}
