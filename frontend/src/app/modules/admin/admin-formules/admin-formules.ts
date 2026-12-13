import { DecimalPipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { RouterLink } from '@angular/router';

import { FormuleAdmin, HotelAuDessus, ReponseModificationFormule } from '../../../core/models/abonnement';
import { NotificationService } from '../../../core/services/notification.service';
import { AbonnementService } from '../../abonnement/abonnement.service';
import { FormuleFormulaire } from '../formule-formulaire/formule-formulaire';

/**
 * Espace administrateur : formules d'abonnement (prix mensuel et limites).
 * Les trois formules sont fixes : on règle leurs valeurs, on n'en crée ni n'en supprime.
 */
@Component({
  selector: 'app-admin-formules',
  imports: [DecimalPipe, RouterLink, MatButtonModule, MatIconModule, MatProgressBarModule, MatTooltipModule],
  template: `
    <header class="entete-page">
      <div>
        <h1>Formules d'abonnement</h1>
        <p>
          Prix et limites de chaque formule. Un nouveau prix vaut pour les prochains paiements : ceux déjà enregistrés
          gardent leur montant. Les hôtels voient les nouvelles limites tout de suite.
        </p>
      </div>
    </header>

    @if (chargement()) {
      <mat-progress-bar mode="indeterminate" />
    }

    @if (hotelsAuDessus(); as alerte) {
      <section class="alerte" role="status">
        <p>
          <strong>{{ alerte.formule }}</strong> : {{ alerte.hotels.length }} hôtel(s) dépassent déjà les nouvelles
          limites. Ils gardent leurs chambres et leurs comptes, mais ne peuvent plus en ajouter.
        </p>
        <ul>
          @for (hotel of alerte.hotels; track hotel.idSociete) {
            <li>
              <a [routerLink]="['/admin/hotels', hotel.idSociete]">{{ hotel.designation }}</a>
              : {{ hotel.chambres }} chambre(s), {{ hotel.utilisateurs }} utilisateur(s) actif(s)
            </li>
          }
        </ul>
        <button mat-button (click)="hotelsAuDessus.set(null)">Fermer</button>
      </section>
    }

    <div class="tableau">
      <table>
        <thead>
          <tr>
            <th>Formule</th>
            <th class="droite">Prix par mois</th>
            <th class="droite">Chambres max.</th>
            <th class="droite">Utilisateurs max.</th>
            <th class="droite">Hôtels</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @for (formule of formules(); track formule.idFormule) {
            <tr>
              <td>{{ formule.designation }}</td>
              <td class="droite">{{ formule.prixMensuel | number: '1.0-0' }} F</td>
              <td class="droite">{{ formule.nombreChambresMax ?? 'Illimité' }}</td>
              <td class="droite">{{ formule.nombreUtilisateursMax }}</td>
              <td class="droite">{{ formule.nombreHotels }}</td>
              <td class="actions">
                <button mat-icon-button matTooltip="Modifier le prix et les limites" (click)="modifier(formule)">
                  <mat-icon>edit</mat-icon>
                </button>
              </td>
            </tr>
          }
        </tbody>
      </table>
    </div>
  `,
  styles: `
    table {
      border-collapse: collapse;

      th,
      td {
        padding: 6px 16px;
        text-align: left;
        border-bottom: 1px solid var(--mat-sys-outline-variant);
      }

      th {
        padding-block: 12px;
        font: var(--mat-sys-title-small);
        color: var(--mat-sys-on-surface-variant);
      }

      tr:last-child td {
        border-bottom: none;
      }

      .droite {
        text-align: right;
        white-space: nowrap;
      }
    }

    .alerte {
      margin-bottom: 16px;
      padding: 12px 16px;
      border-radius: 12px;
      color: var(--mat-sys-on-tertiary-container);
      background: var(--mat-sys-tertiary-container);

      p,
      ul {
        margin: 0 0 8px;
      }

      a {
        color: inherit;
      }
    }
  `,
})
export class AdminFormules implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly dialogue = inject(MatDialog);
  private readonly notification = inject(NotificationService);

  protected readonly formules = signal<FormuleAdmin[]>([]);
  protected readonly chargement = signal(true);
  protected readonly hotelsAuDessus = signal<{ formule: string; hotels: HotelAuDessus[] } | null>(null);

  ngOnInit(): void {
    this.charger();
  }

  protected modifier(formule: FormuleAdmin): void {
    this.dialogue
      .open<FormuleFormulaire, FormuleAdmin, ReponseModificationFormule>(FormuleFormulaire, { data: formule })
      .afterClosed()
      .subscribe((reponse) => {
        if (!reponse) {
          return;
        }
        this.notification.succes(`La formule ${reponse.designation} est enregistrée.`);
        this.hotelsAuDessus.set(
          reponse.hotelsAuDessus.length ? { formule: reponse.designation, hotels: reponse.hotelsAuDessus } : null,
        );
        this.charger();
      });
  }

  private charger(): void {
    this.chargement.set(true);
    this.abonnementService.formules().subscribe({
      next: (liste) => {
        this.formules.set(liste);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }
}
