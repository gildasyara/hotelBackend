import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, OnInit, inject, signal } from '@angular/core';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';

import { PageAbonnement, libelleLimite } from '../../../core/models/abonnement';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { AbonnementService } from '../abonnement.service';
import { HistoriqueAbonnement } from '../historique-abonnement/historique-abonnement';

/**
 * Abonnement de l'hôtel (gérant) : situation, limites de la formule, formules proposées,
 * comment payer, historique des périodes et des paiements.
 */
@Component({
  selector: 'app-abonnement-page',
  imports: [DatePipe, DecimalPipe, HistoriqueAbonnement, MatIconModule, MatProgressBarModule],
  templateUrl: './abonnement-page.html',
  styleUrl: './abonnement-page.scss',
})
export class AbonnementPage implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly authentification = inject(AuthentificationService);

  protected readonly page = signal<PageAbonnement | null>(null);
  protected readonly chargement = signal(true);
  protected readonly libelleLimite = libelleLimite;

  ngOnInit(): void {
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
