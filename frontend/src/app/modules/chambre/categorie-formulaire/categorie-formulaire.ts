import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';

import { CategorieChambre } from '../../../core/models/chambre';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { ChambreService } from '../chambre.service';

/**
 * Fenêtre de création / modification d'une catégorie (données : la catégorie, ou null).
 * Se ferme en renvoyant la catégorie enregistrée.
 */
@Component({
  selector: 'app-categorie-formulaire',
  imports: [ReactiveFormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule],
  template: `
    <h2 mat-dialog-title>{{ categorie ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</h2>

    <form [formGroup]="formulaire" (ngSubmit)="enregistrer()" novalidate>
      <mat-dialog-content class="champs">
        @if (messageGeneral()) {
          <p class="message-erreur" role="alert">{{ messageGeneral() }}</p>
        }
        <mat-form-field appearance="outline">
          <mat-label>Nom de la catégorie</mat-label>
          <input matInput formControlName="designation" cdkFocusInitial />
          <mat-hint>Ex. : Standard, VIP, Suite</mat-hint>
          <mat-error>{{ messageErreur(formulaire.controls.designation) }}</mat-error>
        </mat-form-field>
      </mat-dialog-content>

      <mat-dialog-actions align="end">
        <button mat-button type="button" mat-dialog-close>Annuler</button>
        <button mat-flat-button type="submit" [disabled]="envoiEnCours()">
          {{ categorie ? 'Enregistrer' : 'Créer' }}
        </button>
      </mat-dialog-actions>
    </form>
  `,
  styles: `
    .champs {
      display: flex;
      flex-direction: column;
      min-width: min(380px, 80vw);
    }
  `,
})
export class CategorieFormulaire {
  private readonly chambreService = inject(ChambreService);
  private readonly fenetre = inject(MatDialogRef<CategorieFormulaire, CategorieChambre>);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly categorie = inject<CategorieChambre | null>(MAT_DIALOG_DATA);

  protected readonly formulaire = this.fb.group({
    designation: [this.categorie?.designation ?? '', [Validators.required, Validators.maxLength(100)]],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    const designation = this.formulaire.getRawValue().designation.trim();
    const requete = this.categorie
      ? this.chambreService.modifierCategorie(this.categorie.idCategorieChambre, designation)
      : this.chambreService.creerCategorie(designation);

    requete.subscribe({
      next: (categorie) => this.fenetre.close(categorie),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
