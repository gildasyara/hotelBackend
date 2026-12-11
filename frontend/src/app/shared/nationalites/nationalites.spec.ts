import { NATIONALITES, NATIONALITES_FREQUENTES, nationaliteOfficielle, suggererNationalites } from './nationalites';

describe('nationalites', () => {
  it('propose les nationalités fréquentes sans saisie', () => {
    expect(suggererNationalites('')).toEqual([...NATIONALITES_FREQUENTES]);
  });

  it('ignore les accents et les majuscules', () => {
    expect(suggererNationalites('BURKINABE')).toEqual(['Burkinabè']);
    expect(suggererNationalites('ivoi')).toEqual(['Ivoirienne']);
    expect(suggererNationalites('niger')).toEqual(['Nigérienne', 'Nigériane']);
  });

  it('corrige l\'écriture d\'une nationalité connue et garde une saisie libre', () => {
    expect(nationaliteOfficielle(' senegalaise ')).toBe('Sénégalaise');
    expect(nationaliteOfficielle('Franco-ivoirienne')).toBe('Franco-ivoirienne');
  });

  it('contient chaque nationalité fréquente, sans doublon', () => {
    expect(new Set(NATIONALITES).size).toBe(NATIONALITES.length);
    for (const nationalite of NATIONALITES_FREQUENTES) {
      expect(NATIONALITES).toContain(nationalite);
    }
  });
});
