import { DatePipe, DecimalPipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTooltipModule } from '@angular/material/tooltip';
import { ActivatedRoute, RouterLink } from '@angular/router';
import { Observable } from 'rxjs';

import { RoleUtilisateur } from '../../../core/models/enums';
import { Occupation, PaiementOccupation } from '../../../core/models/occupation';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { OccupationActionsService } from '../occupation-actions.service';
import { DocumentSejour, OccupationService } from '../occupation.service';

/**
 * Fiche d'un séjour : client, chambre, durée, versements, et actions
 * (encaisser, prolonger, départ, facture et fiche de police en PDF).
 */
@Component({
  selector: 'app-occupation-detail',
  imports: [DatePipe, DecimalPipe, RouterLink, MatButtonModule, MatCardModule, MatIconModule, MatProgressBarModule, MatTooltipModule],
  templateUrl: './occupation-detail.html',
  styleUrl: './occupation-detail.scss',
})
export class OccupationDetail implements OnInit {
  private readonly occupationService = inject(OccupationService);
  private readonly actions = inject(OccupationActionsService);
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly route = inject(ActivatedRoute);

  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );
  protected readonly estGerant = computed(() => this.authentification.aLeRole(RoleUtilisateur.GERANT));

  protected readonly occupation = signal<Occupation | null>(null);
  protected readonly chargement = signal(true);
  protected readonly introuvable = signal(false);

  ngOnInit(): void {
    this.charger();
  }

  protected encaisser(occupation: Occupation): void {
    this.suivre(this.actions.encaisser(occupation));
  }

  protected modifier(occupation: Occupation): void {
    this.suivre(this.actions.modifier(occupation));
  }

  protected partir(occupation: Occupation): void {
    this.suivre(this.actions.partir(occupation));
  }

  protected document(occupation: Occupation, document: DocumentSejour): void {
    this.actions.ouvrirDocument(occupation, document);
  }

  protected supprimerPaiement(occupation: Occupation, paiement: PaiementOccupation): void {
    demanderConfirmation(this.dialogue, {
      titre: 'Supprimer ce versement ?',
      message: `Le versement de ${paiement.montant.toLocaleString('fr-FR')} F (${paiement.modePaiementLibelle}) sera supprimé. ` +
        'À utiliser seulement pour corriger une erreur de saisie.',
      boutonConfirmer: 'Supprimer',
      danger: true,
    }).subscribe((confirme) => {
      if (confirme) {
        this.suivre(this.occupationService.supprimerPaiement(occupation.idOccupation, paiement.idPaiementOccupation), 'Le versement a été supprimé.');
      }
    });
  }

  private suivre(action: Observable<Occupation | undefined>, message?: string): void {
    action.subscribe({
      next: (modifiee) => {
        if (modifiee) {
          this.occupation.set(modifiee);
          if (message) {
            this.notification.succes(message);
          }
        }
      },
      error: () => this.charger(),
    });
  }

  private charger(): void {
    const id = Number(this.route.snapshot.paramMap.get('idOccupation'));
    this.chargement.set(true);
    this.occupationService.lire(id).subscribe({
      next: (occupation) => {
        this.occupation.set(occupation);
        this.chargement.set(false);
      },
      error: () => {
        this.introuvable.set(true);
        this.chargement.set(false);
      },
    });
  }
}
