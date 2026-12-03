import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';

import { RoleUtilisateur } from '../models/enums';
import { AuthentificationService } from '../services/authentification.service';

/**
 * Pages réservées aux utilisateurs connectés.
 * Sinon : page de connexion, puis retour à la page demandée après connexion.
 */
export const connecteGuard: CanActivateFn = (_route, etat) => {
  const authentification = inject(AuthentificationService);
  const router = inject(Router);

  return authentification.estConnecte()
    ? true
    : router.createUrlTree(['/connexion'], { queryParams: { retour: etat.url } });
};

/**
 * Pages réservées aux visiteurs non connectés (connexion, inscription).
 * Un utilisateur déjà connecté est envoyé vers l'accueil.
 */
export const visiteurGuard: CanActivateFn = () => {
  const authentification = inject(AuthentificationService);
  const router = inject(Router);

  return authentification.estConnecte() ? router.createUrlTree(['/']) : true;
};

/**
 * Pages réservées à certains rôles, déclarés dans la route :
 *   { path: 'utilisateurs', canActivate: [roleGuard], data: { roles: [RoleUtilisateur.GERANT] } }
 */
export const roleGuard: CanActivateFn = (route) => {
  const authentification = inject(AuthentificationService);
  const router = inject(Router);
  const roles = (route.data['roles'] ?? []) as RoleUtilisateur[];

  return authentification.aLeRole(...roles) ? true : router.createUrlTree(['/']);
};
