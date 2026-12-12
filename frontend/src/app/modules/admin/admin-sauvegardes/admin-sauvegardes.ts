import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';

import { Sauvegarde } from '../../../core/models/sauvegarde';
import { NotificationService } from '../../../core/services/notification.service';
import { telechargerFichier } from '../../../shared/fichiers/fichiers';
import { SauvegardeService, nomFichierSauvegarde } from '../../sauvegarde/sauvegarde.service';
import { SauvegardesListe } from '../sauvegardes-liste/sauvegardes-liste';

/**
 * Espace administrateur : sauvegardes de la base centrale (hôtels, comptes, abonnements).
 * Leur restauration se fait uniquement sur le serveur (commande gestionhotel:restaurer --centrale).
 */
@Component({
  selector: 'app-admin-sauvegardes',
  imports: [MatButtonModule, MatIconModule, MatProgressBarModule, SauvegardesListe],
  template: `
    <header class="entete-page">
      <div>
        <h1>Sauvegardes de la plateforme</h1>
        <p>
          Base centrale : liste des hôtels, comptes des utilisateurs, abonnements et paiements. Elle est sauvegardée
          automatiquement chaque nuit, en même temps que chaque hôtel. Les sauvegardes d'un hôtel se trouvent sur sa
          fiche.
        </p>
      </div>
      <button mat-flat-button (click)="sauvegarder()" [disabled]="enCours()">
        <mat-icon>backup</mat-icon>
        Sauvegarder maintenant
      </button>
    </header>

    @if (enCours()) {
      <mat-progress-bar mode="indeterminate" />
    }

    <app-sauvegardes-liste [sauvegardes]="sauvegardes()" (telecharger)="telecharger($event)" />

    <p class="aide">
      Pour restaurer la base centrale, utilisez sur le serveur la commande
      <code>php artisan gestionhotel:restaurer --centrale</code> (voir le guide d'installation).
    </p>
  `,
  styles: `
    .aide {
      margin-top: 16px;
      color: var(--mat-sys-on-surface-variant);
    }
  `,
})
export class AdminSauvegardes implements OnInit {
  private readonly sauvegardeService = inject(SauvegardeService);
  private readonly notification = inject(NotificationService);

  protected readonly sauvegardes = signal<Sauvegarde[]>([]);
  protected readonly enCours = signal(true);

  ngOnInit(): void {
    this.sauvegardeService.listerCentrale().subscribe({
      next: (liste) => {
        this.sauvegardes.set(liste);
        this.enCours.set(false);
      },
      error: () => this.enCours.set(false),
    });
  }

  protected sauvegarder(): void {
    this.enCours.set(true);
    this.sauvegardeService.creerCentrale().subscribe({
      next: (reponse) => {
        this.sauvegardes.set(reponse.sauvegardes);
        this.enCours.set(false);
        this.notification.succes('La sauvegarde est faite.');
      },
      error: () => this.enCours.set(false),
    });
  }

  protected telecharger(sauvegarde: Sauvegarde): void {
    telechargerFichier(this.sauvegardeService.telechargerCentrale(sauvegarde.nom), nomFichierSauvegarde('centrale', sauvegarde.nom));
  }
}
