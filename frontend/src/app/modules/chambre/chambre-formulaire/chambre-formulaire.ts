import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCheckboxModule } from '@angular/material/checkbox';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

import { CategorieChambre, Chambre, ETATS_MANUELS, LIBELLES_ETAT_CHAMBRE } from '../../../core/models/chambre';
import { EtatChambre } from '../../../core/models/enums';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { ChambreService, DonneesChambre } from '../chambre.service';

/** Données passées à la fenêtre : chambre à modifier (ou null) et catégories disponibles. */
export interface DonneesFormulaireChambre {
  chambre: Chambre | null;
  categories: CategorieChambre[];
}

/** Bornes identiques à ChambreRequest côté backend. */
const NOMBRE_MAX_PAR_CHAMBRE = 20;
const PRIX_MAX = 9_999_999_999;

/**
 * Fenêtre de création / modification d'une chambre (gérant).
 * L'état ne se choisit qu'à la création ; ensuite, il change depuis la liste.
 */
@Component({
  selector: 'app-chambre-formulaire',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatCheckboxModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatSelectModule,
  ],
  templateUrl: './chambre-formulaire.html',
  styleUrl: './chambre-formulaire.scss',
})
export class ChambreFormulaire {
  private readonly chambreService = inject(ChambreService);
  private readonly fenetre = inject(MatDialogRef<ChambreFormulaire, Chambre>);
  private readonly donnees = inject<DonneesFormulaireChambre>(MAT_DIALOG_DATA);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly chambre = this.donnees.chambre;
  protected readonly categories = this.donnees.categories;
  protected readonly estCreation = this.chambre === null;
  protected readonly etats = ETATS_MANUELS.map((etat) => ({ valeur: etat, libelle: LIBELLES_ETAT_CHAMBRE[etat] }));

  protected readonly formulaire = this.fb.group({
    numeroChambre: [this.chambre?.numeroChambre ?? '', [Validators.required, Validators.maxLength(20)]],
    idCategorieChambre: [
      this.chambre?.idCategorieChambre ?? (this.categories.length === 1 ? this.categories[0].idCategorieChambre : 0),
      [Validators.required, Validators.min(1)],
    ],
    nombreLits: [this.chambre?.nombreLits ?? 1, this.validateursNombre()],
    capacite: [this.chambre?.capacite ?? 2, this.validateursNombre()],
    prix: [this.chambre?.prix ?? (null as unknown as number), [Validators.required, Validators.min(0), Validators.max(PRIX_MAX)]],
    climatisation: [this.chambre?.climatisation ?? false],
    television: [this.chambre?.television ?? false],
    ventile: [this.chambre?.ventile ?? false],
    etat: [EtatChambre.LIBRE],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);

  /** Ajoute les messages des bornes numériques à ceux communs des formulaires. */
  protected message(nom: keyof typeof this.formulaire.controls): string {
    const controle = this.formulaire.controls[nom];
    if (controle.hasError('min')) {
      return nom === 'idCategorieChambre' ? 'Choisissez une catégorie.' : `Au moins ${controle.errors?.['min'].min}.`;
    }
    if (controle.hasError('max')) {
      return `Au plus ${controle.errors?.['max'].max}.`;
    }
    return messageErreur(controle);
  }

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    const { etat, ...valeurs } = this.formulaire.getRawValue();
    const donnees: DonneesChambre = {
      ...valeurs,
      numeroChambre: valeurs.numeroChambre.trim(),
      ...(this.estCreation ? { etat } : {}),
    };

    const requete = this.chambre
      ? this.chambreService.modifierChambre(this.chambre.idChambre, donnees)
      : this.chambreService.creerChambre(donnees);

    requete.subscribe({
      next: (chambre) => this.fenetre.close(chambre),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }

  private validateursNombre() {
    return [Validators.required, Validators.min(1), Validators.max(NOMBRE_MAX_PAR_CHAMBRE)];
  }
}
