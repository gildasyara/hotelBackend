import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';

import { StatutReservation } from '../../../core/models/enums';
import { Reservation, peutArriver } from '../../../core/models/reservation';

/** Données de la fiche : la réservation, et si l'utilisateur peut agir dessus. */
export interface DonneesFicheReservation {
  reservation: Reservation;
  peutModifier: boolean;
}

/** Action demandée depuis la fiche. */
export type ActionFicheReservation = 'modifier' | 'confirmer' | 'annuler' | 'arrivee' | undefined;

/**
 * Fiche d'une réservation en lecture (tous les rôles), avec les actions du gérant et du réceptionniste.
 */
@Component({
  selector: 'app-reservation-fiche',
  imports: [DatePipe, DecimalPipe, MatButtonModule, MatDialogModule, MatIconModule],
  templateUrl: './reservation-fiche.html',
  styleUrl: './reservation-fiche.scss',
})
export class ReservationFiche {
  protected readonly donnees = inject<DonneesFicheReservation>(MAT_DIALOG_DATA);
  protected readonly reservation = this.donnees.reservation;
  protected readonly peutAgir = this.donnees.peutModifier && this.reservation.modifiable;
  protected readonly peutConfirmer = this.peutAgir && this.reservation.statut === StatutReservation.EN_ATTENTE;
  /** Le client peut être installé aujourd'hui (M5). */
  protected readonly peutEnregistrerArrivee = this.peutAgir && peutArriver(this.reservation);
}
