import { DatePipe } from '@angular/common';
import { Component, input, output } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';

import { Sauvegarde, libelleTaille } from '../../../core/models/sauvegarde';

/**
 * Tableau des sauvegardes (hôtel ou base centrale) : téléchargement et, pour un hôtel, restauration.
 */
@Component({
  selector: 'app-sauvegardes-liste',
  imports: [DatePipe, MatButtonModule, MatIconModule, MatTooltipModule],
  template: `
    <div class="tableau">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th class="droite">Taille</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @for (sauvegarde of sauvegardes(); track sauvegarde.nom) {
            <tr>
              <td>{{ sauvegarde.date | date: 'dd/MM/yyyy à HH:mm' }}</td>
              <td>
                <span class="type {{ sauvegarde.type }}">{{ sauvegarde.typeLibelle }}</span>
              </td>
              <td class="droite">{{ libelleTaille(sauvegarde.taille) }}</td>
              <td class="actions">
                <button mat-icon-button matTooltip="Télécharger" (click)="telecharger.emit(sauvegarde)">
                  <mat-icon>download</mat-icon>
                </button>
                @if (restauration()) {
                  <button mat-icon-button matTooltip="Restaurer cette sauvegarde" (click)="restaurer.emit(sauvegarde)">
                    <mat-icon>settings_backup_restore</mat-icon>
                  </button>
                }
              </td>
            </tr>
          } @empty {
            <tr>
              <td colspan="4" class="vide">Aucune sauvegarde pour l'instant.</td>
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

    .type {
      padding: 2px 10px;
      border-radius: 12px;
      font: var(--mat-sys-label-medium);
      background: var(--mat-sys-surface-container-high);

      &.AVANT_RESTAURATION {
        color: var(--mat-sys-on-tertiary-container);
        background: var(--mat-sys-tertiary-container);
      }
    }
  `,
})
export class SauvegardesListe {
  readonly sauvegardes = input.required<Sauvegarde[]>();
  /** Affiche le bouton « Restaurer » (sauvegardes d'un hôtel uniquement). */
  readonly restauration = input(false);

  readonly telecharger = output<Sauvegarde>();
  readonly restaurer = output<Sauvegarde>();

  protected readonly libelleTaille = libelleTaille;
}
