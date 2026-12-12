import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, LOCALE_ID, OnInit, computed, inject, input, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { RouterLink } from '@angular/router';
import { forkJoin, of, switchMap } from 'rxjs';

import { FicheHotelAdmin, Formule, PaiementAbonnement, libelleLimite } from '../../../core/models/abonnement';
import { StatutSociete } from '../../../core/models/enums';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { AbonnementService } from '../../abonnement/abonnement.service';
import { HistoriqueAbonnement } from '../../abonnement/historique-abonnement/historique-abonnement';
import {
  DonneesFormulairePaiementAbonnement,
  PaiementAbonnementFormulaire,
} from '../paiement-abonnement-formulaire/paiement-abonnement-formulaire';

/**
 * Espace administrateur : fiche d'un hôtel, paiements de son abonnement, suspension.
 */
@Component({
  selector: 'app-admin-hotel-detail',
  imports: [DatePipe, HistoriqueAbonnement, MatButtonModule, MatIconModule, MatProgressBarModule, RouterLink],
  templateUrl: './admin-hotel-detail.html',
  styleUrl: './admin-hotel-detail.scss',
})
export class AdminHotelDetail implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly nombres = new DecimalPipe(inject(LOCALE_ID));

  /** Paramètre de la route /admin/hotels/:idSociete. */
  readonly idSociete = input.required<string>();

  protected readonly hotel = signal<FicheHotelAdmin | null>(null);
  protected readonly chargement = signal(true);
  protected readonly estSuspendu = computed(() => this.hotel()?.statut === StatutSociete.SUSPENDUE);
  protected readonly libelleLimite = libelleLimite;

  private formules: Formule[] = [];

  ngOnInit(): void {
    forkJoin([this.abonnementService.lireHotel(+this.idSociete()), this.abonnementService.formules()]).subscribe({
      next: ([hotel, formules]) => {
        this.formules = formules;
        this.hotel.set(hotel);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }

  protected enregistrerPaiement(hotel: FicheHotelAdmin): void {
    this.dialogue
      .open<PaiementAbonnementFormulaire, DonneesFormulairePaiementAbonnement, boolean>(PaiementAbonnementFormulaire, {
        data: { hotel, formules: this.formules },
        autoFocus: 'first-tabbable',
        maxHeight: '90vh',
      })
      .afterClosed()
      .subscribe((enregistre) => {
        if (enregistre) {
          this.notification.succes('Le paiement est enregistré.');
          this.recharger();
        }
      });
  }

  protected annulerPaiement(hotel: FicheHotelAdmin, paiement: PaiementAbonnement): void {
    demanderConfirmation(this.dialogue, {
      titre: 'Annuler ce paiement ?',
      message:
        `Le paiement de ${this.nombres.transform(paiement.montant, '1.0-0')} F et la période qu'il a ouverte ` +
        'seront supprimés. À utiliser seulement pour corriger une erreur de saisie.',
      boutonConfirmer: 'Annuler le paiement',
      danger: true,
    })
      .pipe(
        switchMap((confirme) =>
          confirme ? this.abonnementService.annulerPaiement(hotel.idSociete, paiement.idPaiementAbonnement) : of(null),
        ),
      )
      .subscribe((resultat) => {
        if (resultat) {
          this.notification.succes('Le paiement est annulé.');
          this.recharger();
        }
      });
  }

  protected changerStatut(hotel: FicheHotelAdmin): void {
    const suspendre = hotel.statut !== StatutSociete.SUSPENDUE;

    demanderConfirmation(this.dialogue, {
      titre: suspendre ? `Suspendre « ${hotel.designation} » ?` : `Réactiver « ${hotel.designation} » ?`,
      message: suspendre
        ? 'Plus aucun utilisateur de cet hôtel ne pourra se connecter, et les sessions ouvertes seront fermées. ' +
          'Les données sont conservées ; vous pourrez réactiver l\'hôtel à tout moment.'
        : 'Les utilisateurs de l\'hôtel pourront de nouveau se connecter.',
      boutonConfirmer: suspendre ? 'Suspendre' : 'Réactiver',
      danger: suspendre,
    })
      .pipe(
        switchMap((confirme) => {
          if (!confirme) {
            return of(null);
          }
          return suspendre
            ? this.abonnementService.suspendre(hotel.idSociete)
            : this.abonnementService.reactiver(hotel.idSociete);
        }),
      )
      .subscribe((resultat) => {
        if (resultat) {
          this.notification.succes(suspendre ? 'L\'hôtel est suspendu.' : 'L\'hôtel est réactivé.');
          this.recharger();
        }
      });
  }

  private recharger(): void {
    this.abonnementService.lireHotel(+this.idSociete()).subscribe((hotel) => this.hotel.set(hotel));
  }
}
