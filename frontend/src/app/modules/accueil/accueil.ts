import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatCardModule } from '@angular/material/card';
import { MatIconModule } from '@angular/material/icon';
import { RouterLink } from '@angular/router';

import { RoleUtilisateur } from '../../core/models/enums';
import { AuthentificationService } from '../../core/services/authentification.service';

/**
 * Page d'accueil de l'utilisateur connecté (provisoire : remplacée par le tableau de bord en M6).
 */
@Component({
  selector: 'app-accueil',
  imports: [RouterLink, MatButtonModule, MatCardModule, MatIconModule],
  templateUrl: './accueil.html',
  styleUrl: './accueil.scss',
})
export class Accueil {
  protected readonly authentification = inject(AuthentificationService);
  protected readonly estGerant = () => this.authentification.aLeRole(RoleUtilisateur.GERANT);
}
