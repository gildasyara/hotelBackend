import { DatePipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { RouterLink } from '@angular/router';
import { Observable, forkJoin } from 'rxjs';

import { Chambre } from '../../../core/models/chambre';
import { RoleUtilisateur } from '../../../core/models/enums';
import { Reservation } from '../../../core/models/reservation';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { ajouterJours, aujourdHui } from '../../../shared/dates/dates';
import { ChambreService } from '../../chambre/chambre.service';
import { ReservationActionsService } from '../reservation-actions.service';
import { ReservationService } from '../reservation.service';

/** Nombre de jours affichés. */
const NOMBRE_JOURS = 14;

interface Jour {
  date: string;
  aujourdHui: boolean;
  weekEnd: boolean;
}

/** Une case du planning : nuit libre, ou réservation couvrant une ou plusieurs nuits. */
type Case =
  | { type: 'libre'; date: string; passee: boolean }
  | { type: 'reservation'; reservation: Reservation; nuits: number; commenceAvant: boolean; finitApres: boolean };

interface Ligne {
  chambre: Chambre;
  cases: Case[];
}

/**
 * Planning des réservations : une ligne par chambre, une colonne par nuit (14 jours).
 * Une nuit est occupée par une réservation si arrivée ≤ nuit < départ.
 * Clic sur une case libre (gérant, réceptionniste) : nouvelle réservation préremplie.
 */
@Component({
  selector: 'app-reservation-planning',
  imports: [DatePipe, RouterLink, MatButtonModule, MatIconModule, MatProgressBarModule, MatTooltipModule],
  templateUrl: './reservation-planning.html',
  styleUrl: './reservation-planning.scss',
})
export class ReservationPlanning implements OnInit {
  private readonly reservationService = inject(ReservationService);
  private readonly chambreService = inject(ChambreService);
  private readonly actions = inject(ReservationActionsService);
  private readonly authentification = inject(AuthentificationService);

  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );

  protected readonly debut = signal(aujourdHui());
  protected readonly fin = computed(() => ajouterJours(this.debut(), NOMBRE_JOURS - 1));
  protected readonly chambres = signal<Chambre[]>([]);
  protected readonly reservations = signal<Reservation[]>([]);
  protected readonly chargement = signal(true);

  protected readonly jours = computed<Jour[]>(() => {
    const auj = aujourdHui();
    return Array.from({ length: NOMBRE_JOURS }, (_, i) => {
      const date = ajouterJours(this.debut(), i);
      const jourSemaine = new Date(`${date}T00:00:00Z`).getUTCDay();
      return { date, aujourdHui: date === auj, weekEnd: jourSemaine === 0 || jourSemaine === 6 };
    });
  });

  protected readonly lignes = computed<Ligne[]>(() => {
    const jours = this.jours();
    const auj = aujourdHui();
    const parChambre = new Map<number, Reservation[]>();
    for (const reservation of this.reservations()) {
      parChambre.set(reservation.idChambre, [...(parChambre.get(reservation.idChambre) ?? []), reservation]);
    }

    return this.chambres().map((chambre) => {
      const reservations = parChambre.get(chambre.idChambre) ?? [];
      const cases: Case[] = [];

      for (let i = 0; i < jours.length; ) {
        const date = jours[i].date;
        const reservation = reservations.find((r) => r.dateArriveePrevue <= date && date < r.dateDepartPrevue);

        if (!reservation) {
          cases.push({ type: 'libre', date, passee: date < auj });
          i++;
          continue;
        }

        let nuits = 0;
        while (i + nuits < jours.length && jours[i + nuits].date < reservation.dateDepartPrevue) {
          nuits++;
        }
        cases.push({
          type: 'reservation',
          reservation,
          nuits,
          commenceAvant: reservation.dateArriveePrevue < date,
          finitApres: reservation.dateDepartPrevue > ajouterJours(jours[i + nuits - 1].date, 1),
        });
        i += nuits;
      }

      return { chambre, cases };
    });
  });

  ngOnInit(): void {
    this.charger();
  }

  protected deplacer(jours: number): void {
    this.debut.set(ajouterJours(this.debut(), jours));
    this.charger();
  }

  protected allerA(date: string): void {
    if (date) {
      this.debut.set(date);
      this.charger();
    }
  }

  protected revenirAujourdHui(): void {
    this.allerA(aujourdHui());
  }

  protected voir(reservation: Reservation): void {
    this.suivre(this.actions.voir(reservation, this.peutModifier()));
  }

  protected reserver(chambre: Chambre, date: string): void {
    this.suivre(this.actions.ouvrirFormulaire({ reservation: null, prerempli: { chambre, dateArriveePrevue: date } }));
  }

  protected infobulle(reservation: Reservation): string {
    return (
      `${reservation.numeroReservation} · ${reservation.client?.nomPrenom ?? ''} · ` +
      `${reservation.nombreNuitees} nuitée(s) · ${reservation.statutLibelle}`
    );
  }

  private suivre(action: Observable<boolean>): void {
    action.subscribe({
      next: (modifiee) => modifiee && this.charger(),
      error: () => this.charger(),
    });
  }

  private charger(): void {
    this.chargement.set(true);
    forkJoin({
      chambres: this.chambreService.listerChambres(),
      reservations: this.reservationService.planning(this.debut(), this.fin()),
    }).subscribe({
      next: ({ chambres, reservations }) => {
        this.chambres.set(chambres);
        this.reservations.set(reservations);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }
}
