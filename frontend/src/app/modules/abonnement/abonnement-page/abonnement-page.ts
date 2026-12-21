import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';

import { PageAbonnement, ReponsePaiementEnLigne, libelleLimite } from '../../../core/models/abonnement';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { AbonnementService } from '../abonnement.service';
import { HistoriqueAbonnement } from '../historique-abonnement/historique-abonnement';
import { PaiementEnLigne } from '../paiement-en-ligne/paiement-en-ligne';

/**
 * Abonnement de l'hôtel (gérant) : situation, limites de la formule, formules proposées,
 * comment payer (en ligne ou auprès de la plateforme), historique des périodes et des paiements.
 */
@Component({
  selector: 'app-abonnement-page',
  imports: [DatePipe, DecimalPipe, HistoriqueAbonnement, MatButtonModule, MatIconModule, MatProgressBarModule],
  templateUrl: './abonnement-page.html',
  styleUrl: './abonnement-page.scss',
})
export class AbonnementPage implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly authentification = inject(AuthentificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly notification = inject(NotificationService);

  protected readonly page = signal<PageAbonnement | null>(null);
  protected readonly chargement = signal(true);
  protected readonly libelleLimite = libelleLimite;

  ngOnInit(): void {
    this.charger();
  }

  /** « Orange Money », ou « Orange Money ou Moov Money » si plusieurs opérateurs sont proposés. */
  protected operateursEnLigne(page: PageAbonnement): string {
    return page.paiementEnLigne.operateurs.map((o) => o.libelle).join(' ou ');
  }

  protected payerEnLigne(page: PageAbonnement): void {
    this.dialogue
      .open<PaiementEnLigne, PageAbonnement, ReponsePaiementEnLigne>(PaiementEnLigne, {
        data: page,
        width: '640px',
        maxWidth: '95vw',
        maxHeight: '95vh',
        autoFocus: 'first-tabbable',
        // Un clic à côté ne doit pas fermer la fenêtre pendant la saisie du code.
        disableClose: true,
      })
      .afterClosed()
      .subscribe((reponse) => {
        if (!reponse) {
          return;
        }
        // AAAA-MM-JJ vers JJ/MM/AAAA, sans passer par Date (pas de décalage de fuseau horaire).
        const fin = (reponse.situation.dateFin ?? '').split('-').reverse().join('/');
        this.notification.succes(`Paiement accepté (réf. ${reponse.referenceOperateur ?? reponse.reference}). Abonnement valable jusqu'au ${fin}.`);
        this.authentification.mettreAJourAbonnement(reponse.situation);
        this.charger();
      });
  }

  private charger(): void {
    this.chargement.set(true);
    this.abonnementService.lire().subscribe({
      next: (page) => {
        this.page.set(page);
        this.chargement.set(false);
        // Le bandeau reflète la situation la plus récente (paiement enregistré entre-temps).
        this.authentification.mettreAJourAbonnement(page.situation);
      },
      error: () => this.chargement.set(false),
    });
  }
}
