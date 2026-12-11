import { Injectable } from '@angular/core';
import { MatPaginatorIntl } from '@angular/material/paginator';

/**
 * Textes du paginateur Angular Material en français.
 * À fournir dans le composant qui affiche une liste paginée :
 *   providers: [{ provide: MatPaginatorIntl, useClass: PaginateurFrancais }]
 */
@Injectable()
export class PaginateurFrancais extends MatPaginatorIntl {
  override itemsPerPageLabel = 'Par page :';
  override nextPageLabel = 'Page suivante';
  override previousPageLabel = 'Page précédente';
  override firstPageLabel = 'Première page';
  override lastPageLabel = 'Dernière page';

  override getRangeLabel = (page: number, taillePage: number, total: number): string => {
    if (total === 0 || taillePage === 0) {
      return `0 sur ${total}`;
    }
    const debut = page * taillePage + 1;
    const fin = Math.min(debut + taillePage - 1, total);
    return `${debut} – ${fin} sur ${total}`;
  };
}
