import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { Chambre } from '../../core/models/chambre';
import { ModePaiement, StatutReservation } from '../../core/models/enums';
import { PageApi } from '../../core/models/page';
import { Reservation } from '../../core/models/reservation';
import { ApiService } from '../../core/services/api.service';

/** Données envoyées pour créer ou modifier une réservation. Les montants sont calculés par l'API. */
export interface DonneesReservation {
  idClient: number;
  idChambre: number;
  dateArriveePrevue: string;
  heureArriveePrevue: string | null;
  dateDepartPrevue: string;
  heureDepartPrevue: string | null;
  nombrePersonnes: number;
  /** Absent : prix de la chambre. */
  prixNuitee: number | null;
  avancePayee: number;
  modePaiement: ModePaiement | null;
}

/** Filtres de la liste des réservations. */
export interface RechercheReservation {
  recherche?: string;
  statut?: StatutReservation | null;
  /** Période (AAAA-MM-JJ) : réservations dont le séjour prévu la touche. */
  du?: string | null;
  au?: string | null;
  /** Réservations dont le client peut arriver aujourd'hui. */
  aArriver?: boolean;
  page?: number;
  parPage?: number;
}

/** Recherche des chambres libres sur une période. */
export interface RechercheDisponibilite {
  dateArriveePrevue: string;
  dateDepartPrevue: string;
  nombrePersonnes: number;
  /** En modification : la réservation ne bloque pas sa propre chambre. */
  idReservation?: number | null;
}

/**
 * Appels à l'API des réservations (module M4).
 */
@Injectable({ providedIn: 'root' })
export class ReservationService {
  private readonly api = inject(ApiService);

  lister(parametres: RechercheReservation = {}): Observable<PageApi<Reservation>> {
    let params = new HttpParams();
    const recherche = parametres.recherche?.trim();
    if (recherche) {
      params = params.set('recherche', recherche);
    }
    if (parametres.statut) {
      params = params.set('statut', parametres.statut);
    }
    if (parametres.du) {
      params = params.set('du', parametres.du);
    }
    if (parametres.au) {
      params = params.set('au', parametres.au);
    }
    if (parametres.aArriver) {
      params = params.set('aArriver', 1);
    }
    if (parametres.page && parametres.page > 1) {
      params = params.set('page', parametres.page);
    }
    if (parametres.parPage) {
      params = params.set('parPage', parametres.parPage);
    }
    return this.api.get<PageApi<Reservation>>('reservations', params);
  }

  /** Réservations (hors annulées) qui touchent la période : au plus 62 jours. */
  planning(du: string, au: string): Observable<Reservation[]> {
    return this.api.get<Reservation[]>('reservations/planning', new HttpParams().set('du', du).set('au', au));
  }

  chambresDisponibles(recherche: RechercheDisponibilite): Observable<Chambre[]> {
    let params = new HttpParams()
      .set('dateArriveePrevue', recherche.dateArriveePrevue)
      .set('dateDepartPrevue', recherche.dateDepartPrevue)
      .set('nombrePersonnes', recherche.nombrePersonnes);
    if (recherche.idReservation) {
      params = params.set('idReservation', recherche.idReservation);
    }
    return this.api.get<Chambre[]>('reservations/chambres-disponibles', params);
  }

  lire(idReservation: number): Observable<Reservation> {
    return this.api.get<Reservation>(`reservations/${idReservation}`);
  }

  creer(donnees: DonneesReservation): Observable<Reservation> {
    return this.api.post<Reservation>('reservations', donnees);
  }

  modifier(idReservation: number, donnees: DonneesReservation): Observable<Reservation> {
    return this.api.put<Reservation>(`reservations/${idReservation}`, donnees);
  }

  confirmer(idReservation: number): Observable<Reservation> {
    return this.api.patch<Reservation>(`reservations/${idReservation}/confirmer`, {});
  }

  annuler(idReservation: number): Observable<Reservation> {
    return this.api.patch<Reservation>(`reservations/${idReservation}/annuler`, {});
  }
}
