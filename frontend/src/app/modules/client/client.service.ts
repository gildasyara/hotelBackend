import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { Client } from '../../core/models/client';
import { TypePiece } from '../../core/models/enums';
import { PageApi } from '../../core/models/page';
import { ApiService } from '../../core/services/api.service';

/** Données envoyées pour créer ou modifier un client (dates au format AAAA-MM-JJ). */
export interface DonneesClient {
  nomPrenom: string;
  dateNaissance: string | null;
  lieuNaissance: string | null;
  nationalite: string | null;
  profession: string | null;
  adresse: string | null;
  telephone: string | null;
  typePiece: TypePiece;
  numeroPiece: string;
  dateDelivrancePiece: string | null;
  lieuDelivrancePiece: string | null;
}

/** Paramètres de la liste des clients. */
export interface RechercheClient {
  recherche?: string;
  /** Numéro de page, à partir de 1. */
  page?: number;
  parPage?: number;
}

/**
 * Appels à l'API des clients (module M3).
 */
@Injectable({ providedIn: 'root' })
export class ClientService {
  private readonly api = inject(ApiService);

  lister(parametres: RechercheClient = {}): Observable<PageApi<Client>> {
    let params = new HttpParams();
    const recherche = parametres.recherche?.trim();
    if (recherche) {
      params = params.set('recherche', recherche);
    }
    if (parametres.page && parametres.page > 1) {
      params = params.set('page', parametres.page);
    }
    if (parametres.parPage) {
      params = params.set('parPage', parametres.parPage);
    }
    return this.api.get<PageApi<Client>>('clients', params);
  }

  lire(idClient: number): Observable<Client> {
    return this.api.get<Client>(`clients/${idClient}`);
  }

  creer(donnees: DonneesClient): Observable<Client> {
    return this.api.post<Client>('clients', donnees);
  }

  modifier(idClient: number, donnees: DonneesClient): Observable<Client> {
    return this.api.put<Client>(`clients/${idClient}`, donnees);
  }

  supprimer(idClient: number): Observable<unknown> {
    return this.api.delete(`clients/${idClient}`);
  }
}
