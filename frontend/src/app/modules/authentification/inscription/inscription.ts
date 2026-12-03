import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { Router, RouterLink } from '@angular/router';

import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import {
  appliquerErreursServeur,
  champsIdentiques,
  messageErreur,
  validateursLogin,
  validateursMotDePasse,
} from '../../../shared/formulaire/formulaire';

/**
 * Inscription d'un nouvel hôtel : crée l'hôtel, sa base de données et le compte du gérant,
 * puis connecte directement le gérant.
 */
@Component({
  selector: 'app-inscription',
  imports: [
    ReactiveFormsModule,
    RouterLink,
    MatButtonModule,
    MatCardModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatProgressBarModule,
  ],
  templateUrl: './inscription.html',
  styleUrl: '../authentification.scss',
})
export class Inscription {
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly router = inject(Router);
  private readonly fb = inject(NonNullableFormBuilder);

  protected readonly formulaire = this.fb.group({
    hotel: this.fb.group({
      designation: ['', [Validators.required, Validators.maxLength(150)]],
      telephone: ['', [Validators.required, Validators.maxLength(30)]],
      email: ['', [Validators.email, Validators.maxLength(150)]],
      adresse: ['', Validators.maxLength(255)],
    }),
    gerant: this.fb.group(
      {
        nomPrenom: ['', [Validators.required, Validators.maxLength(150)]],
        login: ['', validateursLogin],
        motDePasse: ['', validateursMotDePasse],
        confirmationMotDePasse: ['', Validators.required],
      },
      { validators: champsIdentiques('motDePasse', 'confirmationMotDePasse') },
    ),
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  protected inscrire(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);
    const { hotel, gerant } = this.formulaire.getRawValue();

    this.authentification
      .inscrire({
        hotel: { ...hotel, email: hotel.email || null, adresse: hotel.adresse || null },
        gerant,
      })
      .subscribe({
        next: () => {
          this.notification.succes(`Bienvenue ! L'espace de « ${hotel.designation} » est prêt.`);
          void this.router.navigate(['/']);
        },
        error: (erreur: unknown) => {
          this.envoiEnCours.set(false);
          this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
        },
      });
  }
}
