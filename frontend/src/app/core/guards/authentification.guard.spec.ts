import { TestBed } from '@angular/core/testing';
import { ActivatedRouteSnapshot, Router, RouterStateSnapshot, UrlTree, provideRouter } from '@angular/router';

import { RoleUtilisateur } from '../models/enums';
import { AuthentificationService } from '../services/authentification.service';
import { connecteGuard, motDePasseChoisiGuard, roleGuard, visiteurGuard } from './authentification.guard';

describe('Gardes de navigation', () => {
  let connecte: boolean;
  let roleCourant: RoleUtilisateur;
  let provisoire: boolean;

  const executer = (garde: typeof connecteGuard, donnees: Record<string, unknown> = {}, url = '/utilisateurs') =>
    TestBed.runInInjectionContext(() =>
      garde({ data: donnees } as unknown as ActivatedRouteSnapshot, { url } as RouterStateSnapshot),
    );

  const urlDe = (resultat: unknown) => TestBed.inject(Router).serializeUrl(resultat as UrlTree);

  beforeEach(() => {
    connecte = false;
    roleCourant = RoleUtilisateur.RECEPTIONNISTE;
    provisoire = false;
    TestBed.configureTestingModule({
      providers: [
        provideRouter([]),
        {
          provide: AuthentificationService,
          useValue: {
            estConnecte: () => connecte,
            aLeRole: (...roles: RoleUtilisateur[]) => connecte && roles.includes(roleCourant),
            utilisateur: () => (connecte ? { motDePasseProvisoire: provisoire } : null),
          },
        },
      ],
    });
  });

  it('renvoie un visiteur vers la connexion, en mémorisant la page demandée', () => {
    expect(urlDe(executer(connecteGuard))).toBe('/connexion?retour=%2Futilisateurs');
  });

  it('laisse passer un utilisateur connecté', () => {
    connecte = true;
    expect(executer(connecteGuard)).toBe(true);
  });

  it('renvoie un utilisateur déjà connecté de la page de connexion vers l’accueil', () => {
    connecte = true;
    expect(urlDe(executer(visiteurGuard))).toBe('/');
  });

  it('refuse une page de gérant à un réceptionniste', () => {
    connecte = true;
    expect(urlDe(executer(roleGuard, { roles: [RoleUtilisateur.GERANT] }))).toBe('/');
  });

  it('autorise une page de gérant au gérant', () => {
    connecte = true;
    roleCourant = RoleUtilisateur.GERANT;
    expect(executer(roleGuard, { roles: [RoleUtilisateur.GERANT] })).toBe(true);
  });

  it("n'ouvre que « Mon compte » tant que le mot de passe est provisoire", () => {
    connecte = true;
    provisoire = true;
    expect(urlDe(executer(motDePasseChoisiGuard, {}, '/chambres'))).toBe('/compte');
    expect(executer(motDePasseChoisiGuard, {}, '/compte')).toBe(true);
  });

  it('laisse passer partout un mot de passe choisi', () => {
    connecte = true;
    expect(executer(motDePasseChoisiGuard, {}, '/chambres')).toBe(true);
  });
});
