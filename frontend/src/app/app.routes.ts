import { Routes } from '@angular/router';

import {
  administrateurGuard,
  connecteGuard,
  motDePasseChoisiGuard,
  roleGuard,
  visiteurGuard,
} from './core/guards/authentification.guard';
import { RoleUtilisateur } from './core/models/enums';

/**
 * Routes de l'application. Les pages sont chargées à la demande (loadComponent).
 * Les rôles indiqués ici doivent correspondre à ceux de l'API (routes/api.php) et du menu.
 */
export const routes: Routes = [
  // Visiteurs non connectés
  {
    path: 'connexion',
    title: 'Connexion · Gestion Hôtel',
    canActivate: [visiteurGuard],
    loadComponent: () => import('./modules/authentification/connexion/connexion').then((m) => m.Connexion),
  },
  {
    path: 'inscription',
    title: 'Inscription · Gestion Hôtel',
    canActivate: [visiteurGuard],
    loadComponent: () => import('./modules/authentification/inscription/inscription').then((m) => m.Inscription),
  },

  // M7 : espace administrateur de la plateforme (session distincte de celle des hôtels)
  {
    path: 'admin/connexion',
    title: 'Administration · Gestion Hôtel',
    loadComponent: () => import('./modules/admin/admin-connexion/admin-connexion').then((m) => m.AdminConnexion),
  },
  {
    path: 'admin',
    canActivate: [administrateurGuard],
    loadComponent: () =>
      import('./modules/admin/admin-mise-en-page/admin-mise-en-page').then((m) => m.AdminMiseEnPage),
    children: [
      {
        path: '',
        title: 'Hôtels · Administration',
        loadComponent: () =>
          import('./modules/admin/admin-hotel-liste/admin-hotel-liste').then((m) => m.AdminHotelListe),
      },
      {
        path: 'hotels/:idSociete',
        title: 'Hôtel · Administration',
        loadComponent: () =>
          import('./modules/admin/admin-hotel-detail/admin-hotel-detail').then((m) => m.AdminHotelDetail),
      },
      {
        path: 'formules',
        title: 'Formules · Administration',
        loadComponent: () => import('./modules/admin/admin-formules/admin-formules').then((m) => m.AdminFormules),
      },
      {
        path: 'sauvegardes',
        title: 'Sauvegardes · Administration',
        loadComponent: () =>
          import('./modules/admin/admin-sauvegardes/admin-sauvegardes').then((m) => m.AdminSauvegardes),
      },
    ],
  },

  // Utilisateurs connectés : pages affichées dans la mise en page (menu + barre du haut)
  {
    path: '',
    loadComponent: () => import('./core/layout/mise-en-page/mise-en-page').then((m) => m.MiseEnPage),
    canActivate: [connecteGuard],
    canActivateChild: [motDePasseChoisiGuard],
    children: [
      {
        path: '',
        title: 'Tableau de bord · Gestion Hôtel',
        loadComponent: () => import('./modules/accueil/accueil').then((m) => m.Accueil),
      },
      // M2 : paramétrage de l'hôtel
      {
        path: 'chambres',
        title: 'Chambres · Gestion Hôtel',
        loadComponent: () => import('./modules/chambre/chambre-liste/chambre-liste').then((m) => m.ChambreListe),
      },
      // M3 : clients
      {
        path: 'clients',
        title: 'Clients · Gestion Hôtel',
        loadComponent: () => import('./modules/client/client-liste/client-liste').then((m) => m.ClientListe),
      },
      // M4 : réservations
      {
        path: 'reservations',
        title: 'Réservations · Gestion Hôtel',
        loadComponent: () =>
          import('./modules/reservation/reservation-liste/reservation-liste').then((m) => m.ReservationListe),
      },
      {
        path: 'reservations/planning',
        title: 'Planning des réservations · Gestion Hôtel',
        loadComponent: () =>
          import('./modules/reservation/reservation-planning/reservation-planning').then((m) => m.ReservationPlanning),
      },
      // M5 : séjours
      {
        path: 'sejours',
        title: 'Séjours · Gestion Hôtel',
        loadComponent: () => import('./modules/occupation/occupation-liste/occupation-liste').then((m) => m.OccupationListe),
      },
      {
        path: 'sejours/:idOccupation',
        title: 'Séjour · Gestion Hôtel',
        loadComponent: () =>
          import('./modules/occupation/occupation-detail/occupation-detail').then((m) => m.OccupationDetail),
      },
      // M6 : états (recettes et séjours : gérant et comptable, filtrés dans la page et par l'API)
      {
        path: 'etats',
        title: 'États · Gestion Hôtel',
        loadComponent: () => import('./modules/etat/etat-page/etat-page').then((m) => m.EtatPage),
      },
      {
        path: 'categories',
        title: 'Catégories de chambres · Gestion Hôtel',
        canActivate: [roleGuard],
        data: { roles: [RoleUtilisateur.GERANT] },
        loadComponent: () =>
          import('./modules/chambre/categorie-liste/categorie-liste').then((m) => m.CategorieListe),
      },
      {
        path: 'hotel',
        title: 'Mon hôtel · Gestion Hôtel',
        canActivate: [roleGuard],
        data: { roles: [RoleUtilisateur.GERANT] },
        loadComponent: () =>
          import('./modules/hotel/hotel-informations/hotel-informations').then((m) => m.HotelInformations),
      },
      {
        path: 'utilisateurs',
        title: 'Utilisateurs · Gestion Hôtel',
        canActivate: [roleGuard],
        data: { roles: [RoleUtilisateur.GERANT] },
        loadComponent: () =>
          import('./modules/utilisateur/utilisateur-liste/utilisateur-liste').then((m) => m.UtilisateurListe),
      },
      // M7 : abonnement de l'hôtel
      {
        path: 'abonnement',
        title: 'Abonnement · Gestion Hôtel',
        canActivate: [roleGuard],
        data: { roles: [RoleUtilisateur.GERANT] },
        loadComponent: () => import('./modules/abonnement/abonnement-page/abonnement-page').then((m) => m.AbonnementPage),
      },
      {
        path: 'compte',
        title: 'Mon compte · Gestion Hôtel',
        loadComponent: () => import('./modules/compte/compte').then((m) => m.Compte),
      },
    ],
  },

  { path: '**', redirectTo: '' },
];
