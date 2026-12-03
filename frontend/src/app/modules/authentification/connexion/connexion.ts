import { Component, inject, signal } from '@angular/core';
import { NonNullableFormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';

import { AuthentificationService } from '../../../core/services/authentification.service';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';

@Component({
  selector: 'app-connexion',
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
  templateUrl: './connexion.html',
  styleUrl: '../authentification.scss',
})
export class Connexion {
  private readonly authentification = inject(AuthentificationService);
  private readonly router = inject(Router);
  private readonly route = inject(ActivatedRoute);

  protected readonly formulaire = inject(NonNullableFormBuilder).group({
    login: ['', Validators.required],
    motDePasse: ['', Validators.required],
  });

  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly motDePasseVisible = signal(false);
  protected readonly messageErreur = messageErreur;

  protected connecter(): void {
    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);
    const { login, motDePasse } = this.formulaire.getRawValue();

    this.authentification.connecter(login, motDePasse).subscribe({
      next: () => {
        const retour = this.route.snapshot.queryParamMap.get('retour');
        void this.router.navigateByUrl(retour?.startsWith('/') ? retour : '/');
      },
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }
}
