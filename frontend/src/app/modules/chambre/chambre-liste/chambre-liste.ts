import { DecimalPipe, LowerCasePipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatMenuModule } from '@angular/material/menu';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatSelectModule } from '@angular/material/select';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { RouterLink } from '@angular/router';
import { HttpErrorResponse, HttpStatusCode } from '@angular/common/http';

import { CategorieChambre, Chambre, ETATS_MANUELS, LIBELLES_ETAT_CHAMBRE } from '../../../core/models/chambre';
import { EtatChambre, RoleUtilisateur } from '../../../core/models/enums';
import { ErreurApi } from '../../../core/models/session';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { ChambreFormulaire, DonneesFormulaireChambre } from '../chambre-formulaire/chambre-formulaire';
import { ChambreService } from '../chambre.service';

/**
 * Liste des chambres de l'hôtel.
 *
 * - Tous les rôles consultent la liste.
 * - Gérant et réceptionniste changent l'état (après le ménage, maintenance).
 * - Le gérant crée, modifie et supprime les chambres.
 */
@Component({
  selector: 'app-chambre-liste',
  imports: [
    DecimalPipe,
    LowerCasePipe,
    FormsModule,
    RouterLink,
    MatButtonModule,
    MatFormFieldModule,
    MatIconModule,
    MatMenuModule,
    MatProgressBarModule,
    MatSelectModule,
    MatTableModule,
    MatTooltipModule,
  ],
  templateUrl: './chambre-liste.html',
  styleUrl: './chambre-liste.scss',
})
export class ChambreListe implements OnInit {
  private readonly chambreService = inject(ChambreService);
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);

  protected readonly estGerant = computed(() => this.authentification.aLeRole(RoleUtilisateur.GERANT));
  protected readonly peutChangerEtat = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );

  protected readonly colonnes = computed(() => [
    'numeroChambre',
    'categorie',
    'couchage',
    'equipements',
    'prix',
    'etat',
    ...(this.peutChangerEtat() ? ['actions'] : []),
  ]);

  protected readonly chambres = signal<Chambre[]>([]);
  protected readonly categories = signal<CategorieChambre[]>([]);
  protected readonly chargement = signal(true);

  protected readonly filtreCategorie = signal<number | null>(null);
  protected readonly filtreEtat = signal<EtatChambre | null>(null);
  protected readonly filtresActifs = computed(() => this.filtreCategorie() !== null || this.filtreEtat() !== null);

  protected readonly tousLesEtats = Object.values(EtatChambre).map((etat) => ({
    valeur: etat,
    libelle: LIBELLES_ETAT_CHAMBRE[etat],
  }));
  protected readonly etatsManuels = ETATS_MANUELS;
  protected readonly libelleEtat = LIBELLES_ETAT_CHAMBRE;

  /** Nombre de chambres affichées par état (bandeau du haut). */
  protected readonly resume = computed(() =>
    this.tousLesEtats
      .map((etat) => ({ ...etat, nombre: this.chambres().filter((chambre) => chambre.etat === etat.valeur).length }))
      .filter((etat) => etat.nombre > 0),
  );

  ngOnInit(): void {
    this.chambreService.listerCategories().subscribe((categories) => this.categories.set(categories));
    this.charger();
  }

  protected filtrerParCategorie(idCategorieChambre: number | null): void {
    this.filtreCategorie.set(idCategorieChambre);
    this.charger();
  }

  protected filtrerParEtat(etat: EtatChambre | null): void {
    this.filtreEtat.set(etat);
    this.charger();
  }

  protected effacerFiltres(): void {
    this.filtreCategorie.set(null);
    this.filtreEtat.set(null);
    this.charger();
  }

  protected ouvrirFormulaire(chambre: Chambre | null): void {
    const donnees: DonneesFormulaireChambre = { chambre, categories: this.categories() };

    this.dialogue
      .open<ChambreFormulaire, DonneesFormulaireChambre, Chambre>(ChambreFormulaire, {
        data: donnees,
        autoFocus: 'first-tabbable',
      })
      .afterClosed()
      .subscribe((enregistree) => {
        if (enregistree) {
          this.notification.succes(
            chambre ? `La chambre ${enregistree.numeroChambre} a été modifiée.` : `La chambre ${enregistree.numeroChambre} a été créée.`,
          );
          this.charger();
        }
      });
  }

  protected changerEtat(chambre: Chambre, etat: EtatChambre): void {
    this.chambreService.changerEtat(chambre.idChambre, etat).subscribe({
      next: (modifiee) => {
        this.notification.succes(`Chambre ${modifiee.numeroChambre} : ${modifiee.etatLibelle}.`);
        this.charger();
      },
      // Refus métier (422, ex. chambre devenue occupée entre-temps) : message de l'API.
      error: (erreur: unknown) => {
        if (erreur instanceof HttpErrorResponse && erreur.status === HttpStatusCode.UnprocessableEntity) {
          const corps = erreur.error as ErreurApi | null;
          this.notification.erreur(corps?.errors?.['etat']?.[0] ?? corps?.message ?? 'Changement impossible.');
          this.charger();
        }
      },
    });
  }

  protected supprimer(chambre: Chambre): void {
    demanderConfirmation(this.dialogue, {
      titre: `Supprimer la chambre ${chambre.numeroChambre} ?`,
      message: 'La chambre sera définitivement supprimée. Une chambre qui a déjà des réservations ou des séjours ne peut pas être supprimée : passez-la plutôt « En maintenance ».',
      boutonConfirmer: 'Supprimer',
      danger: true,
    }).subscribe((confirme) => {
      if (!confirme) {
        return;
      }
      this.chambreService.supprimerChambre(chambre.idChambre).subscribe(() => {
        this.notification.succes(`La chambre ${chambre.numeroChambre} a été supprimée.`);
        this.charger();
      });
    });
  }

  private charger(): void {
    this.chargement.set(true);
    this.chambreService
      .listerChambres({ idCategorieChambre: this.filtreCategorie(), etat: this.filtreEtat() })
      .subscribe({
        next: (chambres) => {
          this.chambres.set(chambres);
          this.chargement.set(false);
        },
        error: () => this.chargement.set(false),
      });
  }
}
