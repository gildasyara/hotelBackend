import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { map } from 'rxjs';

import { RoleUtilisateur } from '../models/enums';
import { AuthentificationService } from '../services/authentification.service';
import { SessionAdministrateurService } from '../services/session-administrateur.service';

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
 * Mot de passe provisoire (fixé par le gérant ou l'administrateur) : seule la page « Mon compte »
 * est accessible, jusqu'à ce que l'utilisateur choisisse son propre mot de passe.
 */
export const motDePasseChoisiGuard: CanActivateFn = (_route, etat) => {
  const authentification = inject(AuthentificationService);
  const router = inject(Router);

  const provisoire = authentification.utilisateur()?.motDePasseProvisoire === true;
  return provisoire && !etat.url.startsWith('/compte') ? router.createUrlTree(['/compte']) : true;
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

/**
 * Espace administrateur de la plateforme (M7) : session de l'administrateur rechargée si besoin,
 * sinon page de connexion de l'administrateur.
 */
export const administrateurGuard: CanActivateFn = () => {
  const router = inject(Router);

  return inject(SessionAdministrateurService)
    .restaurerSession()
    .pipe(map((connecte) => (connecte ? true : router.createUrlTree(['/admin/connexion']))));
};
