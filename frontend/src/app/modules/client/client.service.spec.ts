import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { TypePiece } from '../../core/models/enums';
import { PaginateurFrancais } from '../../shared/paginateur/paginateur-francais';
import { ClientService } from './client.service';

describe('ClientService', () => {
  let service: ClientService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(ClientService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it("n'envoie que les paramètres utiles", () => {
    service.lister({ recherche: '   ', page: 1 }).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/clients`);
    expect(requete.request.params.keys()).toEqual([]);
    requete.flush({ data: [], meta: { current_page: 1, per_page: 25, total: 0, last_page: 1 } });
  });

  it('transmet la recherche, la page et la taille de page', () => {
    service.lister({ recherche: ' Kaboré ', page: 3, parPage: 50 }).subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/clients`);
    expect(requete.request.params.get('recherche')).toBe('Kaboré');
    expect(requete.request.params.get('page')).toBe('3');
    expect(requete.request.params.get('parPage')).toBe('50');
    requete.flush({ data: [], meta: { current_page: 3, per_page: 50, total: 0, last_page: 1 } });
  });

  it('crée un client par POST', () => {
    const donnees = {
      nomPrenom: 'Awa Kaboré',
      dateNaissance: null,
      lieuNaissance: null,
      nationalite: 'Burkinabè',
      profession: null,
      adresse: null,
      telephone: null,
      typePiece: TypePiece.CNIB,
      numeroPiece: 'B123',
      dateDelivrancePiece: null,
      lieuDelivrancePiece: null,
    };
    service.creer(donnees).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/clients`);
    expect(requete.request.method).toBe('POST');
    expect(requete.request.body).toEqual(donnees);
    requete.flush({});
  });
});

describe('PaginateurFrancais', () => {
  const paginateur = new PaginateurFrancais();

  it('affiche la plage en français', () => {
    expect(paginateur.getRangeLabel(0, 25, 30)).toBe('1 – 25 sur 30');
    expect(paginateur.getRangeLabel(1, 25, 30)).toBe('26 – 30 sur 30');
    expect(paginateur.getRangeLabel(0, 25, 0)).toBe('0 sur 0');
  });
});
