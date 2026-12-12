import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { Router } from '@angular/router';

import { SessionAdministrateurService } from '../../../core/services/session-administrateur.service';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';

/**
 * Connexion de l'administrateur de la plateforme (M7). Compte créé par : php artisan gestionhotel:admin
 */
@Component({
  selector: 'app-admin-connexion',
  imports: [
    ReactiveFormsModule,
    MatButtonModule,
    MatCardModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatProgressBarModule,
  ],
  template: `
    <main class="page-authentification">
      <mat-card class="carte" appearance="outlined">
        @if (envoiEnCours()) {
          <mat-progress-bar mode="indeterminate" />
        }

        <mat-card-header>
          <mat-icon mat-card-avatar class="logo">admin_panel_settings</mat-icon>
          <mat-card-title>Administration</mat-card-title>
          <mat-card-subtitle>Espace réservé à l'administrateur de la plateforme</mat-card-subtitle>
        </mat-card-header>

        <mat-card-content>
          <form [formGroup]="formulaire" (ngSubmit)="connecter()" novalidate>
            @if (messageGeneral()) {
              <p class="message-erreur" role="alert">{{ messageGeneral() }}</p>
            }

            <mat-form-field appearance="outline">
              <mat-label>Identifiant</mat-label>
              <mat-icon matPrefix>person</mat-icon>
              <input matInput formControlName="login" autocomplete="username" autocapitalize="none" />
              <mat-error>{{ messageErreur(formulaire.controls.login) }}</mat-error>
            </mat-form-field>

            <mat-form-field appearance="outline">
              <mat-label>Mot de passe</mat-label>
              <mat-icon matPrefix>lock</mat-icon>
              <input matInput formControlName="motDePasse" type="password" autocomplete="current-password" />
              <mat-error>{{ messageErreur(formulaire.controls.motDePasse) }}</mat-error>
            </mat-form-field>

            <button mat-flat-button type="submit" class="bouton-principal" [disabled]="envoiEnCours()">
              Se connecter
            </button>
          </form>
        </mat-card-content>
      </mat-card>
    </main>
  `,
  styleUrl: '../../authentification/authentification.scss',
})
export class AdminConnexion {
  private readonly session = inject(SessionAdministrateurService);
  private readonly router = inject(Router);

  protected readonly formulaire = inject(NonNullableFormBuilder).group({
    login: ['', Validators.required],
    motDePasse: ['', Validators.required],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  protected connecter(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);
    const { login, motDePasse } = this.formulaire.getRawValue();

    this.session.connecter(login, motDePasse).subscribe({
      next: () => void this.router.navigate(['/admin']),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
