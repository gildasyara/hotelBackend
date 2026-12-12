import { BreakpointObserver, Breakpoints } from '@angular/cdk/layout';
import { Component, OnInit, computed, inject } from '@angular/core';
import { toSignal } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatDividerModule } from '@angular/material/divider';
import { MatIconModule } from '@angular/material/icon';
import { MatListModule } from '@angular/material/list';
import { MatMenuModule } from '@angular/material/menu';
import { MatSidenavModule } from '@angular/material/sidenav';
import { MatToolbarModule } from '@angular/material/toolbar';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { map } from 'rxjs';

import { HotelService } from '../../../modules/hotel/hotel.service';
import { RoleUtilisateur } from '../../models/enums';
import { AuthentificationService } from '../../services/authentification.service';

interface EntreeMenu {
  libelle: string;
  icone: string;
  lien: string;
  /** Rôles autorisés ; absent = tous les utilisateurs connectés. */
  roles?: RoleUtilisateur[];
}

/**
 * Menu de l'application. Chaque module y ajoutera son entrée (M2 : chambres, M3 : clients...).
 * Les rôles doivent correspondre à ceux des routes (app.routes.ts) et de l'API.
 */
const MENU: EntreeMenu[] = [
  { libelle: 'Tableau de bord', icone: 'dashboard', lien: '/' },
  { libelle: 'Chambres', icone: 'bed', lien: '/chambres' },
  { libelle: 'Clients', icone: 'people', lien: '/clients' },
  { libelle: 'Séjours', icone: 'hotel', lien: '/sejours' },
  { libelle: 'Réservations', icone: 'event', lien: '/reservations' },
  { libelle: 'États', icone: 'summarize', lien: '/etats' },
  { libelle: 'Catégories', icone: 'category', lien: '/categories', roles: [RoleUtilisateur.GERANT] },
  { libelle: 'Mon hôtel', icone: 'apartment', lien: '/hotel', roles: [RoleUtilisateur.GERANT] },
  { libelle: 'Utilisateurs', icone: 'group', lien: '/utilisateurs', roles: [RoleUtilisateur.GERANT] },
  { libelle: 'Abonnement', icone: 'workspace_premium', lien: '/abonnement', roles: [RoleUtilisateur.GERANT] },
  { libelle: 'Mon compte', icone: 'account_circle', lien: '/compte' },
];

/**
 * Structure des pages de l'utilisateur connecté : barre du haut, menu latéral, contenu.
 */
@Component({
  selector: 'app-mise-en-page',
  imports: [
    RouterOutlet,
    RouterLink,
    RouterLinkActive,
    MatButtonModule,
    MatDividerModule,
    MatIconModule,
    MatListModule,
    MatMenuModule,
    MatSidenavModule,
    MatToolbarModule,
  ],
  templateUrl: './mise-en-page.html',
  styleUrl: './mise-en-page.scss',
})
export class MiseEnPage implements OnInit {
  protected readonly authentification = inject(AuthentificationService);
  private readonly hotelService = inject(HotelService);

  /** Logo de l'hôtel affiché en haut du menu (s'il en a un). */
  protected readonly urlLogo = this.hotelService.urlLogo;

  ngOnInit(): void {
    this.hotelService.chargerLogo();
  }

  /** Sur petit écran, le menu se superpose au contenu et se ferme après un clic. */
  protected readonly ecranReduit = toSignal(
    inject(BreakpointObserver)
      .observe([Breakpoints.XSmall, Breakpoints.Small])
      .pipe(map((resultat) => resultat.matches)),
    { initialValue: false },
  );

  protected readonly estGerant = computed(() => this.authentification.aLeRole(RoleUtilisateur.GERANT));

  protected readonly entreesMenu = computed(() =>
    MENU.filter((entree) => !entree.roles || this.authentification.aLeRole(...entree.roles)),
  );

  protected deconnecter(): void {
    this.authentification.deconnecter();
  }
}
