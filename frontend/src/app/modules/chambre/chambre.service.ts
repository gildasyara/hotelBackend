import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { CategorieChambre, Chambre } from '../../core/models/chambre';
import { EtatChambre } from '../../core/models/enums';
import { ApiService } from '../../core/services/api.service';

/** Données envoyées pour créer ou modifier une chambre. */
export interface DonneesChambre {
  numeroChambre: string;
  idCategorieChambre: number;
  nombreLits: number;
  capacite: number;
  climatisation: boolean;
  television: boolean;
  ventile: boolean;
  prix: number;
  /** Seulement à la création (Libre par défaut). */
  etat?: EtatChambre;
}

/** Filtres de la liste des chambres. */
export interface FiltresChambre {
  idCategorieChambre?: number | null;
  etat?: EtatChambre | null;
}

/**
 * Appels à l'API des catégories et des chambres (module M2).
 */
@Injectable({ providedIn: 'root' })
export class ChambreService {
  private readonly api = inject(ApiService);

  // --- Catégories -----------------------------------------------------

  listerCategories(): Observable<CategorieChambre[]> {
    return this.api.get<CategorieChambre[]>('categories');
  }

  creerCategorie(designation: string): Observable<CategorieChambre> {
    return this.api.post<CategorieChambre>('categories', { designation });
  }

  modifierCategorie(idCategorieChambre: number, designation: string): Observable<CategorieChambre> {
    return this.api.put<CategorieChambre>(`categories/${idCategorieChambre}`, { designation });
  }

  supprimerCategorie(idCategorieChambre: number): Observable<unknown> {
    return this.api.delete(`categories/${idCategorieChambre}`);
  }

  // --- Chambres -------------------------------------------------------

  listerChambres(filtres: FiltresChambre = {}): Observable<Chambre[]> {
    let params = new HttpParams();
    if (filtres.idCategorieChambre) {
      params = params.set('idCategorieChambre', filtres.idCategorieChambre);
    }
    if (filtres.etat) {
      params = params.set('etat', filtres.etat);
    }
    return this.api.get<Chambre[]>('chambres', params);
  }

  creerChambre(donnees: DonneesChambre): Observable<Chambre> {
    return this.api.post<Chambre>('chambres', donnees);
  }

  modifierChambre(idChambre: number, donnees: DonneesChambre): Observable<Chambre> {
    return this.api.put<Chambre>(`chambres/${idChambre}`, donnees);
  }

  changerEtat(idChambre: number, etat: EtatChambre): Observable<Chambre> {
    return this.api.patch<Chambre>(`chambres/${idChambre}/etat`, { etat });
  }

  supprimerChambre(idChambre: number): Observable<unknown> {
    return this.api.delete(`chambres/${idChambre}`);
  }
}
