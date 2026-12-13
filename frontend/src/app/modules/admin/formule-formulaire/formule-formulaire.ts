import { DecimalPipe } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';

import { FormuleAdmin, ReponseModificationFormule } from '../../../core/models/abonnement';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { AbonnementService } from '../../abonnement/abonnement.service';

/**
 * Réglage d'une formule par l'administrateur : prix mensuel et limites.
 * Se ferme en renvoyant la réponse du serveur si la formule est enregistrée.
 */
@Component({
  selector: 'app-formule-formulaire',
  imports: [
    DecimalPipe,
    ReactiveFormsModule,
    MatButtonModule,
    MatCheckboxModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
  ],
  template: `
    <h2 mat-dialog-title>Formule {{ formule.designation }}</h2>

    <form [formGroup]="formulaire" (ngSubmit)="enregistrer()" novalidate>
      <mat-dialog-content class="champs">
        @if (messageGeneral()) {
          <p class="message-erreur" role="alert">{{ messageGeneral() }}</p>
        }

        <mat-form-field appearance="outline">
          <mat-label>Prix par mois (F)</mat-label>
          <input matInput type="number" min="0" formControlName="prixMensuel" />
          <mat-hint>Actuellement {{ formule.prixMensuel | number: '1.0-0' }} F. Vaut pour les prochains paiements.</mat-hint>
          <mat-error>{{ messageErreur(formulaire.controls.prixMensuel) }}</mat-error>
        </mat-form-field>

        <mat-checkbox formControlName="chambresIllimitees">Chambres illimitées</mat-checkbox>

        @if (!valeurs().chambresIllimitees) {
          <mat-form-field appearance="outline">
            <mat-label>Nombre maximum de chambres</mat-label>
            <input matInput type="number" min="1" formControlName="nombreChambresMax" />
            <mat-error>{{ messageErreur(formulaire.controls.nombreChambresMax) }}</mat-error>
          </mat-form-field>
        }

        <mat-form-field appearance="outline">
          <mat-label>Nombre maximum d'utilisateurs actifs</mat-label>
          <input matInput type="number" min="1" formControlName="nombreUtilisateursMax" />
          <mat-hint>Gérant compris.</mat-hint>
          <mat-error>{{ messageErreur(formulaire.controls.nombreUtilisateursMax) }}</mat-error>
        </mat-form-field>

        <p class="information">
          {{ formule.nombreHotels }} hôtel(s) utilisent cette formule aujourd'hui. Les paiements déjà enregistrés
          gardent leur montant.
        </p>

        @if (limiteAbaissee()) {
          <p class="avertissement" role="status">
            Vous abaissez une limite. Un hôtel qui la dépasse déjà garde ses chambres et ses comptes, mais ne pourra
            plus en ajouter. La liste de ces hôtels s'affichera après l'enregistrement.
          </p>
        }
      </mat-dialog-content>

      <mat-dialog-actions align="end">
        <button mat-button type="button" mat-dialog-close>Annuler</button>
        <button mat-flat-button type="submit" [disabled]="envoiEnCours()">Enregistrer</button>
      </mat-dialog-actions>
    </form>
  `,
  styles: `
    .champs {
      display: flex;
      flex-direction: column;
      gap: 4px;
      min-width: min(420px, 80vw);
      max-width: 480px;
    }

    mat-checkbox {
      margin: 4px 0 12px;
    }

    .information {
      margin: 8px 0 0;
      color: var(--mat-sys-on-surface-variant);
    }

    .avertissement {
      margin: 8px 0 0;
      padding: 8px 12px;
      border-radius: 8px;
      color: var(--mat-sys-on-tertiary-container);
      background: var(--mat-sys-tertiary-container);
    }
  `,
})
export class FormuleFormulaire {
  private readonly abonnementService = inject(AbonnementService);
  private readonly fenetre = inject(MatDialogRef<FormuleFormulaire, ReponseModificationFormule>);

  protected readonly formule = inject<FormuleAdmin>(MAT_DIALOG_DATA);
  protected readonly messageErreur = messageErreur;

  protected readonly formulaire = inject(NonNullableFormBuilder).group({
    prixMensuel: [this.formule.prixMensuel, [Validators.required, Validators.min(0)]],
    chambresIllimitees: [this.formule.nombreChambresMax === null],
    nombreChambresMax: [this.formule.nombreChambresMax ?? 1, [Validators.required, Validators.min(1)]],
    nombreUtilisateursMax: [this.formule.nombreUtilisateursMax, [Validators.required, Validators.min(1)]],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);

  protected readonly valeurs = toSignal(this.formulaire.valueChanges, { initialValue: this.formulaire.getRawValue() });

  /** Vrai si l'une des limites devient plus basse qu'aujourd'hui (illimité compris). */
  protected readonly limiteAbaissee = computed(() => {
    const { chambresIllimitees, nombreChambresMax, nombreUtilisateursMax } = this.valeurs();
    const ancienneChambres = this.formule.nombreChambresMax;
    const chambresBaissent =
      !chambresIllimitees && (ancienneChambres === null || (nombreChambresMax ?? 0) < ancienneChambres);

    return chambresBaissent || (nombreUtilisateursMax ?? 0) < this.formule.nombreUtilisateursMax;
  });

  constructor() {
    // « Chambres illimitées » coché : le nombre de chambres n'est ni saisi ni vérifié.
    const basculer = (illimitees: boolean) => {
      const champ = this.formulaire.controls.nombreChambresMax;
      if (illimitees) {
        champ.disable();
      } else {
        champ.enable();
      }
    };
    basculer(this.formulaire.controls.chambresIllimitees.value);
    this.formulaire.controls.chambresIllimitees.valueChanges.subscribe(basculer);
  }

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);
    const { prixMensuel, chambresIllimitees, nombreChambresMax, nombreUtilisateursMax } = this.formulaire.getRawValue();

    this.abonnementService
      .modifierFormule(this.formule.idFormule, {
        prixMensuel,
        nombreChambresMax: chambresIllimitees ? null : nombreChambresMax,
        nombreUtilisateursMax,
      })
      .subscribe({
        next: (reponse) => this.fenetre.close(reponse),
        error: (erreur: unknown) => {
          this.envoiEnCours.set(false);
          this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
        },
      });
  }
}
