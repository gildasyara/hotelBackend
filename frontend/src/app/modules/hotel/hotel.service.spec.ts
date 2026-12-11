import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';

import { environment } from '../../../environments/environment';
import { StatutSociete } from '../../core/models/enums';
import { Hotel } from '../../core/models/session';
import { AuthentificationService } from '../../core/services/authentification.service';
import { HotelService } from './hotel.service';

const HOTEL: Hotel = {
  idSociete: 1,
  designation: 'Hôtel La Paix',
  telephone: '25300000',
  email: null,
  adresse: null,
  entete: null,
  possedeLogo: false,
  statut: StatutSociete.ACTIVE,
  dateInscription: null,
};

describe('HotelService', () => {
  let service: HotelService;
  let authentification: AuthentificationService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([])] });
    service = TestBed.inject(HotelService);
    authentification = TestBed.inject(AuthentificationService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it("met à jour l'hôtel de la session après modification", () => {
    service
      .modifier({ designation: 'Hôtel La Paix', telephone: '25300000', email: null, adresse: null, entete: null })
      .subscribe();
    http.expectOne(`${environment.apiUrl}/hotel`).flush(HOTEL);

    expect(authentification.hotel()?.designation).toBe('Hôtel La Paix');
  });

  it("ne télécharge pas de logo quand l'hôtel n'en a pas", () => {
    authentification.mettreAJourHotel(HOTEL);
    service.chargerLogo();

    http.expectNone(`${environment.apiUrl}/hotel/logo`);
    expect(service.urlLogo()).toBeNull();
  });

  it('envoie le logo en multipart sous le champ « logo »', () => {
    const fichier = new File(['png'], 'logo.png', { type: 'image/png' });
    service.envoyerLogo(fichier).subscribe();

    const envoi = http.expectOne(`${environment.apiUrl}/hotel/logo`);
    expect(envoi.request.method).toBe('POST');
    expect((envoi.request.body as FormData).get('logo')).toBe(fichier);
    envoi.flush({ ...HOTEL, possedeLogo: true });

    // Après l'envoi, le logo est relu pour être affiché.
    const lecture = http.expectOne(`${environment.apiUrl}/hotel/logo`);
    expect(lecture.request.method).toBe('GET');
    lecture.flush(new Blob(['png'], { type: 'image/png' }));
    expect(authentification.hotel()?.possedeLogo).toBe(true);
  });
});
