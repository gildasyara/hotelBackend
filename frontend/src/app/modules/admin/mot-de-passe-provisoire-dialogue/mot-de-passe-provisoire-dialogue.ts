import { ClipboardModule } from '@angular/cdk/clipboard';
import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';

import { MotDePasseProvisoire } from '../../../core/models/abonnement';
import { NotificationService } from '../../../core/services/notification.service';

export interface DonneesMotDePasseProvisoire extends MotDePasseProvisoire {
  nomPrenom: string;
}

/**
 * Affiche UNE fois le mot de passe provisoire d'un gérant : il n'est conservé que chiffré,
 * personne ne pourra le relire ensuite.
 */
@Component({
  selector: 'app-mot-de-passe-provisoire-dialogue',
  imports: [ClipboardModule, MatButtonModule, MatDialogModule, MatIconModule],
  template: `
    <h2 mat-dialog-title>Mot de passe provisoire</h2>
    <mat-dialog-content>
      <p>Communiquez ces informations à {{ donnees.nomPrenom }} (téléphone, SMS) :</p>
      <dl>
        <dt>Identifiant</dt>
        <dd>{{ donnees.login }}</dd>
        <dt>Mot de passe</dt>
        <dd class="mot-de-passe">{{ donnees.motDePasseProvisoire }}</dd>
      </dl>
      <p class="aide">
        Notez-le maintenant : il ne sera plus affiché. À sa connexion, le gérant devra choisir son propre mot de passe.
        Ses sessions ouvertes ont été fermées.
      </p>
    </mat-dialog-content>
    <mat-dialog-actions align="end">
      <button mat-button [cdkCopyToClipboard]="donnees.motDePasseProvisoire" (cdkCopyToClipboardCopied)="copie($event)">
        <mat-icon>content_copy</mat-icon>
        Copier le mot de passe
      </button>
      <button mat-flat-button mat-dialog-close>J'ai noté le mot de passe</button>
    </mat-dialog-actions>
  `,
  styles: `
    mat-dialog-content {
      max-width: 460px;
    }

    dl {
      display: grid;
      grid-template-columns: max-content 1fr;
      gap: 8px 16px;
      margin: 16px 0;

      dt {
        color: var(--mat-sys-on-surface-variant);
      }

      dd {
        margin: 0;
      }
    }

    .mot-de-passe {
      font-family: monospace;
      font-size: 1.4em;
      letter-spacing: 0.1em;
    }

    .aide {
      color: var(--mat-sys-on-surface-variant);
    }
  `,
})
export class MotDePasseProvisoireDialogue {
  private readonly notification = inject(NotificationService);
  protected readonly donnees = inject<DonneesMotDePasseProvisoire>(MAT_DIALOG_DATA);

  protected copie(reussi: boolean): void {
    if (reussi) {
      this.notification.succes('Mot de passe copié.');
    } else {
      this.notification.erreur('La copie a échoué : recopiez le mot de passe à la main.');
    }
  }
}
