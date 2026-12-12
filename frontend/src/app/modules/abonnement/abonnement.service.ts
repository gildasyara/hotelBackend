import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import {
  DonneesPaiementAbonnement,
  FicheHotelAdmin,
  Formule,
  HotelAdmin,
  PageAbonnement,
  SituationAbonnement,
} from '../../core/models/abonnement';
import { ApiService } from '../../core/services/api.service';

/**
 * Appels à l'API des abonnements (module M7) : page du gérant et espace administrateur.
 */
@Injectable({ providedIn: 'root' })
export class AbonnementService {
  private readonly api = inject(ApiService);

  /** Abonnement de l'hôtel connecté (gérant). */
  lire(): Observable<PageAbonnement> {
    return this.api.get<PageAbonnement>('abonnement');
  }

  // --- Espace administrateur ------------------------------------------------

  listerHotels(recherche = ''): Observable<HotelAdmin[]> {
    const texte = recherche.trim();
    return this.api.get<HotelAdmin[]>('admin/hotels', texte ? new HttpParams().set('recherche', texte) : undefined);
  }

  lireHotel(idSociete: number): Observable<FicheHotelAdmin> {
    return this.api.get<FicheHotelAdmin>(`admin/hotels/${idSociete}`);
  }

  formules(): Observable<Formule[]> {
    return this.api.get<Formule[]>('admin/formules');
  }

  enregistrerPaiement(idSociete: number, donnees: DonneesPaiementAbonnement): Observable<{ situation: SituationAbonnement }> {
    return this.api.post<{ situation: SituationAbonnement }>(`admin/hotels/${idSociete}/paiements`, donnees);
  }

  annulerPaiement(idSociete: number, idPaiementAbonnement: number): Observable<{ situation: SituationAbonnement }> {
    return this.api.delete<{ situation: SituationAbonnement }>(`admin/hotels/${idSociete}/paiements/${idPaiementAbonnement}`);
  }

  suspendre(idSociete: number): Observable<HotelAdmin> {
    return this.api.patch<HotelAdmin>(`admin/hotels/${idSociete}/suspendre`, {});
  }

  reactiver(idSociete: number): Observable<HotelAdmin> {
    return this.api.patch<HotelAdmin>(`admin/hotels/${idSociete}/reactiver`, {});
  }
}
