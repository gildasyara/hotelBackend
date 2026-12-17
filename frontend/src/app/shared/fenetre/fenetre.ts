import { MatDialogConfig } from '@angular/material/dialog';

/**
 * Réglages des grandes fenêtres de saisie (réservation, séjour, client).
 *
 * Plus larges que la taille par défaut, et leur contenu peut occuper presque toute la hauteur
 * de l'écran (Angular Material le limite sinon à 65 %) : voir la classe `fenetre-formulaire`
 * dans styles.scss.
 */
export const FENETRE_FORMULAIRE = {
  width: '960px',
  maxWidth: '95vw',
  maxHeight: '95vh',
  panelClass: 'fenetre-formulaire',
  autoFocus: 'first-tabbable',
} as const satisfies MatDialogConfig;
