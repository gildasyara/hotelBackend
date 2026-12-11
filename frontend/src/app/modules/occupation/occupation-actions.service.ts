import { Injectable, inject } from '@angular/core';
import { MatDialog } from '@angular/material/dialog';
import { Observable, map } from 'rxjs';

import { Occupation } from '../../core/models/occupation';
import { Reservation } from '../../core/models/reservation';
import { NotificationService } from '../../core/services/notification.service';
import { DocumentSejour, OccupationService } from './occupation.service';
import { DonneesPaiement, PaiementFormulaire } from './paiement-formulaire/paiement-formulaire';
import { DonneesFormulaireSejour, SejourFormulaire } from './sejour-formulaire/sejour-formulaire';

/** Délai avant de libérer la mémoire d'un PDF ouvert dans un onglet. */
const DUREE_VIE_PDF_MS = 60_000;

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

  /**
   * Ouvre la facture ou la fiche de police (PDF) dans un nouvel onglet.
   * L'onglet est ouvert tout de suite (au clic) pour ne pas être bloqué par le navigateur.
   */
  ouvrirDocument(occupation: Occupation, document: DocumentSejour): void {
    const onglet = window.open('', '_blank');
    onglet?.document.write('<p style="font-family: sans-serif">Préparation du document…</p>');

    this.occupationService.document(occupation.idOccupation, document).subscribe({
      next: (pdf) => {
        const url = URL.createObjectURL(pdf);
        if (onglet) {
          onglet.location.href = url;
        } else {
          // Onglet bloqué : téléchargement du fichier.
          const lien = window.document.createElement('a');
          lien.href = url;
          lien.download = `${document}-${occupation.numeroOccupation}.pdf`;
          lien.click();
        }
        setTimeout(() => URL.revokeObjectURL(url), DUREE_VIE_PDF_MS);
      },
      error: () => onglet?.close(),
    });
  }

  private ouvrirSejour(donnees: DonneesFormulaireSejour): Observable<Occupation | undefined> {
    return this.dialogue
      .open<SejourFormulaire, DonneesFormulaireSejour, Occupation>(SejourFormulaire, {
        data: donnees,
        autoFocus: 'first-tabbable',
        maxHeight: '90vh',
      })
      .afterClosed();
  }

  private ouvrirPaiement(donnees: DonneesPaiement): Observable<Occupation | undefined> {
    return this.dialogue
      .open<PaiementFormulaire, DonneesPaiement, Occupation>(PaiementFormulaire, { data: donnees, autoFocus: 'first-tabbable' })
      .afterClosed();
  }
}
