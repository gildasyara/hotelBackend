import { Injectable } from '@angular/core';

/**
 * Espace auquel appartient un jeton : celui d'un hôtel, ou l'espace administrateur de la plateforme (M7).
 * Les deux sessions sont indépendantes (un administrateur peut aussi tester un hôtel dans le même navigateur).
 */
export type EspaceJeton = 'hotel' | 'admin';

const CLES: Record<EspaceJeton, { jeton: string; expiration: string }> = {
  hotel: { jeton: 'gestionHotelJeton', expiration: 'gestionHotelExpiration' },
  admin: { jeton: 'gestionHotelJetonAdmin', expiration: 'gestionHotelExpirationAdmin' },
};

/**
 * Stockage du jeton Sanctum (Bearer) et de sa date d'expiration dans le navigateur.
 */
@Injectable({ providedIn: 'root' })
export class JetonService {
  /** Jeton encore valide, ou null (absent ou expiré). */
  lire(espace: EspaceJeton = 'hotel'): string | null {
    const jeton = localStorage.getItem(CLES[espace].jeton);
    const expiration = localStorage.getItem(CLES[espace].expiration);

    if (!jeton) {
      return null;
    }
    if (expiration && new Date(expiration).getTime() <= Date.now()) {
      this.supprimer(espace);
      return null;
    }
    return jeton;
  }

  enregistrer(jeton: string, expiration: string, espace: EspaceJeton = 'hotel'): void {
    localStorage.setItem(CLES[espace].jeton, jeton);
    localStorage.setItem(CLES[espace].expiration, expiration);
  }

  supprimer(espace: EspaceJeton = 'hotel'): void {
    localStorage.removeItem(CLES[espace].jeton);
    localStorage.removeItem(CLES[espace].expiration);
  }
}

/** Les appels à /api/admin/... utilisent le jeton de l'administrateur. */
export function espaceDeLaRequete(url: string): EspaceJeton {
  return /\/api\/admin(\/|$)/.test(url) ? 'admin' : 'hotel';
}
