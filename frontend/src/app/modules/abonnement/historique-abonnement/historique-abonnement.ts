import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, input, output } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatTooltipModule } from '@angular/material/tooltip';

import { PaiementAbonnement, PeriodeAbonnement } from '../../../core/models/abonnement';

/**
 * Périodes d'abonnement (la plus récente en premier) et leurs paiements.
 * Dans l'espace administrateur, le dernier paiement peut être annulé (saisie erronée).
 */
@Component({
  selector: 'app-historique-abonnement',
  imports: [DatePipe, DecimalPipe, MatButtonModule, MatIconModule, MatTooltipModule],
  templateUrl: './historique-abonnement.html',
  styleUrl: './historique-abonnement.scss',
})
export class HistoriqueAbonnement {
  readonly historique = input.required<PeriodeAbonnement[]>();
  /** Espace administrateur : colonne « saisi par » et annulation du dernier paiement. */
  readonly administration = input(false);
  readonly annuler = output<PaiementAbonnement>();
}
