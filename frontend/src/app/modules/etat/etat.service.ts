import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { Etat, FormatEtat, TableauDeBord } from '../../core/models/etat';
import { ApiService } from '../../core/services/api.service';

/** États disponibles ; recettes et séjours : gérant et comptable. */
export type CodeEtat = 'recettes' | 'sejours' | 'clients-presents';

/** Période (recettes, séjours) ou date (clients présents), au format AAAA-MM-JJ. */
export interface CriteresEtat {
  du?: string;
  au?: string;
  date?: string;
}

/**
 * Appels à l'API du tableau de bord et des états (module M6).
 */
@Injectable({ providedIn: 'root' })
export class EtatService {
  private readonly api = inject(ApiService);

  tableauDeBord(): Observable<TableauDeBord> {
    return this.api.get<TableauDeBord>('tableau-de-bord');
  }

  lire(code: CodeEtat, criteres: CriteresEtat): Observable<Etat> {
    return this.api.get<Etat>(`etats/${code}`, this.parametres(code, criteres));
  }

  /** PDF ou classeur Excel de l'état. */
  exporter(code: CodeEtat, criteres: CriteresEtat, format: FormatEtat): Observable<Blob> {
    return this.api.fichier(`etats/${code}`, this.parametres(code, criteres).set('format', format));
  }

  /** Nom du fichier enregistré, identique à celui proposé par l'API. */
  nomFichier(code: CodeEtat, criteres: CriteresEtat, format: FormatEtat): string {
    const suffixe = code === 'clients-presents' ? criteres.date ?? 'du-jour' : `${criteres.du}-au-${criteres.au}`;
    return `${code}-${suffixe}.${format}`;
  }

  private parametres(code: CodeEtat, criteres: CriteresEtat): HttpParams {
    let params = new HttpParams();
    if (code === 'clients-presents') {
      if (criteres.date) {
        params = params.set('date', criteres.date);
      }
    } else {
      params = params.set('du', criteres.du ?? '').set('au', criteres.au ?? '');
    }
    return params;
  }
}
