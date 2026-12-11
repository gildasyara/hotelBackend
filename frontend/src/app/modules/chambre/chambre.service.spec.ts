import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { ETATS_MANUELS, LIBELLES_ETAT_CHAMBRE } from '../../core/models/chambre';
import { EtatChambre } from '../../core/models/enums';
import { ChambreService } from './chambre.service';

describe('ChambreService', () => {
  let service: ChambreService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(ChambreService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('liste toutes les chambres sans filtre', () => {
    service.listerChambres().subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/chambres`);
    expect(requete.request.params.keys()).toEqual([]);
    requete.flush([]);
  });

  it('transmet les filtres renseignés et ignore les filtres vides', () => {
    service.listerChambres({ idCategorieChambre: 3, etat: EtatChambre.A_NETTOYER }).subscribe();
    http.expectOne(`${environment.apiUrl}/chambres?idCategorieChambre=3&etat=A_NETTOYER`).flush([]);

    service.listerChambres({ idCategorieChambre: null, etat: null }).subscribe();
    http.expectOne(`${environment.apiUrl}/chambres`).flush([]);
  });

  it("change l'état par PATCH", () => {
    service.changerEtat(7, EtatChambre.LIBRE).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/chambres/7/etat`);
    expect(requete.request.method).toBe('PATCH');
    expect(requete.request.body).toEqual({ etat: 'LIBRE' });
    requete.flush({});
  });

  it('crée, modifie et supprime une catégorie', () => {
    service.creerCategorie('VIP').subscribe();
    const creation = http.expectOne(`${environment.apiUrl}/categories`);
    expect(creation.request.method).toBe('POST');
    expect(creation.request.body).toEqual({ designation: 'VIP' });
    creation.flush({});

    service.modifierCategorie(2, 'Suite').subscribe();
    expect(http.expectOne(`${environment.apiUrl}/categories/2`).request.method).toBe('PUT');

    service.supprimerCategorie(2).subscribe();
    expect(http.expectOne(`${environment.apiUrl}/categories/2`).request.method).toBe('DELETE');
  });
});

describe('États des chambres', () => {
  it("« Occupée » n'est jamais proposé au choix manuel", () => {
    expect(ETATS_MANUELS).not.toContain(EtatChambre.OCCUPEE);
    expect(ETATS_MANUELS.length).toBe(3);
  });

  it('chaque état a un libellé en français', () => {
    for (const etat of Object.values(EtatChambre)) {
      expect(LIBELLES_ETAT_CHAMBRE[etat]).toBeTruthy();
    }
    expect(LIBELLES_ETAT_CHAMBRE[EtatChambre.A_NETTOYER]).toBe('À nettoyer');
  });
});
