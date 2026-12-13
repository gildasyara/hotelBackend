import { Component, inject, signal } from '@angular/core';
import { FormGroupDirective, NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { Router } from '@angular/router';

import { ApiService } from '../../core/services/api.service';
import { AuthentificationService } from '../../core/services/authentification.service';
import { NotificationService } from '../../core/services/notification.service';
import { HotelService } from '../hotel/hotel.service';
import {
  appliquerErreursServeur,
  champsIdentiques,
  messageErreur,
  validateursMotDePasse,
} from '../../shared/formulaire/formulaire';

/**
 * « Mon compte » : informations de l'utilisateur connecté et changement de mot de passe.
 */
@Component({
  selector: 'app-compte',
  imports: [ReactiveFormsModule, MatButtonModule, MatCardModule, MatFormFieldModule, MatInputModule],
  templateUrl: './compte.html',
  styleUrl: './compte.scss',
})
export class Compte {
  private readonly api = inject(ApiService);
  private readonly notification = inject(NotificationService);
  private readonly router = inject(Router);
  private readonly hotelService = inject(HotelService);
  protected readonly authentification = inject(AuthentificationService);

  protected readonly formulaire = inject(NonNullableFormBuilder).group(
    {
      motDePasseActuel: ['', Validators.required],
      nouveauMotDePasse: ['', validateursMotDePasse],
      confirmationMotDePasse: ['', Validators.required],
    },
    { validators: champsIdentiques('nouveauMotDePasse', 'confirmationMotDePasse') },
  );

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  protected changerMotDePasse(directive: FormGroupDirective): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    this.api.put<{ message: string }>('moi/mot-de-passe', this.formulaire.getRawValue()).subscribe({
      next: (reponse) => {
        this.envoiEnCours.set(false);
        directive.resetForm();
        this.notification.succes(reponse.message);
        // Mot de passe provisoire remplacé : l'accès au logiciel est rétabli.
        if (this.authentification.utilisateur()?.motDePasseProvisoire) {
          this.authentification.marquerMotDePasseChoisi();
          this.hotelService.chargerLogo();
          void this.router.navigate(['/']);
        }
      },
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
