import { Component, OnInit, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { finalize } from 'rxjs';

import { Hotel } from '../../../core/models/session';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { telechargerFichier } from '../../../shared/fichiers/fichiers';
import { SauvegardeService, nomFichierSauvegarde } from '../../sauvegarde/sauvegarde.service';
import { HotelService, TAILLE_MAX_LOGO_OCTETS, TYPES_LOGO } from '../hotel.service';

/**
 * Page « Mon hôtel » (gérant) : informations de l'hôtel et logo,
 * repris sur les documents imprimés (factures, fiches de police), et sauvegarde des données (M8).
 */
@Component({
  selector: 'app-hotel-informations',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatCardModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatProgressBarModule,
  ],
  templateUrl: './hotel-informations.html',
  styleUrl: './hotel-informations.scss',
})
export class HotelInformations implements OnInit {
  private readonly hotelService = inject(HotelService);
  private readonly sauvegardeService = inject(SauvegardeService);
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly hotel = this.authentification.hotel;
  protected readonly urlLogo = this.hotelService.urlLogo;
  protected readonly typesLogo = TYPES_LOGO.join(',');

  protected readonly formulaire = this.fb.group({
    designation: ['', [Validators.required, Validators.maxLength(150)]],
    telephone: ['', [Validators.required, Validators.maxLength(30)]],
    email: ['', [Validators.email, Validators.maxLength(150)]],
    adresse: ['', Validators.maxLength(255)],
    entete: ['', Validators.maxLength(1000)],
  });

  protected readonly chargement = signal(true);
  protected readonly envoiEnCours = signal(false);
  protected readonly logoEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageLogo = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;
  protected readonly sauvegardeEnCours = signal(false);

  ngOnInit(): void {
    // Relecture depuis l'API : un autre gérant a pu modifier l'hôtel depuis la connexion.
    this.hotelService.lire().subscribe({
      next: (hotel) => {
        this.remplir(hotel);
        this.hotelService.chargerLogo();
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }

  protected enregistrer(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    const valeurs = this.formulaire.getRawValue();
    this.hotelService
      .modifier({
        designation: valeurs.designation,
        telephone: valeurs.telephone,
        email: valeurs.email || null,
        adresse: valeurs.adresse || null,
        entete: valeurs.entete || null,
      })
      .subscribe({
        next: (hotel) => {
          this.envoiEnCours.set(false);
          this.remplir(hotel);
          this.notification.succes('Les informations de l\'hôtel ont été enregistrées.');
        },
        error: (erreur: unknown) => {
          this.envoiEnCours.set(false);
          this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
        },
      });
  }

  /** Fichier choisi dans l'explorateur : vérifié ici avant l'envoi (l'API vérifie aussi). */
  protected choisirLogo(evenement: Event): void {
    const champ = evenement.target as HTMLInputElement;
    const fichier = champ.files?.[0];
    champ.value = ''; // permet de rechoisir le même fichier après une erreur
    if (!fichier) {
      return;
    }

    this.messageLogo.set(null);
    if (!TYPES_LOGO.includes(fichier.type)) {
      this.messageLogo.set('Le logo doit être une image PNG, JPG ou WEBP.');
      return;
    }
    if (fichier.size > TAILLE_MAX_LOGO_OCTETS) {
      this.messageLogo.set('Le logo ne doit pas dépasser 2 Mo.');
      return;
    }

    this.logoEnCours.set(true);
    this.hotelService.envoyerLogo(fichier).subscribe({
      next: () => {
        this.logoEnCours.set(false);
        this.notification.succes('Le logo a été enregistré.');
      },
      error: (erreur: unknown) => {
        this.logoEnCours.set(false);
        this.messageLogo.set(this.messageErreurLogo(erreur));
      },
    });
  }

  protected supprimerLogo(): void {
    demanderConfirmation(this.dialogue, {
      titre: 'Supprimer le logo ?',
      message: 'Le logo n\'apparaîtra plus sur les documents imprimés.',
      boutonConfirmer: 'Supprimer',
      danger: true,
    }).subscribe((confirme) => {
      if (!confirme) {
        return;
      }
      this.logoEnCours.set(true);
      this.hotelService.supprimerLogo().subscribe({
        next: () => {
          this.logoEnCours.set(false);
          this.notification.succes('Le logo a été supprimé.');
        },
        error: () => this.logoEnCours.set(false),
      });
    });
  }

  /** Sauvegarde complète de l'hôtel, préparée par le serveur puis téléchargée (fichier .zip). */
  protected telechargerSauvegarde(): void {
    this.sauvegardeEnCours.set(true);
    const jour = new Date().toISOString().slice(0, 10);
    telechargerFichier(
      this.sauvegardeService.telechargerMonHotel().pipe(finalize(() => this.sauvegardeEnCours.set(false))),
      nomFichierSauvegarde(this.hotel()?.designation ?? 'hotel', `${jour}.zip`),
    );
  }

  private remplir(hotel: Hotel): void {
    this.formulaire.reset({
      designation: hotel.designation,
      telephone: hotel.telephone ?? '',
      email: hotel.email ?? '',
      adresse: hotel.adresse ?? '',
      entete: hotel.entete ?? '',
    });
  }

  private messageErreurLogo(erreur: unknown): string | null {
    const formulaireLogo = this.fb.group({ logo: [''] });
    const message = appliquerErreursServeur(formulaireLogo, erreur);
    return messageErreur(formulaireLogo.controls.logo) || message;
  }
}
