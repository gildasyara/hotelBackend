import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { StatutReservation } from '../../core/models/enums';
import { ReservationService } from './reservation.service';

describe('ReservationService', () => {
  let service: ReservationService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(ReservationService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it("n'envoie que les filtres renseignés", () => {
    service.lister({ recherche: ' ', statut: null, du: '', page: 1 }).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/reservations`);
    expect(requete.request.params.keys()).toEqual([]);
    requete.flush({ data: [], meta: { current_page: 1, per_page: 25, total: 0, last_page: 1 } });
  });

  it('transmet le statut et la période', () => {
    service.lister({ statut: StatutReservation.CONFIRMEE, du: '2027-01-01', au: '2027-01-31', page: 2 }).subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/reservations`);
    expect(requete.request.params.get('statut')).toBe('CONFIRMEE');
    expect(requete.request.params.get('du')).toBe('2027-01-01');
    expect(requete.request.params.get('au')).toBe('2027-01-31');
    expect(requete.request.params.get('page')).toBe('2');
    requete.flush({ data: [], meta: { current_page: 2, per_page: 25, total: 0, last_page: 1 } });
  });

  it('cherche les chambres libres en ignorant la réservation modifiée', () => {
    service
      .chambresDisponibles({ dateArriveePrevue: '2027-01-10', dateDepartPrevue: '2027-01-13', nombrePersonnes: 2, idReservation: 7 })
      .subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/reservations/chambres-disponibles`);
    expect(requete.request.params.get('nombrePersonnes')).toBe('2');
    expect(requete.request.params.get('idReservation')).toBe('7');
    requete.flush([]);
  });

  it('annule par PATCH', () => {
    service.annuler(7).subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/reservations/7/annuler`);
    expect(requete.request.method).toBe('PATCH');
    requete.flush({});
  });
});
