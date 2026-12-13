import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';

import { environment } from '../../../environments/environment';
import { RoleUtilisateur, StatutSociete } from '../models/enums';
import { ReponseSession } from '../models/session';
import { AuthentificationService } from './authentification.service';
import { JetonService } from './jeton.service';

const REPONSE_SESSION: ReponseSession = {
  jeton: '1|abc',
  expiration: new Date(Date.now() + 3_600_000).toISOString(),
  utilisateur: {
    idUtilisateur: 1,
    nomPrenom: 'Awa Traoré',
    login: 'awa',
    role: RoleUtilisateur.GERANT,
    roleLibelle: 'Gérant',
    actif: true,
    motDePasseProvisoire: false,
    dateCreation: null,
  },
  hotel: {
    idSociete: 1,
    designation: 'Hôtel Test',
    telephone: null,
    email: null,
    adresse: null,
    entete: null,
    possedeLogo: false,
    statut: StatutSociete.ACTIVE,
    dateInscription: null,
  },
  abonnement: {
    etat: 'ESSAI',
    etatLibelle: "Période d'essai",
    lectureSeule: false,
    alerte: false,
    message: "Période d'essai gratuite : elle se termine dans 29 jour(s).",
    dateFin: '2027-01-10',
    joursRestants: 29,
    finGrace: null,
    formule: { idFormule: 2, designation: 'Standard', prixMensuel: 35000, nombreChambresMax: 50, nombreUtilisateursMax: 5 },
  },
};

describe('AuthentificationService', () => {
  let service: AuthentificationService;
  let http: HttpTestingController;
  let jetons: JetonService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      // La déconnexion redirige vers /connexion : la route doit exister.
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([{ path: 'connexion', children: [] }])],
    });
    service = TestBed.inject(AuthentificationService);
    http = TestBed.inject(HttpTestingController);
    jetons = TestBed.inject(JetonService);
  });

  afterEach(() => http.verify());

  it('ouvre la session à la connexion et conserve le jeton', () => {
    service.connecter('awa', 'Secret2026').subscribe();
    http.expectOne(`${environment.apiUrl}/connexion`).flush(REPONSE_SESSION);

    expect(service.estConnecte()).toBe(true);
    expect(service.hotel()?.designation).toBe('Hôtel Test');
    expect(service.abonnement()?.etat).toBe('ESSAI');
    expect(service.aLeRole(RoleUtilisateur.GERANT)).toBe(true);
    expect(service.aLeRole(RoleUtilisateur.COMPTABLE)).toBe(false);
    expect(jetons.lire()).toBe('1|abc');
  });

  it('restaure la session au démarrage si un jeton est conservé', () => {
    jetons.enregistrer('1|abc', REPONSE_SESSION.expiration);
    let resultat: boolean | undefined;

    service.restaurerSession().subscribe((valeur) => (resultat = valeur));
    http.expectOne(`${environment.apiUrl}/moi`).flush({ utilisateur: REPONSE_SESSION.utilisateur, hotel: REPONSE_SESSION.hotel });

    expect(resultat).toBe(true);
    expect(service.utilisateur()?.login).toBe('awa');
  });

  it('ferme la session si le jeton conservé est refusé', () => {
    jetons.enregistrer('1|perime', REPONSE_SESSION.expiration);
    let resultat: boolean | undefined;

    service.restaurerSession().subscribe((valeur) => (resultat = valeur));
    http.expectOne(`${environment.apiUrl}/moi`).flush({ message: 'Non connecté' }, { status: 401, statusText: 'Unauthorized' });

    expect(resultat).toBe(false);
    expect(service.estConnecte()).toBe(false);
    expect(jetons.lire()).toBeNull();
  });

  it("n'appelle pas le serveur au démarrage sans jeton", () => {
    service.restaurerSession().subscribe();
    http.expectNone(`${environment.apiUrl}/moi`);
  });

  it('ignore un jeton expiré', () => {
    jetons.enregistrer('1|abc', new Date(Date.now() - 1000).toISOString());
    expect(jetons.lire()).toBeNull();
  });

  it('se déconnecte localement même si le serveur ne répond pas', () => {
    service.connecter('awa', 'Secret2026').subscribe();
    http.expectOne(`${environment.apiUrl}/connexion`).flush(REPONSE_SESSION);

    service.deconnecter();
    http.expectOne(`${environment.apiUrl}/deconnexion`).flush(null, { status: 0, statusText: 'Unknown Error' });

    expect(service.estConnecte()).toBe(false);
    expect(jetons.lire()).toBeNull();
  });
});
