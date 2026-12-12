import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, computed, inject, signal } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

import { FicheHotelAdmin, Formule } from '../../../core/models/abonnement';
import { ModePaiement } from '../../../core/models/enums';
import { LIBELLES_MODE_PAIEMENT } from '../../../core/models/reservation';
import { ajouterJours, aujourdHui } from '../../../shared/dates/dates';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { AbonnementService } from '../../abonnement/abonnement.service';

export interface DonneesFormulairePaiementAbonnement {
  hotel: FicheHotelAdmin;
  formules: Formule[];
}

const DUREES_MOIS = [1, 3, 6, 12];

/**
 * Enregistrement d'un paiement d'abonnement par l'administrateur.
 * Se ferme en renvoyant true si le paiement est enregistré.
 */
@Component({
  selector: 'app-paiement-abonnement-formulaire',
  imports: [
    DatePipe,
    DecimalPipe,
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatSelectModule,
  ],
  template: `
    <h2 mat-dialog-title>Paiement · {{ donnees.hotel.designation }}</h2>

    <form [formGroup]="formulaire" (ngSubmit)="enregistrer()" novalidate>
      <mat-dialog-content class="champs">
        @if (messageGeneral()) {
          <p class="message-erreur" role="alert">{{ messageGeneral() }}</p>
        }

        <mat-form-field appearance="outline">
          <mat-label>Formule</mat-label>
          <mat-select formControlName="idFormule">
            @for (f of donnees.formules; track f.idFormule) {
              <mat-option [value]="f.idFormule">{{ f.designation }} · {{ f.prixMensuel | number: '1.0-0' }} F / mois</mat-option>
            }
          </mat-select>
          <mat-error>{{ messageErreur(formulaire.controls.idFormule) }}</mat-error>
        </mat-form-field>

        <mat-form-field appearance="outline">
          <mat-label>Durée</mat-label>
          <mat-select formControlName="nombreMois">
            @for (mois of durees; track mois) {
              <mat-option [value]="mois">{{ mois }} mois</mat-option>
            }
          </mat-select>
          <mat-error>{{ messageErreur(formulaire.controls.nombreMois) }}</mat-error>
        </mat-form-field>

        <mat-form-field appearance="outline">
          <mat-label>Montant reçu (F)</mat-label>
          <input matInput type="number" min="0" formControlName="montant" />
          <mat-hint>Tarif : {{ montantTarif() | number: '1.0-0' }} F. Modifiez-le en cas de remise.</mat-hint>
          <mat-error>{{ messageErreur(formulaire.controls.montant) }}</mat-error>
        </mat-form-field>

        <mat-form-field appearance="outline">
          <mat-label>Mode de paiement</mat-label>
          <mat-select formControlName="modePaiement">
            @for (mode of modes; track mode) {
              <mat-option [value]="mode">{{ libellesModes[mode] }}</mat-option>
            }
          </mat-select>
        </mat-form-field>

        <mat-form-field appearance="outline">
          <mat-label>Référence (facultatif)</mat-label>
          <input matInput formControlName="reference" maxlength="100" />
          <mat-hint>N° de transaction Orange Money / Moov, n° de reçu…</mat-hint>
          <mat-error>{{ messageErreur(formulaire.controls.reference) }}</mat-error>
        </mat-form-field>

        <p class="periode">
          Nouvelle période : du <strong>{{ debut() | date: 'dd/MM/yyyy' }}</strong>
          @if (debutApresLesDroits()) {
            (lendemain de la fin des droits actuels)
          }
        </p>
      </mat-dialog-content>

      <mat-dialog-actions align="end">
        <button mat-button type="button" mat-dialog-close>Annuler</button>
        <button mat-flat-button type="submit" [disabled]="envoiEnCours()">Enregistrer le paiement</button>
      </mat-dialog-actions>
    </form>
  `,
  styles: `
    .champs {
      display: flex;
      flex-direction: column;
      gap: 4px;
      min-width: min(420px, 80vw);
    }

    .periode {
      margin: 8px 0 0;
    }
  `,
})
export class PaiementAbonnementFormulaire {
  private readonly abonnementService = inject(AbonnementService);
  private readonly fenetre = inject(MatDialogRef<PaiementAbonnementFormulaire, boolean>);

  protected readonly donnees = inject<DonneesFormulairePaiementAbonnement>(MAT_DIALOG_DATA);
  protected readonly durees = DUREES_MOIS;
  protected readonly modes = Object.values(ModePaiement);
  protected readonly libellesModes = LIBELLES_MODE_PAIEMENT;
  protected readonly messageErreur = messageErreur;

  protected readonly formulaire = inject(NonNullableFormBuilder).group({
    idFormule: [this.donnees.hotel.abonnement.formule.idFormule, Validators.required],
    nombreMois: [1, Validators.required],
    montant: [this.donnees.hotel.abonnement.formule.prixMensuel, [Validators.required, Validators.min(0)]],
    modePaiement: [ModePaiement.ORANGE_MONEY, Validators.required],
    reference: ['', Validators.maxLength(100)],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);

  private readonly valeurs = toSignal(this.formulaire.valueChanges, { initialValue: this.formulaire.getRawValue() });

  protected readonly montantTarif = computed(() => this.tarif(this.valeurs().idFormule, this.valeurs().nombreMois));

  /** Même règle que le serveur : le lendemain de la fin des droits, ou aujourd'hui s'ils sont terminés. */
  private readonly finDesDroits = this.donnees.hotel.abonnement.dateFin;
  protected readonly debutApresLesDroits = computed(() => !!this.finDesDroits && this.finDesDroits >= aujourdHui());
  protected readonly debut = computed(() =>
    this.debutApresLesDroits() ? ajouterJours(this.finDesDroits as string, 1) : aujourdHui(),
  );

  constructor() {
    // Le montant suit le tarif quand la formule ou la durée change.
    this.formulaire.controls.idFormule.valueChanges.subscribe(() => this.proposerMontant());
    this.formulaire.controls.nombreMois.valueChanges.subscribe(() => this.proposerMontant());
  }

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);
    const valeurs = this.formulaire.getRawValue();

    this.abonnementService
      .enregistrerPaiement(this.donnees.hotel.idSociete, {
        ...valeurs,
        reference: valeurs.reference.trim() || null,
      })
      .subscribe({
        next: () => this.fenetre.close(true),
        error: (erreur: unknown) => {
          this.envoiEnCours.set(false);
          this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
        },
      });
  }

  private proposerMontant(): void {
    const { idFormule, nombreMois } = this.formulaire.getRawValue();
    this.formulaire.controls.montant.setValue(this.tarif(idFormule, nombreMois));
  }

  private tarif(idFormule: number | undefined, nombreMois: number | undefined): number {
    const formule = this.donnees.formules.find((f) => f.idFormule === idFormule);
    return (formule?.prixMensuel ?? 0) * (nombreMois ?? 1);
  }
}
