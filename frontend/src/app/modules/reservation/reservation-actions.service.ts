import { DecimalPipe } from '@angular/common';
import { Injectable, LOCALE_ID, inject } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Router } from '@angular/router';
import { Observable, map, of, switchMap } from 'rxjs';

import { Reservation } from '../../core/models/reservation';
import { NotificationService } from '../../core/services/notification.service';
import { demanderConfirmation } from '../../shared/confirmation/confirmation';
import { FENETRE_FORMULAIRE } from '../../shared/fenetre/fenetre';
import { OccupationActionsService } from '../occupation/occupation-actions.service';
import { ActionFicheReservation, DonneesFicheReservation, ReservationFiche } from './reservation-fiche/reservation-fiche';
import { DonneesFormulaireReservation, ReservationFormulaire } from './reservation-formulaire/reservation-formulaire';
import { ReservationService } from './reservation.service';

/**
 * Actions sur une réservation, communes à la liste et au planning : fiche, formulaire,
 * confirmation, annulation. Chaque méthode renvoie true si la réservation a changé
 * (la page recharge alors ses données).
 */
@Injectable({ providedIn: 'root' })
export class ReservationActionsService {
  private readonly reservationService = inject(ReservationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly occupations = inject(OccupationActionsService);
  private readonly router = inject(Router);
  private readonly nombres = new DecimalPipe(inject(LOCALE_ID));

  /** Fiche en lecture, puis l'action choisie (modifier, confirmer, annuler). */
  voir(reservation: Reservation, peutModifier: boolean): Observable<boolean> {
    return this.dialogue
      .open<ReservationFiche, DonneesFicheReservation, ActionFicheReservation>(ReservationFiche, {
        data: { reservation, peutModifier },
        maxHeight: '90vh',
      })
      .afterClosed()
      .pipe(
        switchMap((action) => {
          switch (action) {
            case 'modifier':
              return this.ouvrirFormulaire({ reservation });
            case 'confirmer':
              return this.confirmer(reservation);
            case 'annuler':
              return this.annuler(reservation);
            case 'arrivee':
              return this.arriver(reservation);
            default:
              return of(false);
          }
        }),
      );
  }

  ouvrirFormulaire(donnees: DonneesFormulaireReservation): Observable<boolean> {
    return this.dialogue
      .open<ReservationFormulaire, DonneesFormulaireReservation, Reservation>(ReservationFormulaire, {
        ...FENETRE_FORMULAIRE,
        data: donnees,
      })
      .afterClosed()
      .pipe(
        map((enregistree) => {
          if (!enregistree) {
            return false;
          }
          this.notification.succes(
            donnees.reservation
              ? `La réservation ${enregistree.numeroReservation} a été modifiée.`
              : `Réservation ${enregistree.numeroReservation} enregistrée pour ${enregistree.client?.nomPrenom ?? 'le client'}.`,
          );
          return true;
        }),
      );
  }

  /** Installe le client de la réservation (M5), puis ouvre la fiche du séjour. */
  arriver(reservation: Reservation): Observable<boolean> {
    return this.occupations.arriver(reservation).pipe(
      map((occupation) => {
        if (!occupation) {
          return false;
        }
        this.router.navigate(['/sejours', occupation.idOccupation]);
        return true;
      }),
    );
  }

  confirmer(reservation: Reservation): Observable<boolean> {
    return this.reservationService.confirmer(reservation.idReservation).pipe(
      map((confirmee) => {
        this.notification.succes(`La réservation ${confirmee.numeroReservation} est confirmée.`);
        return true;
      }),
    );
  }

  annuler(reservation: Reservation): Observable<boolean> {
    const avance =
      reservation.avancePayee > 0
        ? ` L'avance de ${this.nombres.transform(reservation.avancePayee, '1.0-0')} F reste enregistrée : ` +
          'remboursez le client si nécessaire.'
        : '';

    return demanderConfirmation(this.dialogue, {
      titre: `Annuler la réservation ${reservation.numeroReservation} ?`,
      message:
        `La chambre ${reservation.chambre?.numeroChambre ?? ''} redeviendra disponible sur ces dates. ` +
        `La réservation restera visible dans l'historique avec le statut « Annulée ».${avance}`,
      boutonConfirmer: 'Annuler la réservation',
      danger: true,
    }).pipe(
      switchMap((confirme) =>
        !confirme
          ? of(false)
          : this.reservationService.annuler(reservation.idReservation).pipe(
              map((annulee) => {
                this.notification.succes(`La réservation ${annulee.numeroReservation} est annulée.`);
                return true;
              }),
            ),
      ),
    );
  }
}
