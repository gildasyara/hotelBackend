import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { ModePaiement, MoyenTransport } from '../../core/models/enums';
import { Occupation } from '../../core/models/occupation';
import { PageApi } from '../../core/models/page';
import { ApiService } from '../../core/services/api.service';

/** Informations du séjour, communes à l'arrivée et à la modification. */
export interface DonneesSejour {
  nombreNuitees: number;
  nombrePersonnes: number;
  /** Arrivée : absent = prix de la réservation ou de la chambre. */
  prixNuitee: number | null;
  provenance: string | null;
  destination: string | null;
  motif: string | null;
  moyenTransport: MoyenTransport | null;
  immatriculation: string | null;
}

/** Arrivée d'un client (check-in). */
export interface DonneesArrivee extends DonneesSejour {
  idReservation: number | null;
  /** Ignoré avec une réservation (client de la réservation). */
  idClient: number | null;
  idChambre: number;
  montantVerse: number;
  modePaiement: ModePaiement | null;
}

export type StatutSejour = 'EN_COURS' | 'TERMINE';

export interface RechercheOccupation {
  statut?: StatutSejour | null;
  recherche?: string;
  page?: number;
  parPage?: number;
}

/** Documents PDF d'un séjour. */
export type DocumentSejour = 'facture' | 'fiche-police';

/**
 * Appels à l'API des séjours (module M5).
 */
@Injectable({ providedIn: 'root' })
export class OccupationService {
  private readonly api = inject(ApiService);

  lister(parametres: RechercheOccupation = {}): Observable<PageApi<Occupation>> {
    let params = new HttpParams();
    const recherche = parametres.recherche?.trim();
    if (parametres.statut) {
      params = params.set('statut', parametres.statut);
    }
    if (recherche) {
      params = params.set('recherche', recherche);
    }
    if (parametres.page && parametres.page > 1) {
      params = params.set('page', parametres.page);
    }
    if (parametres.parPage) {
      params = params.set('parPage', parametres.parPage);
    }
    return this.api.get<PageApi<Occupation>>('occupations', params);
  }

  lire(idOccupation: number): Observable<Occupation> {
    return this.api.get<Occupation>(`occupations/${idOccupation}`);
  }

  arriver(donnees: DonneesArrivee): Observable<Occupation> {
    return this.api.post<Occupation>('occupations', donnees);
  }

  modifier(idOccupation: number, donnees: DonneesSejour): Observable<Occupation> {
    return this.api.put<Occupation>(`occupations/${idOccupation}`, donnees);
  }

  encaisser(idOccupation: number, montant: number, modePaiement: ModePaiement): Observable<Occupation> {
    return this.api.post<Occupation>(`occupations/${idOccupation}/paiements`, { montant, modePaiement });
  }

  supprimerPaiement(idOccupation: number, idPaiementOccupation: number): Observable<Occupation> {
    return this.api.delete<Occupation>(`occupations/${idOccupation}/paiements/${idPaiementOccupation}`);
  }

  /** Départ ; un dernier versement (le solde) peut être encaissé en même temps. */
  partir(idOccupation: number, montant: number, modePaiement: ModePaiement | null): Observable<Occupation> {
    return this.api.post<Occupation>(`occupations/${idOccupation}/depart`, { montant, modePaiement });
  }

  document(idOccupation: number, document: DocumentSejour): Observable<Blob> {
    return this.api.fichier(`occupations/${idOccupation}/${document}`);
  }
}
