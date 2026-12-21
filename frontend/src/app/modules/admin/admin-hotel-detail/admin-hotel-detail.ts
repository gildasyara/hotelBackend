import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, LOCALE_ID, OnInit, computed, inject, input, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { RouterLink } from '@angular/router';
import { forkJoin, of, switchMap } from 'rxjs';

import {
  FicheHotelAdmin,
  Formule,
  PaiementAbonnement,
  UtilisateurHotelAdmin,
  libelleLimite,
} from '../../../core/models/abonnement';
import { Sauvegarde } from '../../../core/models/sauvegarde';
import { RoleUtilisateur, StatutSociete } from '../../../core/models/enums';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { telechargerFichier } from '../../../shared/fichiers/fichiers';
import { AbonnementService } from '../../abonnement/abonnement.service';
import { HistoriqueAbonnement } from '../../abonnement/historique-abonnement/historique-abonnement';
import {
  DonneesFormulairePaiementAbonnement,
  PaiementAbonnementFormulaire,
} from '../paiement-abonnement-formulaire/paiement-abonnement-formulaire';
import {
  DonneesMotDePasseProvisoire,
  MotDePasseProvisoireDialogue,
} from '../mot-de-passe-provisoire-dialogue/mot-de-passe-provisoire-dialogue';
import { DonneesRestauration, RestaurationDialogue } from '../restauration-dialogue/restauration-dialogue';
import { SauvegardesListe } from '../sauvegardes-liste/sauvegardes-liste';
import { SauvegardeService, nomFichierSauvegarde } from '../../sauvegarde/sauvegarde.service';

/**
 * Espace administrateur : fiche d'un hôtel, paiements de son abonnement, suspension, sauvegardes.
 */
@Component({
  selector: 'app-admin-hotel-detail',
  imports: [DatePipe, DecimalPipe, HistoriqueAbonnement, MatButtonModule, MatIconModule, MatProgressBarModule, RouterLink, SauvegardesListe],
  templateUrl: './admin-hotel-detail.html',
  styleUrl: './admin-hotel-detail.scss',
})
export class AdminHotelDetail implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly sauvegardeService = inject(SauvegardeService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly nombres = new DecimalPipe(inject(LOCALE_ID));

  /** Paramètre de la route /admin/hotels/:idSociete. */
  readonly idSociete = input.required<string>();

  protected readonly hotel = signal<FicheHotelAdmin | null>(null);
  protected readonly chargement = signal(true);
  protected readonly estSuspendu = computed(() => this.hotel()?.statut === StatutSociete.SUSPENDUE);
  protected readonly libelleLimite = libelleLimite;
  protected readonly sauvegardes = signal<Sauvegarde[]>([]);
  /** Sauvegarde ou restauration en cours : boutons désactivés. */
  protected readonly operationEnCours = signal<'sauvegarde' | 'restauration' | null>(null);

  protected readonly GERANT = RoleUtilisateur.GERANT;

  private formules: Formule[] = [];

  ngOnInit(): void {
    forkJoin([
      this.abonnementService.lireHotel(+this.idSociete()),
      this.abonnementService.formules(),
      this.sauvegardeService.lister(+this.idSociete()),
    ]).subscribe({
      next: ([hotel, formules, sauvegardes]) => {
        this.formules = formules;
        this.hotel.set(hotel);
        this.sauvegardes.set(sauvegardes);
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

  /** Gérant qui a oublié son mot de passe : mot de passe provisoire, affiché une seule fois. */
  protected reinitialiserMotDePasse(hotel: FicheHotelAdmin, utilisateur: UtilisateurHotelAdmin): void {
    demanderConfirmation(this.dialogue, {
      titre: `Réinitialiser le mot de passe de ${utilisateur.nomPrenom} ?`,
      message:
        'Un mot de passe provisoire va être créé et affiché une seule fois. Son mot de passe actuel ne ' +
        'fonctionnera plus et ses sessions ouvertes seront fermées. À sa connexion, il devra choisir le sien. ' +
        "Vérifiez d'abord que c'est bien lui qui le demande (rappel au numéro de l'hôtel, par exemple).",
      boutonConfirmer: 'Réinitialiser',
      danger: true,
    })
      .pipe(
        switchMap((confirme) =>
          confirme ? this.abonnementService.reinitialiserMotDePasse(hotel.idSociete, utilisateur.idUtilisateur) : of(null),
        ),
      )
      .subscribe((resultat) => {
        if (!resultat) {
          return;
        }
        this.dialogue
          .open<MotDePasseProvisoireDialogue, DonneesMotDePasseProvisoire>(MotDePasseProvisoireDialogue, {
            data: { ...resultat, nomPrenom: utilisateur.nomPrenom },
            disableClose: true,
          })
          .afterClosed()
          .subscribe(() => this.recharger());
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

  protected sauvegarder(hotel: FicheHotelAdmin): void {
    this.operationEnCours.set('sauvegarde');
    this.sauvegardeService.creer(hotel.idSociete).subscribe({
      next: (reponse) => {
        this.sauvegardes.set(reponse.sauvegardes);
        this.operationEnCours.set(null);
        this.notification.succes('La sauvegarde est faite.');
      },
      error: () => this.operationEnCours.set(null),
    });
  }

  protected telechargerSauvegarde(hotel: FicheHotelAdmin, sauvegarde: Sauvegarde): void {
    telechargerFichier(
      this.sauvegardeService.telecharger(hotel.idSociete, sauvegarde.nom),
      nomFichierSauvegarde(hotel.designation, sauvegarde.nom),
    );
  }

  protected restaurerSauvegarde(hotel: FicheHotelAdmin, sauvegarde: Sauvegarde): void {
    this.dialogue
      .open<RestaurationDialogue, DonneesRestauration, string>(RestaurationDialogue, {
        data: { designation: hotel.designation, sauvegarde },
        autoFocus: 'first-tabbable',
      })
      .afterClosed()
      .pipe(
        switchMap((confirmation) => {
          if (!confirmation) {
            return of(null);
          }
          this.operationEnCours.set('restauration');
          return this.sauvegardeService.restaurer(hotel.idSociete, sauvegarde.nom, confirmation);
        }),
      )
      .subscribe({
        next: (reponse) => {
          this.operationEnCours.set(null);
          if (reponse) {
            this.sauvegardes.set(reponse.sauvegardes);
            this.notification.succes(reponse.message);
            this.recharger();
          }
        },
        error: (erreur: unknown) => {
          this.operationEnCours.set(null);
          // Échec de la restauration : le serveur explique si les données d'avant ont été remises.
          const message = (erreur as { error?: { message?: string } }).error?.message;
          if (message) {
            this.notification.erreur(message);
          }
          this.sauvegardeService.lister(hotel.idSociete).subscribe((liste) => this.sauvegardes.set(liste));
        },
      });
  }

  private recharger(): void {
    this.abonnementService.lireHotel(+this.idSociete()).subscribe((hotel) => this.hotel.set(hotel));
  }
}
