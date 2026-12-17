import { Injectable, inject } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Observable, map } from 'rxjs';

import { Occupation } from '../../core/models/occupation';
import { Reservation } from '../../core/models/reservation';
import { NotificationService } from '../../core/services/notification.service';
import { FENETRE_FORMULAIRE } from '../../shared/fenetre/fenetre';
import { ouvrirPdf } from '../../shared/fichiers/fichiers';
import { DocumentSejour, OccupationService } from './occupation.service';
import { DonneesPaiement, PaiementFormulaire } from './paiement-formulaire/paiement-formulaire';
import { DonneesFormulaireSejour, SejourFormulaire } from './sejour-formulaire/sejour-formulaire';

/**
 * Actions sur un séjour, communes à la liste, à la fiche du séjour et aux réservations.
 * Chaque fenêtre renvoie le séjour enregistré, ou undefined si l'utilisateur annule.
 */
@Injectable({ providedIn: 'root' })
export class OccupationActionsService {
  private readonly occupationService = inject(OccupationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);

  /** Arrivée d'un client ; avec une réservation, le séjour en reprend les informations. */
  arriver(reservation: Reservation | null = null): Observable<Occupation | undefined> {
    return this.ouvrirSejour({ reservation }).pipe(
      map((occupation) => {
        if (occupation) {
          this.notification.succes(
            `${occupation.client?.nomPrenom ?? 'Le client'} est installé(e) en chambre ${occupation.chambre?.numeroChambre}.`,
          );
        }
        return occupation;
      }),
    );
  }

  modifier(occupation: Occupation): Observable<Occupation | undefined> {
    return this.ouvrirSejour({ occupation }).pipe(
      map((modifiee) => {
        if (modifiee) {
          this.notification.succes(`Le séjour ${modifiee.numeroOccupation} a été modifié.`);
        }
        return modifiee;
      }),
    );
  }

  encaisser(occupation: Occupation): Observable<Occupation | undefined> {
    return this.ouvrirPaiement({ occupation, depart: false }).pipe(
      map((modifiee) => {
        if (modifiee) {
          this.notification.succes('Le versement a été enregistré.');
        }
        return modifiee;
      }),
    );
  }

  partir(occupation: Occupation): Observable<Occupation | undefined> {
    return this.ouvrirPaiement({ occupation, depart: true }).pipe(
      map((terminee) => {
        if (terminee) {
          this.notification.succes(
            `Départ enregistré. La chambre ${terminee.chambre?.numeroChambre} est à nettoyer.`,
          );
        }
        return terminee;
      }),
    );
  }

  /** Ouvre la facture ou la fiche de police (PDF) dans un nouvel onglet. */
  ouvrirDocument(occupation: Occupation, document: DocumentSejour): void {
    ouvrirPdf(
      this.occupationService.document(occupation.idOccupation, document),
      `${document}-${occupation.numeroOccupation}.pdf`,
    );
  }

  private ouvrirSejour(donnees: DonneesFormulaireSejour): Observable<Occupation | undefined> {
    return this.dialogue
      .open<SejourFormulaire, DonneesFormulaireSejour, Occupation>(SejourFormulaire, {
        ...FENETRE_FORMULAIRE,
        data: donnees,
      })
      .afterClosed();
  }

  private ouvrirPaiement(donnees: DonneesPaiement): Observable<Occupation | undefined> {
    return this.dialogue
      .open<PaiementFormulaire, DonneesPaiement, Occupation>(PaiementFormulaire, { data: donnees, autoFocus: 'first-tabbable' })
      .afterClosed();
  }
}
