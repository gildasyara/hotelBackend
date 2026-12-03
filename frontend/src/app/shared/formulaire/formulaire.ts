import { HttpErrorResponse, HttpStatusCode } from '@angular/common/http';
import { AbstractControl, FormGroup, ValidationErrors, ValidatorFn, Validators } from '@angular/forms';

import { ErreurApi } from '../../core/models/session';

/**
 * Outils communs aux formulaires.
 * Les règles reprennent celles du backend (app/Http/Requests/ReglesUtilisateur.php).
 */

/** Login : lettres sans accent, chiffres, point, tiret, underscore (3 à 50 caractères). */
export const MOTIF_LOGIN = /^[A-Za-z0-9._-]{3,50}$/;

/** Mot de passe : au moins 8 caractères, dont une lettre et un chiffre. */
export const LONGUEUR_MIN_MOT_DE_PASSE = 8;
export const MOTIF_MOT_DE_PASSE = /^(?=.*\p{L})(?=.*\d).+$/u;

export const validateursLogin = [Validators.required, Validators.pattern(MOTIF_LOGIN)];

export const validateursMotDePasse = [
  Validators.required,
  Validators.minLength(LONGUEUR_MIN_MOT_DE_PASSE),
  Validators.maxLength(100),
  Validators.pattern(MOTIF_MOT_DE_PASSE),
];

/**
 * Validateur de groupe : les deux champs doivent être identiques.
 * L'erreur "differents" est posée sur le champ de confirmation.
 */
export function champsIdentiques(champ: string, confirmation: string): ValidatorFn {
  return (groupe: AbstractControl): ValidationErrors | null => {
    const controleConfirmation = groupe.get(confirmation);
    if (!controleConfirmation) {
      return null;
    }

    const differents = !!controleConfirmation.value && groupe.get(champ)?.value !== controleConfirmation.value;
    const erreurs = { ...(controleConfirmation.errors ?? {}) };

    if (differents) {
      erreurs['differents'] = true;
    } else {
      delete erreurs['differents'];
    }
    controleConfirmation.setErrors(Object.keys(erreurs).length ? erreurs : null);

    return null;
  };
}

/** Message d'erreur en français du premier problème d'un champ. */
export function messageErreur(controle: AbstractControl | null): string {
  const erreurs = controle?.errors;
  if (!erreurs) {
    return '';
  }
  if (erreurs['serveur']) {
    return erreurs['serveur'] as string;
  }
  if (erreurs['required']) {
    return 'Ce champ est obligatoire.';
  }
  if (erreurs['email']) {
    return 'Adresse e-mail invalide.';
  }
  if (erreurs['minlength']) {
    return `Au moins ${erreurs['minlength'].requiredLength} caractères.`;
  }
  if (erreurs['maxlength']) {
    return `Au plus ${erreurs['maxlength'].requiredLength} caractères.`;
  }
  if (erreurs['differents']) {
    return 'Les deux mots de passe ne sont pas identiques.';
  }
  if (erreurs['pattern']) {
    const motif = String(erreurs['pattern'].requiredPattern);
    if (motif === String(MOTIF_LOGIN)) {
      return 'Lettres sans accent, chiffres, « . », « - » ou « _ » (3 à 50 caractères).';
    }
    if (motif === String(MOTIF_MOT_DE_PASSE)) {
      return 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }
    return 'Format invalide.';
  }
  return 'Valeur invalide.';
}

/**
 * Place les erreurs de validation renvoyées par l'API (422) sous les champs correspondants.
 * Les clés de l'API ("gerant.login") correspondent aux chemins du formulaire.
 *
 * @returns un message général à afficher, ou null si toutes les erreurs ont trouvé leur champ.
 */
export function appliquerErreursServeur(formulaire: FormGroup, erreur: unknown): string | null {
  if (!(erreur instanceof HttpErrorResponse) || erreur.status !== HttpStatusCode.UnprocessableEntity) {
    return null;
  }

  const corps = erreur.error as ErreurApi | null;
  const messagesSansChamp: string[] = [];

  for (const [chemin, messages] of Object.entries(corps?.errors ?? {})) {
    const controle = formulaire.get(chemin);
    if (controle) {
      controle.setErrors({ ...(controle.errors ?? {}), serveur: messages[0] });
      controle.markAsTouched();
    } else {
      messagesSansChamp.push(messages[0]);
    }
  }

  if (messagesSansChamp.length) {
    return messagesSansChamp.join(' ');
  }
  return corps?.errors ? null : (corps?.message ?? null);
}
