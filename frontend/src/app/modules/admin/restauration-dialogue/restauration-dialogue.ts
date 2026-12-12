import { DatePipe } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';

import { Sauvegarde } from '../../../core/models/sauvegarde';

export interface DonneesRestauration {
  designation: string;
  sauvegarde: Sauvegarde;
}

/**
 * Confirmation d'une restauration : il faut taper le nom exact de l'hôtel.
 * Se ferme en renvoyant ce nom (ou rien si l'administrateur annule).
 */
@Component({
  selector: 'app-restauration-dialogue',
  imports: [DatePipe, FormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule],
  template: `
    <h2 mat-dialog-title>Restaurer « {{ donnees.designation }} » ?</h2>
    <mat-dialog-content>
      <p>
        Toutes les données actuelles de l'hôtel (chambres, clients, réservations, séjours, paiements, logo) vont être
        remplacées par celles du <strong>{{ donnees.sauvegarde.date | date: 'dd/MM/yyyy à HH:mm' }}</strong>.
        Ce qui a été saisi depuis sera perdu.
      </p>
      <p>
        Par précaution, une sauvegarde « Avant restauration » de l'état actuel est faite juste avant : vous pourrez
        revenir en arrière. Les comptes des utilisateurs et l'abonnement ne sont pas modifiés.
      </p>
      <mat-form-field appearance="outline" class="champ">
        <mat-label>Tapez le nom de l'hôtel pour confirmer</mat-label>
        <input matInput [ngModel]="saisie()" (ngModelChange)="saisie.set($event)" autocomplete="off" />
      </mat-form-field>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button mat-dialog-close>Annuler</button>
      <button mat-flat-button class="danger" [disabled]="!confirme()" [mat-dialog-close]="saisie().trim()">
        Restaurer
      </button>
    </mat-dialog-actions>
  `,
  styles: `
    mat-dialog-content {
      max-width: 480px;
    }

    .champ {
      width: 100%;
    }

    .danger:not(:disabled) {
      color: var(--mat-sys-on-error);
      background: var(--mat-sys-error);
    }
  `,
})
export class RestaurationDialogue {
  protected readonly donnees = inject<DonneesRestauration>(MAT_DIALOG_DATA);
  protected readonly saisie = signal('');
  protected readonly confirme = computed(() => this.saisie().trim() === this.donnees.designation);
}
