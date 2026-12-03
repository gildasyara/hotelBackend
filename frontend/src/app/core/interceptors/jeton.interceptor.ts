import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';

import { JetonService } from '../services/jeton.service';

/**
 * Ajoute automatiquement l'en-tête "Authorization: Bearer <jeton>"
 * et "Accept: application/json" à chaque appel vers l'API.
 */
export const jetonInterceptor: HttpInterceptorFn = (requete, suivant) => {
  const jeton = inject(JetonService).lire();
  const enTetes: Record<string, string> = { Accept: 'application/json' };
  if (jeton) {
    enTetes['Authorization'] = `Bearer ${jeton}`;
  }
  return suivant(requete.clone({ setHeaders: enTetes }));
};
