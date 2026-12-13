import { provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { libelleLimite } from '../../core/models/abonnement';
import { ModePaiement } from '../../core/models/enums';
import { jetonInterceptor } from '../../core/interceptors/jeton.interceptor';
import { JetonService, espaceDeLaRequete } from '../../core/services/jeton.service';
import { AbonnementService } from './abonnement.service';

describe('AbonnementService', () => {
  let service: AbonnementService;
  let http: HttpTestingController;
  let jetons: JetonService;

  beforeEach(() => {
    localStorage.clear();
    TestBed.configureTestingModule({
      providers: [provideHttpClient(withInterceptors([jetonInterceptor])), provideHttpClientTesting()],
    });
    service = TestBed.inject(AbonnementService);
    http = TestBed.inject(HttpTestingController);
    jetons = TestBed.inject(JetonService);
  });

  afterEach(() => {
    http.verify();
    localStorage.clear();
  });

  it("envoie le jeton de l'hôtel à l'API de l'hôtel et celui de l'administrateur à /admin", () => {
    const demain = new Date(Date.now() + 86_400_000).toISOString();
    jetons.enregistrer('jeton-hotel', demain);
    jetons.enregistrer('jeton-admin', demain, 'admin');

    service.lire().subscribe();
    service.listerHotels().subscribe();

    expect(http.expectOne(`${environment.apiUrl}/abonnement`).request.headers.get('Authorization')).toBe(
      'Bearer jeton-hotel',
    );
    expect(http.expectOne(`${environment.apiUrl}/admin/hotels`).request.headers.get('Authorization')).toBe(
      'Bearer jeton-admin',
    );
  });

  it("enregistre le paiement d'un hôtel", () => {
    service
      .enregistrerPaiement(4, { idFormule: 2, nombreMois: 3, montant: 105000, modePaiement: ModePaiement.ORANGE_MONEY, reference: null })
      .subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/admin/hotels/4/paiements`);
    expect(requete.request.method).toBe('POST');
    expect(requete.request.body.nombreMois).toBe(3);
    requete.flush({});
  });

  it("modifie le prix et les limites d'une formule", () => {
    service.modifierFormule(2, { prixMensuel: 40000, nombreChambresMax: null, nombreUtilisateursMax: 6 }).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/admin/formules/2`);
    expect(requete.request.method).toBe('PUT');
    expect(requete.request.body).toEqual({ prixMensuel: 40000, nombreChambresMax: null, nombreUtilisateursMax: 6 });
    requete.flush({});
  });

  it("réinitialise le mot de passe d'un gérant", () => {
    service.reinitialiserMotDePasse(4, 7).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/admin/hotels/4/utilisateurs/7/reinitialiser-mot-de-passe`);
    expect(requete.request.method).toBe('POST');
    requete.flush({ login: 'gerant', motDePasseProvisoire: 'Ab3dEf5hJk' });
  });

  it("suspend un hôtel", () => {
    service.suspendre(4).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/admin/hotels/4/suspendre`);
    expect(requete.request.method).toBe('PATCH');
    requete.flush({});
  });
});

describe('outils des abonnements', () => {
  it("reconnaît les appels de l'espace administrateur", () => {
    expect(espaceDeLaRequete('/api/admin/hotels')).toBe('admin');
    expect(espaceDeLaRequete('/api/admin')).toBe('admin');
    expect(espaceDeLaRequete('/api/abonnement')).toBe('hotel');
    expect(espaceDeLaRequete('/api/administration-hotel')).toBe('hotel');
  });

  it('affiche les limites de la formule', () => {
    expect(libelleLimite(12, 15)).toBe('12 / 15');
    expect(libelleLimite(40, null)).toBe('40 / illimité');
  });
});
