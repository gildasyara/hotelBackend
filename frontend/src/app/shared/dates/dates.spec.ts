import { ajouterJours, nombreNuits } from './dates';

describe('dates', () => {
  it('ajoute des jours en changeant de mois et d\'année', () => {
    expect(ajouterJours('2026-12-30', 3)).toBe('2027-01-02');
    expect(ajouterJours('2027-03-01', -1)).toBe('2027-02-28');
  });

  it('compte les nuits entre deux dates', () => {
    expect(nombreNuits('2027-01-10', '2027-01-13')).toBe(3);
    expect(nombreNuits('2027-01-10', '2027-01-10')).toBe(0);
    expect(nombreNuits('2027-01-10', '')).toBe(0);
  });
});
