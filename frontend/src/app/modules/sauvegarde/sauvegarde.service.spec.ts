import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';

import { environment } from '../../../environments/environment';
import { erreurInterceptor } from '../../core/interceptors/erreur.interceptor';
import { libelleTaille } from '../../core/models/sauvegarde';
import { NotificationService } from '../../core/services/notification.service';
import { SauvegardeService, nomFichierSauvegarde } from './sauvegarde.service';

describe('SauvegardeService', () => {
  let service: SauvegardeService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(SauvegardeService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('télécharge la sauvegarde de l’hôtel du gérant', () => {
    service.telechargerMonHotel().subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/sauvegarde`);
    expect(requete.request.responseType).toBe('blob');
    requete.flush(new Blob(['zip']));
  });

  it('restaure une sauvegarde avec le nom de l’hôtel en confirmation', () => {
    service.restaurer(4, '2026-12-12_020000_AUTOMATIQUE.zip', 'Hôtel Test').subscribe();
    const requete = http.expectOne(`${environment.apiUrl}/admin/hotels/4/sauvegardes/2026-12-12_020000_AUTOMATIQUE.zip/restaurer`);
    expect(requete.request.method).toBe('POST');
    expect(requete.request.body).toEqual({ confirmation: 'Hôtel Test' });
    requete.flush({});
  });
});

describe('outils des sauvegardes', () => {
  it('affiche une taille lisible', () => {
    expect(libelleTaille(512)).toBe('512 o');
    expect(libelleTaille(12_698)).toBe('12,4 Ko');
    expect(libelleTaille(3_355_443)).toBe('3,2 Mo');
  });

  it('propose un nom de fichier sans accents ni espaces', () => {
    expect(nomFichierSauvegarde('Hôtel Les Palmiers', '2026-12-12.zip')).toBe('sauvegarde_hotel-les-palmiers_2026-12-12.zip');
    expect(nomFichierSauvegarde('***', 'x.zip')).toBe('sauvegarde_hotel_x.zip');
  });
});

describe('erreurInterceptor et téléchargements', () => {
  it('affiche le message du serveur reçu à la place d’un fichier', async () => {
    const erreurs: string[] = [];
    TestBed.configureTestingModule({
      providers: [
        provideHttpClient(withInterceptors([erreurInterceptor])),
        provideHttpClientTesting(),
        provideRouter([]),
        { provide: NotificationService, useValue: { erreur: (m: string) => erreurs.push(m), succes: () => undefined } },
      ],
    });
    const client = TestBed.inject(HttpClient);
    const http = TestBed.inject(HttpTestingController);

    client.get('/api/sauvegarde', { responseType: 'blob' }).subscribe({ error: () => undefined });
    const message = 'Une sauvegarde ou une restauration est déjà en cours.';
    http
      .expectOne('/api/sauvegarde')
      .flush(new Blob([JSON.stringify({ message })], { type: 'application/json' }), { status: 409, statusText: 'Conflict' });

    await vi.waitFor(() => expect(erreurs).toEqual([message]));
  });
});
