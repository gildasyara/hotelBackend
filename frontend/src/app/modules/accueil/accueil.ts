import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Router, RouterLink } from '@angular/router';
import { EMPTY, Observable, Subject, catchError, switchMap, tap } from 'rxjs';

import { EtatChambre, RoleUtilisateur } from '../../core/models/enums';
import { TableauDeBord } from '../../core/models/etat';
import { Occupation } from '../../core/models/occupation';
import { Reservation, peutArriver } from '../../core/models/reservation';
import { AuthentificationService } from '../../core/services/authentification.service';
import { aujourdHui } from '../../shared/dates/dates';
import { EtatService } from '../etat/etat.service';
import { OccupationActionsService } from '../occupation/occupation-actions.service';
import { ReservationActionsService } from '../reservation/reservation-actions.service';

/**
 * Tableau de bord (M6) : chambres, activité du jour, arrivées attendues, départs prévus
 * et, pour le gérant et le comptable, les recettes.
 */
@Component({
  selector: 'app-accueil',
  imports: [DatePipe, DecimalPipe, RouterLink, MatButtonModule, MatIconModule, MatProgressBarModule, MatTooltipModule],
  templateUrl: './accueil.html',
  styleUrl: './accueil.scss',
})
export class Accueil implements OnInit {
  protected readonly authentification = inject(AuthentificationService);
  private readonly etatService = inject(EtatService);
  private readonly reservations = inject(ReservationActionsService);
  private readonly occupations = inject(OccupationActionsService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly EtatChambre = EtatChambre;

  /** Arrivées et départs : gérant et réceptionniste. */
  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );

  protected readonly tableau = signal<TableauDeBord | null>(null);
  protected readonly chargement = signal(true);
  protected readonly maintenant = new Date();
  /** Date du jour AAAA-MM-JJ, pour repérer les arrivées en retard. */
  protected readonly jour = aujourdHui();

  private readonly demandes = new Subject<void>();

  ngOnInit(): void {
    this.demandes
      .pipe(
        tap(() => this.chargement.set(true)),
        switchMap(() =>
          this.etatService.tableauDeBord().pipe(
            catchError(() => {
              this.chargement.set(false);
              return EMPTY;
            }),
          ),
        ),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((tableau) => {
        this.tableau.set(tableau);
        this.chargement.set(false);
      });

    this.recharger();
  }

  protected recharger(): void {
    this.demandes.next();
  }

  protected peutArriver(reservation: Reservation): boolean {
    return peutArriver(reservation, this.jour);
  }

  protected arriver(reservation: Reservation): void {
    // Après l'arrivée, la fiche du séjour s'ouvre.
    this.suivre(this.reservations.arriver(reservation));
  }

  protected partir(occupation: Occupation): void {
    this.suivre(this.occupations.partir(occupation));
  }

  protected ouvrirSejour(occupation: Occupation): void {
    this.router.navigate(['/sejours', occupation.idOccupation]);
  }

  private suivre(action: Observable<unknown>): void {
    action.subscribe({
      next: (resultat) => resultat && this.recharger(),
      error: () => this.recharger(),
    });
  }
}
