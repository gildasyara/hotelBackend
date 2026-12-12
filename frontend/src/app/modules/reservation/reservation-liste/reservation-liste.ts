import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatPaginatorIntl, MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatSelectModule } from '@angular/material/select';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { RouterLink } from '@angular/router';
import { EMPTY, Observable, Subject, catchError, debounceTime, distinctUntilChanged, switchMap, tap } from 'rxjs';

import { RoleUtilisateur, StatutReservation } from '../../../core/models/enums';
import { LIBELLES_STATUT_RESERVATION, Reservation, peutArriver } from '../../../core/models/reservation';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { PaginateurFrancais } from '../../../shared/paginateur/paginateur-francais';
import { ReservationActionsService } from '../reservation-actions.service';
import { ReservationService } from '../reservation.service';

const DELAI_RECHERCHE_MS = 300;

/**
 * Liste des réservations, avec recherche (numéro, client, chambre), filtres (statut, période)
 * et pagination.
 *
 * - Tous les rôles consultent.
 * - Gérant et réceptionniste créent, modifient, confirment et annulent.
 */
@Component({
  selector: 'app-reservation-liste',
  imports: [
    DatePipe,
    DecimalPipe,
    RouterLink,
    MatButtonModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatPaginatorModule,
    MatProgressBarModule,
    MatSelectModule,
    MatTableModule,
    MatTooltipModule,
  ],
  providers: [{ provide: MatPaginatorIntl, useClass: PaginateurFrancais }],
  templateUrl: './reservation-liste.html',
  styleUrl: './reservation-liste.scss',
})
export class ReservationListe implements OnInit {
  private readonly reservationService = inject(ReservationService);
  private readonly actions = inject(ReservationActionsService);
  private readonly authentification = inject(AuthentificationService);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );

  protected readonly statuts = Object.values(StatutReservation).map((statut) => ({
    valeur: statut,
    libelle: LIBELLES_STATUT_RESERVATION[statut],
  }));
  protected readonly enAttente = StatutReservation.EN_ATTENTE;
  protected readonly peutArriver = peutArriver;

  protected readonly colonnes = ['numero', 'client', 'chambre', 'sejour', 'montant', 'reste', 'statut', 'actions'];
  protected readonly reservations = signal<Reservation[]>([]);
  protected readonly total = signal(0);
  protected readonly page = signal(1);
  protected readonly parPage = signal(25);
  protected readonly recherche = signal('');
  protected readonly statut = signal<StatutReservation | null>(null);
  protected readonly du = signal('');
  protected readonly au = signal('');
  protected readonly chargement = signal(true);
  protected readonly filtreActif = computed(() => !!(this.recherche() || this.statut() || this.du() || this.au()));

  private readonly demandes = new Subject<void>();
  private readonly frappes = new Subject<string>();

  ngOnInit(): void {
    this.demandes
      .pipe(
        tap(() => this.chargement.set(true)),
        switchMap(() =>
          this.reservationService
            .lister({
              recherche: this.recherche(),
              statut: this.statut(),
              du: this.du() || null,
              au: this.au() || null,
              page: this.page(),
              parPage: this.parPage(),
            })
            .pipe(
              catchError(() => {
                this.chargement.set(false);
                return EMPTY;
              }),
            ),
        ),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((resultat) => {
        this.reservations.set(resultat.data);
        this.total.set(resultat.meta.total);
        this.chargement.set(false);
      });

    this.frappes
      .pipe(debounceTime(DELAI_RECHERCHE_MS), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((texte) => {
        this.recherche.set(texte);
        this.recharger(true);
      });

    this.recharger();
  }

  protected rechercher(texte: string): void {
    this.frappes.next(texte.trim());
  }

  protected filtrerStatut(statut: StatutReservation | null): void {
    this.statut.set(statut);
    this.recharger(true);
  }

  protected filtrerPeriode(du: string, au: string): void {
    // Période incomplète ou inversée : on attend que l'utilisateur la corrige.
    if (du && au && au < du) {
      return;
    }
    this.du.set(du);
    this.au.set(au);
    this.recharger(true);
  }

  protected effacerFiltres(champRecherche: HTMLInputElement, champDu: HTMLInputElement, champAu: HTMLInputElement): void {
    champRecherche.value = '';
    champDu.value = '';
    champAu.value = '';
    this.recherche.set('');
    this.frappes.next('');
    this.statut.set(null);
    this.du.set('');
    this.au.set('');
    this.recharger(true);
  }

  protected changerPage(evenement: PageEvent): void {
    this.page.set(evenement.pageIndex + 1);
    this.parPage.set(evenement.pageSize);
    this.recharger();
  }

  protected voir(reservation: Reservation): void {
    this.suivre(this.actions.voir(reservation, this.peutModifier()));
  }

  protected nouvelle(): void {
    this.suivre(this.actions.ouvrirFormulaire({ reservation: null }));
  }

  protected modifier(reservation: Reservation): void {
    this.suivre(this.actions.ouvrirFormulaire({ reservation }));
  }

  protected confirmer(reservation: Reservation): void {
    this.suivre(this.actions.confirmer(reservation));
  }

  protected arriver(reservation: Reservation): void {
    this.suivre(this.actions.arriver(reservation));
  }

  protected annuler(reservation: Reservation): void {
    this.suivre(this.actions.annuler(reservation));
  }

  /** Recharge la liste après une action ; aussi après un refus (la réservation a pu changer entre-temps). */
  private suivre(action: Observable<boolean>): void {
    action.subscribe({
      next: (modifiee) => modifiee && this.recharger(),
      error: () => this.recharger(),
    });
  }

  private recharger(premierePage = false): void {
    if (premierePage) {
      this.page.set(1);
    }
    this.demandes.next();
  }
}
