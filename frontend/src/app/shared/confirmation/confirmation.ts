import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialog, MatDialogModule } from '@angular/material/dialog';
import { Observable, map } from 'rxjs';

/** Texte de la fenêtre de confirmation. */
export interface DonneesConfirmation {
  titre: string;
  message: string;
  /** Libellé du bouton de confirmation (par défaut « Confirmer »). */
  boutonConfirmer?: string;
  /** Action destructive (suppression) : bouton en rouge. */
  danger?: boolean;
}

/**
 * Fenêtre « Êtes-vous sûr ? ». Se ferme en renvoyant true si l'utilisateur confirme.
 */
@Component({
  selector: 'app-confirmation',
  imports: [MatButtonModule, MatDialogModule],
  template: `
    <h2 mat-dialog-title>{{ donnees.titre }}</h2>
    <mat-dialog-content>
      <p class="message">{{ donnees.message }}</p>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button [mat-dialog-close]="false">Annuler</button>
      <button mat-flat-button [class.danger]="donnees.danger" [mat-dialog-close]="true" cdkFocusInitial>
        {{ donnees.boutonConfirmer ?? 'Confirmer' }}
      </button>
    </mat-dialog-actions>
  `,
  styles: `
    .message {
      margin: 0;
      max-width: 420px;
    }

    .danger {
      --mat-button-filled-container-color: var(--mat-sys-error);
      --mat-button-filled-label-text-color: var(--mat-sys-on-error);
    }
  `,
})
export class Confirmation {
  protected readonly donnees = inject<DonneesConfirmation>(MAT_DIALOG_DATA);
}

/** Ouvre la fenêtre de confirmation ; émet true si l'utilisateur confirme. */
export function demanderConfirmation(dialogue: MatDialog, donnees: DonneesConfirmation): Observable<boolean> {
  return dialogue
    .open<Confirmation, DonneesConfirmation, boolean>(Confirmation, { data: donnees })
    .afterClosed()
    .pipe(map((reponse) => reponse === true));
}
