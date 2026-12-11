import { Component, OnInit, inject, signal } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatDialog } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatTableModule } from '@angular/material/table';
import { MatTooltipModule } from '@angular/material/tooltip';
import { RouterLink } from '@angular/router';

import { CategorieChambre } from '../../../core/models/chambre';
import { NotificationService } from '../../../core/services/notification.service';
import { demanderConfirmation } from '../../../shared/confirmation/confirmation';
import { CategorieFormulaire } from '../categorie-formulaire/categorie-formulaire';
import { ChambreService } from '../chambre.service';

/**
 * Liste des catégories de chambres (gérant).
 */
@Component({
  selector: 'app-categorie-liste',
  imports: [RouterLink, MatButtonModule, MatIconModule, MatProgressBarModule, MatTableModule, MatTooltipModule],
  templateUrl: './categorie-liste.html',
})
export class CategorieListe implements OnInit {
  private readonly chambreService = inject(ChambreService);
  private readonly notification = inject(NotificationService);
  private readonly dialogue = inject(MatDialog);

  protected readonly colonnes = ['designation', 'nombreChambres', 'actions'];
  protected readonly categories = signal<CategorieChambre[]>([]);
  protected readonly chargement = signal(true);

  ngOnInit(): void {
    this.charger();
  }

  protected ouvrirFormulaire(categorie: CategorieChambre | null): void {
    this.dialogue
      .open<CategorieFormulaire, CategorieChambre | null, CategorieChambre>(CategorieFormulaire, {
        data: categorie,
        autoFocus: 'first-tabbable',
      })
      .afterClosed()
      .subscribe((enregistree) => {
        if (enregistree) {
          this.notification.succes(
            categorie ? `La catégorie « ${enregistree.designation} » a été modifiée.` : `La catégorie « ${enregistree.designation} » a été créée.`,
          );
          this.charger();
        }
      });
  }

  protected supprimer(categorie: CategorieChambre): void {
    demanderConfirmation(this.dialogue, {
      titre: 'Supprimer la catégorie ?',
      message: `La catégorie « ${categorie.designation} » sera définitivement supprimée.`,
      boutonConfirmer: 'Supprimer',
      danger: true,
    }).subscribe((confirme) => {
      if (!confirme) {
        return;
      }
      // Si des chambres l'utilisent, l'API refuse et le message s'affiche automatiquement.
      this.chambreService.supprimerCategorie(categorie.idCategorieChambre).subscribe(() => {
        this.notification.succes(`La catégorie « ${categorie.designation} » a été supprimée.`);
        this.charger();
      });
    });
  }

  private charger(): void {
    this.chargement.set(true);
    this.chambreService.listerCategories().subscribe({
      next: (categories) => {
        this.categories.set(categories);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }
}
