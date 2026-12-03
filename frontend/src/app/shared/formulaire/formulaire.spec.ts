import { HttpErrorResponse } from '@angular/common/http';
import { FormControl, FormGroup } from '@angular/forms';

import {
  MOTIF_LOGIN,
  MOTIF_MOT_DE_PASSE,
  appliquerErreursServeur,
  champsIdentiques,
  messageErreur,
} from './formulaire';

describe('Outils de formulaire', () => {
  it('accepte les mêmes logins et mots de passe que le backend', () => {
    expect(MOTIF_LOGIN.test('awa.traore')).toBe(true);
    expect(MOTIF_LOGIN.test('a b')).toBe(false);
    expect(MOTIF_LOGIN.test('éric')).toBe(false);
    expect(MOTIF_MOT_DE_PASSE.test('Secret2026')).toBe(true);
    expect(MOTIF_MOT_DE_PASSE.test('12345678')).toBe(false);
    expect(MOTIF_MOT_DE_PASSE.test('motdepasse')).toBe(false);
  });

  it('signale deux mots de passe différents sur le champ de confirmation', () => {
    const formulaire = new FormGroup(
      { motDePasse: new FormControl('Secret2026'), confirmation: new FormControl('Autre2026') },
      { validators: champsIdentiques('motDePasse', 'confirmation') },
    );

    expect(messageErreur(formulaire.controls.confirmation)).toBe('Les deux mots de passe ne sont pas identiques.');

    formulaire.controls.confirmation.setValue('Secret2026');
    expect(formulaire.controls.confirmation.errors).toBeNull();
  });

  it("place les erreurs 422 de l'API sous les champs, y compris imbriqués", () => {
    const formulaire = new FormGroup({
      gerant: new FormGroup({ login: new FormControl('awa') }),
    });
    const erreur = new HttpErrorResponse({
      status: 422,
      error: {
        message: 'Les données saisies sont invalides.',
        errors: { 'gerant.login': ['Cet identifiant est déjà utilisé.'] },
      },
    });

    expect(appliquerErreursServeur(formulaire, erreur)).toBeNull();
    expect(messageErreur(formulaire.get('gerant.login'))).toBe('Cet identifiant est déjà utilisé.');
  });

  it('renvoie en message général les erreurs sans champ correspondant', () => {
    const formulaire = new FormGroup({ login: new FormControl('') });
    const erreur = new HttpErrorResponse({
      status: 422,
      error: { message: 'Invalide', errors: { role: ["L'hôtel doit garder au moins un gérant actif."] } },
    });

    expect(appliquerErreursServeur(formulaire, erreur)).toBe("L'hôtel doit garder au moins un gérant actif.");
  });

  it('ignore les erreurs qui ne sont pas des erreurs de saisie', () => {
    const formulaire = new FormGroup({ login: new FormControl('') });
    expect(appliquerErreursServeur(formulaire, new HttpErrorResponse({ status: 500 }))).toBeNull();
  });
});
