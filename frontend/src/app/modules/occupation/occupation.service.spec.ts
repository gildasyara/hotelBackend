import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { ModePaiement, StatutReservation } from '../../core/models/enums';
import { Reservation, peutArriver } from '../../core/models/reservation';
import { OccupationService } from './occupation.service';

describe('OccupationService', () => {
  let service: OccupationService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(OccupationService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('filtre les séjours en cours', () => {
    service.lister({ statut: 'EN_COURS', recherche: ' ' }).subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/occupations`);
    expect(requete.request.params.keys()).toEqual(['statut']);
    expect(requete.request.params.get('statut')).toBe('EN_COURS');
    requete.flush({ data: [], meta: { current_page: 1, per_page: 25, total: 0, last_page: 1 } });
  });

  it('enregistre le départ avec le solde', () => {
    service.partir(4, 70000, ModePaiement.ORANGE_MONEY).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/occupations/4/depart`);
    expect(requete.request.method).toBe('POST');
    expect(requete.request.body).toEqual({ montant: 70000, modePaiement: 'ORANGE_MONEY' });
    requete.flush({});
  });

  it('télécharge la facture en binaire', () => {
    service.document(4, 'facture').subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/occupations/4/facture`);
    expect(requete.request.responseType).toBe('blob');
    requete.flush(new Blob(['%PDF']));
  });
});

describe('peutArriver', () => {
  const reservation = {
    modifiable: true,
    statut: StatutReservation.CONFIRMEE,
    dateArriveePrevue: '2027-01-10',
    dateDepartPrevue: '2027-01-13',
  } as Reservation;

  it("accepte l'arrivée entre la date prévue et la veille du départ", () => {
    expect(peutArriver(reservation, '2027-01-09')).toBe(false);
    expect(peutArriver(reservation, '2027-01-10')).toBe(true);
    expect(peutArriver(reservation, '2027-01-12')).toBe(true);
    expect(peutArriver(reservation, '2027-01-13')).toBe(false);
    expect(peutArriver({ ...reservation, modifiable: false }, '2027-01-10')).toBe(false);
  });
});
