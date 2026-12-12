import { provideHttpClient } from '@angular/common/http';
import { HttpTestingController, provideHttpClientTesting } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';

import { environment } from '../../../environments/environment';
import { estAligneADroite, formaterValeurEtat } from '../../core/models/etat';
import { EtatService } from './etat.service';

describe('EtatService', () => {
  let service: EtatService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({ providers: [provideHttpClient(), provideHttpClientTesting()] });
    service = TestBed.inject(EtatService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('demande les recettes de la période', () => {
    service.lire('recettes', { du: '2026-12-01', au: '2026-12-12' }).subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/etats/recettes`);
    expect(requete.request.params.get('du')).toBe('2026-12-01');
    expect(requete.request.params.get('au')).toBe('2026-12-12');
    expect(requete.request.params.has('format')).toBe(false);
    requete.flush({});
  });

  it("envoie la date des clients présents seulement si elle est choisie", () => {
    service.lire('clients-presents', {}).subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/etats/clients-presents`);
    expect(requete.request.params.keys()).toEqual([]);
    requete.flush({});
  });

  it("exporte en Excel, en binaire", () => {
    service.exporter('sejours', { du: '2026-12-01', au: '2026-12-31' }, 'xlsx').subscribe();
    const requete = http.expectOne((r) => r.url === `${environment.apiUrl}/etats/sejours`);
    expect(requete.request.params.get('format')).toBe('xlsx');
    expect(requete.request.responseType).toBe('blob');
    requete.flush(new Blob(['PK']));
  });

  it('nomme les fichiers comme l’API', () => {
    expect(service.nomFichier('recettes', { du: '2026-12-01', au: '2026-12-31' }, 'pdf')).toBe(
      'recettes-2026-12-01-au-2026-12-31.pdf',
    );
    expect(service.nomFichier('clients-presents', { date: '2026-12-12' }, 'xlsx')).toBe(
      'clients-presents-2026-12-12.xlsx',
    );
  });
});

describe('formaterValeurEtat', () => {
  // Intl sépare les milliers par une espace insécable : on la remplace pour comparer.
  const formater = (valeur: string | number | null, type: Parameters<typeof formaterValeurEtat>[1]) =>
    formaterValeurEtat(valeur, type).replace(/\s/g, ' ');

  it('formate les montants, les nombres et les dates', () => {
    expect(formater(125000, 'montant')).toBe('125 000 F');
    expect(formater(-20000, 'montant')).toBe('-20 000 F');
    expect(formater(3, 'nombre')).toBe('3');
    expect(formater('2026-12-05', 'date')).toBe('05/12/2026');
    expect(formater('2026-12-05 09:30', 'dateHeure')).toBe('05/12/2026 09:30');
    expect(formater('Total', 'texte')).toBe('Total');
  });

  it('laisse vides les valeurs absentes', () => {
    expect(formater(null, 'montant')).toBe('');
    expect(formater('', 'date')).toBe('');
  });

  it('aligne à droite les nombres et les montants', () => {
    expect(estAligneADroite('montant')).toBe(true);
    expect(estAligneADroite('nombre')).toBe(true);
    expect(estAligneADroite('date')).toBe(false);
  });
});
