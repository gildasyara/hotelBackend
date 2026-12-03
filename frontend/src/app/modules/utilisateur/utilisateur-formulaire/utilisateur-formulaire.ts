import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatSlideToggleModule } from '@angular/material/slide-toggle';

import { RoleUtilisateur } from '../../../core/models/enums';
import { Utilisateur } from '../../../core/models/session';
import {
  appliquerErreursServeur,
  champsIdentiques,
  messageErreur,
  validateursLogin,
  validateursMotDePasse,
} from '../../../shared/formulaire/formulaire';
import { DonneesUtilisateur, UtilisateurService } from '../utilisateur.service';

/** Données passées à la fenêtre : utilisateur à modifier, ou null pour une création. */
export interface DonneesFormulaireUtilisateur {
  utilisateur: Utilisateur | null;
  /** Identifiant du gérant connecté (il ne peut ni se désactiver ni changer son rôle). */
  idUtilisateurConnecte: number;
}

const LIBELLES_ROLE: Record<RoleUtilisateur, string> = {
  [RoleUtilisateur.GERANT]: 'Gérant',
  [RoleUtilisateur.RECEPTIONNISTE]: 'Réceptionniste',
  [RoleUtilisateur.COMPTABLE]: 'Comptable',
};

/**
 * Fenêtre de création / modification d'un utilisateur.
 * Se ferme en renvoyant l'utilisateur enregistré.
 */
@Component({
  selector: 'app-utilisateur-formulaire',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatInputModule,
    MatSelectModule,
    MatSlideToggleModule,
  ],
  templateUrl: './utilisateur-formulaire.html',
  styleUrl: './utilisateur-formulaire.scss',
})
export class UtilisateurFormulaire {
  private readonly utilisateurService = inject(UtilisateurService);
  private readonly fenetre = inject(MatDialogRef<UtilisateurFormulaire, Utilisateur>);
  private readonly donnees = inject<DonneesFormulaireUtilisateur>(MAT_DIALOG_DATA);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly utilisateur = this.donnees.utilisateur;
  protected readonly estCreation = this.utilisateur === null;
  protected readonly estMoiMeme = this.utilisateur?.idUtilisateur === this.donnees.idUtilisateurConnecte;

  protected readonly roles = Object.values(RoleUtilisateur).map((role) => ({ valeur: role, libelle: LIBELLES_ROLE[role] }));
  protected readonly reinitialiserMotDePasse = signal(this.estCreation);

  protected readonly formulaire = this.fb.group(
    {
      nomPrenom: [this.utilisateur?.nomPrenom ?? '', [Validators.required, Validators.maxLength(150)]],
      login: [this.utilisateur?.login ?? '', validateursLogin],
      role: [this.utilisateur?.role ?? RoleUtilisateur.RECEPTIONNISTE, Validators.required],
      actif: [this.utilisateur?.actif ?? true],
      motDePasse: [{ value: '', disabled: !this.estCreation }, validateursMotDePasse],
      confirmationMotDePasse: [{ value: '', disabled: !this.estCreation }, Validators.required],
    },
    { validators: champsIdentiques('motDePasse', 'confirmationMotDePasse') },
  );

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  constructor() {
    if (this.estMoiMeme) {
      this.formulaire.controls.role.disable();
      this.formulaire.controls.actif.disable();
    }
  }

  protected basculerReinitialisation(active: boolean): void {
    this.reinitialiserMotDePasse.set(active);
    for (const controle of [this.formulaire.controls.motDePasse, this.formulaire.controls.confirmationMotDePasse]) {
      if (active) {
        controle.enable();
      } else {
        controle.reset('');
        controle.disable();
      }
    }
  }

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    // getRawValue : inclut le rôle et l'état "actif" même s'ils sont verrouillés (gérant sur lui-même).
    const valeurs = this.formulaire.getRawValue();
    const donnees: DonneesUtilisateur = {
      nomPrenom: valeurs.nomPrenom,
      login: valeurs.login,
      role: valeurs.role,
      actif: valeurs.actif,
      ...(this.reinitialiserMotDePasse()
        ? { motDePasse: valeurs.motDePasse, confirmationMotDePasse: valeurs.confirmationMotDePasse }
        : {}),
    };

    const requete = this.utilisateur
      ? this.utilisateurService.modifier(this.utilisateur.idUtilisateur, donnees)
      : this.utilisateurService.creer(donnees);

    requete.subscribe({
      next: (utilisateur) => this.fenetre.close(utilisateur),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
