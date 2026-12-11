import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatPaginatorIntl, MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { Router } from '@angular/router';
import { EMPTY, Observable, Subject, catchError, debounceTime, distinctUntilChanged, switchMap, tap } from 'rxjs';

import { RoleUtilisateur } from '../../../core/models/enums';
import { Occupation } from '../../../core/models/occupation';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { PaginateurFrancais } from '../../../shared/paginateur/paginateur-francais';
import { OccupationActionsService } from '../occupation-actions.service';
import { OccupationService, StatutSejour } from '../occupation.service';

const DELAI_RECHERCHE_MS = 300;

/**
 * Liste des séjours : en cours (par défaut), terminés ou tous, avec recherche et pagination.
 * Gérant et réceptionniste enregistrent les arrivées, les versements et les départs.
 */
@Component({
  selector: 'app-occupation-liste',
  imports: [
    DatePipe,
    DecimalPipe,
    MatButtonModule,
    MatButtonToggleModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatPaginatorModule,
    MatProgressBarModule,
    MatTableModule,
    MatTooltipModule,
  ],
  providers: [{ provide: MatPaginatorIntl, useClass: PaginateurFrancais }],
  templateUrl: './occupation-liste.html',
  styleUrl: './occupation-liste.scss',
})
export class OccupationListe implements OnInit {
  private readonly occupationService = inject(OccupationService);
  private readonly actions = inject(OccupationActionsService);
  private readonly authentification = inject(AuthentificationService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );

  protected readonly colonnes = ['numero', 'client', 'chambre', 'arrivee', 'depart', 'montant', 'reste', 'actions'];
  protected readonly occupations = signal<Occupation[]>([]);
  protected readonly total = signal(0);
  protected readonly page = signal(1);
  protected readonly parPage = signal(25);
  protected readonly statut = signal<StatutSejour | null>('EN_COURS');
  protected readonly recherche = signal('');
  protected readonly chargement = signal(true);

  private readonly demandes = new Subject<void>();
  private readonly frappes = new Subject<string>();

  ngOnInit(): void {
    this.demandes
      .pipe(
        tap(() => this.chargement.set(true)),
        switchMap(() =>
          this.occupationService
            .lister({ statut: this.statut(), recherche: this.recherche(), page: this.page(), parPage: this.parPage() })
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
        this.occupations.set(resultat.data);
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

  protected filtrerStatut(statut: StatutSejour | null): void {
    this.statut.set(statut);
    this.recharger(true);
  }

  protected changerPage(evenement: PageEvent): void {
    this.page.set(evenement.pageIndex + 1);
    this.parPage.set(evenement.pageSize);
    this.recharger();
  }

  protected ouvrir(occupation: Occupation): void {
    this.router.navigate(['/sejours', occupation.idOccupation]);
  }

  protected arriver(): void {
    this.actions.arriver().subscribe((occupation) => occupation && this.ouvrir(occupation));
  }

  protected encaisser(occupation: Occupation): void {
    this.suivre(this.actions.encaisser(occupation));
  }

  protected partir(occupation: Occupation): void {
    this.suivre(this.actions.partir(occupation));
  }

  protected facture(occupation: Occupation): void {
    this.actions.ouvrirDocument(occupation, 'facture');
  }

  private suivre(action: Observable<Occupation | undefined>): void {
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
