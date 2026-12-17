import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatPaginatorIntl, MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { EMPTY, Subject, catchError, debounceTime, distinctUntilChanged, switchMap, tap } from 'rxjs';

import { Client } from '../../../core/models/client';
import { RoleUtilisateur } from '../../../core/models/enums';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { FENETRE_FORMULAIRE } from '../../../shared/fenetre/fenetre';
import { PaginateurFrancais } from '../../../shared/paginateur/paginateur-francais';
import { ActionFicheClient, ClientFiche, DonneesFicheClient } from '../client-fiche/client-fiche';
import { ClientFormulaire } from '../client-formulaire/client-formulaire';
import { ClientService } from '../client.service';

/** Délai avant de lancer la recherche pendant la frappe. */
const DELAI_RECHERCHE_MS = 300;

/**
 * Liste des clients de l'hôtel, avec recherche (nom, téléphone, pièce) et pagination.
 *
 * - Tous les rôles consultent les fiches.
 * - Gérant et réceptionniste ajoutent et modifient.
 * - Le gérant supprime un client sans historique.
 */
@Component({
  selector: 'app-client-liste',
  imports: [
    MatButtonModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatPaginatorModule,
    MatProgressBarModule,
    MatTableModule,
    MatTooltipModule,
  ],
  providers: [{ provide: MatPaginatorIntl, useClass: PaginateurFrancais }],
  templateUrl: './client-liste.html',
  styleUrl: './client-liste.scss',
})
export class ClientListe implements OnInit {
  private readonly clientService = inject(ClientService);
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly peutModifier = computed(() =>
    this.authentification.aLeRole(RoleUtilisateur.GERANT, RoleUtilisateur.RECEPTIONNISTE),
  );
  protected readonly estGerant = computed(() => this.authentification.aLeRole(RoleUtilisateur.GERANT));

  protected readonly colonnes = ['nomPrenom', 'telephone', 'piece', 'nationalite', 'historique', 'actions'];
  protected readonly clients = signal<Client[]>([]);
  protected readonly total = signal(0);
  protected readonly page = signal(1);
  protected readonly parPage = signal(25);
  protected readonly recherche = signal('');
  protected readonly chargement = signal(true);

  /** Chaque demande de chargement passe par ce flux : seule la dernière réponse est gardée. */
  private readonly demandes = new Subject<void>();
  private readonly frappes = new Subject<string>();

  ngOnInit(): void {
    this.demandes
      .pipe(
        tap(() => this.chargement.set(true)),
        switchMap(() =>
          this.clientService.lister({ recherche: this.recherche(), page: this.page(), parPage: this.parPage() }).pipe(
            // Une erreur (déjà affichée par l'intercepteur) ne doit pas arrêter les recherches suivantes.
            catchError(() => {
              this.chargement.set(false);
              return EMPTY;
            }),
          ),
        ),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((resultat) => {
        this.clients.set(resultat.data);
        this.total.set(resultat.meta.total);
        this.chargement.set(false);
      });

    this.frappes
      .pipe(debounceTime(DELAI_RECHERCHE_MS), distinctUntilChanged(), takeUntilDestroyed(this.destroyRef))
      .subscribe((texte) => {
        this.recherche.set(texte);
        this.page.set(1);
        this.demandes.next();
      });

    this.demandes.next();
  }

  protected rechercher(texte: string): void {
    this.frappes.next(texte.trim());
  }

  protected effacerRecherche(champ: HTMLInputElement): void {
    champ.value = '';
    this.frappes.next('');
  }

  protected changerPage(evenement: PageEvent): void {
    this.page.set(evenement.pageIndex + 1);
    this.parPage.set(evenement.pageSize);
    this.demandes.next();
  }

  protected voir(client: Client): void {
    this.dialogue
      .open<ClientFiche, DonneesFicheClient, ActionFicheClient>(ClientFiche, {
        data: { client, peutModifier: this.peutModifier() },
      })
      .afterClosed()
      .subscribe((action) => {
        if (action === 'modifier') {
          this.ouvrirFormulaire(client);
        }
      });
  }

  protected ouvrirFormulaire(client: Client | null): void {
    this.dialogue
      .open<ClientFormulaire, Client | null, Client>(ClientFormulaire, {
        ...FENETRE_FORMULAIRE,
        data: client,
      })
      .afterClosed()
      .subscribe((enregistre) => {
        if (enregistre) {
          this.notification.succes(
            client ? `La fiche de ${enregistre.nomPrenom} a été modifiée.` : `${enregistre.nomPrenom} a été enregistré(e).`,
          );
          this.demandes.next();
        }
      });
  }

  protected supprimer(client: Client): void {
    demanderConfirmation(this.dialogue, {
      titre: `Supprimer ${client.nomPrenom} ?`,
      message: 'La fiche sera définitivement supprimée. Un client qui a déjà des réservations ou des séjours ne peut pas être supprimé.',
      boutonConfirmer: 'Supprimer',
      danger: true,
    }).subscribe((confirme) => {
      if (!confirme) {
        return;
      }
      this.clientService.supprimer(client.idClient).subscribe(() => {
        this.notification.succes(`${client.nomPrenom} a été supprimé(e).`);
        this.demandes.next();
      });
    });
  }

  protected aUnHistorique(client: Client): boolean {
    return (client.nombreReservations ?? 0) + (client.nombreOccupations ?? 0) > 0;
  }
}
