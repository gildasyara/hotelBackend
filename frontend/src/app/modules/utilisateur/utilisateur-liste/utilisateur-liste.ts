import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatChipsModule } from '@angular/material/chips';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';

import { Utilisateur } from '../../../core/models/session';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { NotificationService } from '../../../core/services/notification.service';
import { UtilisateurService } from '../utilisateur.service';
import {
  DonneesFormulaireUtilisateur,
  UtilisateurFormulaire,
} from '../utilisateur-formulaire/utilisateur-formulaire';

/**
 * Liste des utilisateurs de l'hôtel (gérant uniquement).
 */
@Component({
  selector: 'app-utilisateur-liste',
  imports: [MatButtonModule, MatChipsModule, MatIconModule, MatProgressBarModule, MatTableModule, MatTooltipModule],
  templateUrl: './utilisateur-liste.html',
  styleUrl: './utilisateur-liste.scss',
})
export class UtilisateurListe implements OnInit {
  private readonly utilisateurService = inject(UtilisateurService);
  private readonly authentification = inject(AuthentificationService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);

  protected readonly colonnes = ['nomPrenom', 'login', 'role', 'actif', 'actions'];
  protected readonly utilisateurs = signal<Utilisateur[]>([]);
  protected readonly chargement = signal(true);

  ngOnInit(): void {
    this.charger();
  }

  protected ajouter(): void {
    this.ouvrirFormulaire(null);
  }

  protected modifier(utilisateur: Utilisateur): void {
    this.ouvrirFormulaire(utilisateur);
  }

  protected estMoiMeme(utilisateur: Utilisateur): boolean {
    return utilisateur.idUtilisateur === this.authentification.utilisateur()?.idUtilisateur;
  }

  private ouvrirFormulaire(utilisateur: Utilisateur | null): void {
    const donnees: DonneesFormulaireUtilisateur = {
      utilisateur,
      idUtilisateurConnecte: this.authentification.utilisateur()?.idUtilisateur ?? 0,
    };

    this.dialogue
      .open<UtilisateurFormulaire, DonneesFormulaireUtilisateur, Utilisateur>(UtilisateurFormulaire, {
        data: donnees,
        autoFocus: 'first-tabbable',
      })
      .afterClosed()
      .subscribe((enregistre) => {
        if (enregistre) {
          this.notification.succes(
            utilisateur ? `${enregistre.nomPrenom} a été modifié.` : `${enregistre.nomPrenom} a été ajouté.`,
          );
          this.charger();
        }
      });
  }

  private charger(): void {
    this.chargement.set(true);
    this.utilisateurService.lister().subscribe({
      next: (utilisateurs) => {
        this.utilisateurs.set(utilisateurs);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }
}
