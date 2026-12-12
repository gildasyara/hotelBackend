import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

import { ModePaiement } from '../../../core/models/enums';
import { Occupation, SoldeAuDepart } from '../../../core/models/occupation';
import { LIBELLES_MODE_PAIEMENT } from '../../../core/models/reservation';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { OccupationService } from '../occupation.service';

/** Versement pendant le séjour, ou départ du client (avec encaissement du solde). */
export interface DonneesPaiement {
  occupation: Occupation;
  depart: boolean;
}

/**
 * Fenêtre d'encaissement d'un versement, ou de départ du client.
 *
 * Au départ, on facture les nuits réellement passées : le solde doit être encaissé ;
 * si le client a payé plus de nuits qu'il n'en a passé, le trop-perçu lui est rendu.
 */
@Component({
  selector: 'app-paiement-formulaire',
  imports: [DatePipe, DecimalPipe, ReactiveFormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './paiement-formulaire.html',
  styleUrl: './paiement-formulaire.scss',
})
export class PaiementFormulaire {
  private readonly occupationService = inject(OccupationService);
  private readonly fenetre = inject(MatDialogRef<PaiementFormulaire, Occupation>);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly donnees = inject<DonneesPaiement>(MAT_DIALOG_DATA);
  protected readonly occupation = this.donnees.occupation;
  protected readonly depart = this.donnees.depart;
  protected readonly solde: SoldeAuDepart | null = this.depart ? this.occupation.auDepart : null;
  /** Au départ : solde à encaisser (> 0), à rendre (< 0) ou rien (0). */
  protected readonly resteAuDepart = this.solde?.resteAPayer ?? 0;
  protected readonly modesPaiement = Object.values(ModePaiement).map((mode) => ({ valeur: mode, libelle: LIBELLES_MODE_PAIEMENT[mode] }));

  protected readonly formulaire = this.fb.group({
    montant: this.fb.control<number | null>(
      this.depart ? Math.max(0, this.resteAuDepart) : Math.max(0, this.occupation.resteAPayer) || null,
      this.depart ? [] : [Validators.required, Validators.min(1)],
    ),
    modePaiement: this.fb.control<ModePaiement | null>(ModePaiement.ESPECES, Validators.required),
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
    const { montant, modePaiement } = this.formulaire.getRawValue();

    const requete = this.depart
      ? this.occupationService.partir(this.occupation.idOccupation, Math.max(0, this.resteAuDepart), modePaiement)
      : this.occupationService.encaisser(this.occupation.idOccupation, Number(montant), modePaiement as ModePaiement);

    requete.subscribe({
      next: (occupation) => this.fenetre.close(occupation),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
