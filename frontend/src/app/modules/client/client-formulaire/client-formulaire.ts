import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';

import { Client, LIBELLES_TYPE_PIECE, NATIONALITES_COURANTES } from '../../../core/models/client';
import { TypePiece } from '../../../core/models/enums';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { ClientService, DonneesClient } from '../client.service';

/** Date du jour au format AAAA-MM-JJ, en heure locale (borne des champs date). */
function aujourdHui(): string {
  const maintenant = new Date();
  const decalage = maintenant.getTimezoneOffset() * 60_000;
  return new Date(maintenant.getTime() - decalage).toISOString().slice(0, 10);
}

/**
 * Fenêtre de création / modification d'une fiche client (gérant, réceptionniste).
 * Obligatoires : nom et prénom, type et numéro de pièce (fiche de police).
 * Se ferme en renvoyant le client enregistré.
 */
@Component({
  selector: 'app-client-formulaire',
  imports: [ReactiveFormsModule, MatButtonModule, MatDialogModule, MatFormFieldModule, MatInputModule, MatSelectModule],
  templateUrl: './client-formulaire.html',
  styleUrl: './client-formulaire.scss',
})
export class ClientFormulaire {
  private readonly clientService = inject(ClientService);
  private readonly fenetre = inject(MatDialogRef<ClientFormulaire, Client>);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly client = inject<Client | null>(MAT_DIALOG_DATA);
  protected readonly estCreation = this.client === null;
  protected readonly typesPiece = Object.values(TypePiece).map((type) => ({ valeur: type, libelle: LIBELLES_TYPE_PIECE[type] }));
  protected readonly nationalites = NATIONALITES_COURANTES;
  protected readonly aujourdHui = aujourdHui();

  protected readonly formulaire = this.fb.group({
    nomPrenom: [this.client?.nomPrenom ?? '', [Validators.required, Validators.maxLength(150)]],
    dateNaissance: [this.client?.dateNaissance ?? ''],
    lieuNaissance: [this.client?.lieuNaissance ?? '', Validators.maxLength(100)],
    nationalite: [this.client?.nationalite ?? '', Validators.maxLength(100)],
    profession: [this.client?.profession ?? '', Validators.maxLength(100)],
    telephone: [this.client?.telephone ?? '', Validators.maxLength(30)],
    adresse: [this.client?.adresse ?? '', Validators.maxLength(255)],
    typePiece: [this.client?.typePiece ?? TypePiece.CNIB, Validators.required],
    numeroPiece: [this.client?.numeroPiece ?? '', [Validators.required, Validators.maxLength(50)]],
    dateDelivrancePiece: [this.client?.dateDelivrancePiece ?? ''],
    lieuDelivrancePiece: [this.client?.lieuDelivrancePiece ?? '', Validators.maxLength(100)],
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

    const valeurs = this.formulaire.getRawValue();
    const ouNull = (valeur: string) => (valeur.trim() === '' ? null : valeur.trim());
    const donnees: DonneesClient = {
      nomPrenom: valeurs.nomPrenom.trim(),
      dateNaissance: ouNull(valeurs.dateNaissance),
      lieuNaissance: ouNull(valeurs.lieuNaissance),
      nationalite: ouNull(valeurs.nationalite),
      profession: ouNull(valeurs.profession),
      telephone: ouNull(valeurs.telephone),
      adresse: ouNull(valeurs.adresse),
      typePiece: valeurs.typePiece,
      numeroPiece: valeurs.numeroPiece.trim(),
      dateDelivrancePiece: ouNull(valeurs.dateDelivrancePiece),
      lieuDelivrancePiece: ouNull(valeurs.lieuDelivrancePiece),
    };

    const requete = this.client
      ? this.clientService.modifier(this.client.idClient, donnees)
      : this.clientService.creer(donnees);

    requete.subscribe({
      next: (client) => this.fenetre.close(client),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
