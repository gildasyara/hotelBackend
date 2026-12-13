import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatToolbarModule } from '@angular/material/toolbar';
import { RouterLink, RouterOutlet } from '@angular/router';

import { SessionAdministrateurService } from '../../../core/services/session-administrateur.service';

/**
 * Structure des pages de l'espace administrateur : barre du haut et contenu.
 */
@Component({
  selector: 'app-admin-mise-en-page',
  imports: [RouterLink, RouterOutlet, MatButtonModule, MatIconModule, MatToolbarModule],
  template: `
    <mat-toolbar class="barre-haut">
      <a mat-button routerLink="/admin" class="titre">
        <mat-icon>admin_panel_settings</mat-icon>
        Administration · Gestion Hôtel
      </a>
      <span class="espace"></span>
      <a mat-button routerLink="/admin/formules">
        <mat-icon>sell</mat-icon>
        <span class="libelle">Formules</span>
      </a>
      <a mat-button routerLink="/admin/sauvegardes">
        <mat-icon>backup</mat-icon>
        <span class="libelle">Sauvegardes</span>
      </a>
      <span class="nom">{{ session.administrateur()?.nomPrenom }}</span>
      <button mat-icon-button (click)="session.deconnecter()" aria-label="Se déconnecter">
        <mat-icon>logout</mat-icon>
      </button>
    </mat-toolbar>
    <main class="page">
      <router-outlet />
    </main>
  `,
  styles: `
    .barre-haut {
      position: sticky;
      top: 0;
      z-index: 2;
      gap: 8px;
      color: var(--mat-sys-on-primary);
      background: var(--mat-sys-primary);

      a,
      button {
        color: inherit;
      }
    }

    .titre {
      font: var(--mat-sys-title-medium);
    }

    .espace {
      flex: 1;
    }

    .page {
      padding: 24px;
      max-width: 1200px;
      margin: 0 auto;
      box-sizing: border-box;
    }

    @media (max-width: 599px) {
      .nom,
      .libelle {
        display: none;
      }
    }
  `,
})
export class AdminMiseEnPage {
  protected readonly session = inject(SessionAdministrateurService);
}
