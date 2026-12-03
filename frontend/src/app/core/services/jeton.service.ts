import { Injectable } from '@angular/core';

/**
 * Stockage du jeton Sanctum (Bearer) et de sa date d'expiration dans le navigateur.
 */
@Injectable({ providedIn: 'root' })
export class JetonService {
  private static readonly CLE_JETON = 'gestionHotelJeton';
  private static readonly CLE_EXPIRATION = 'gestionHotelExpiration';

  /** Jeton encore valide, ou null (absent ou expiré). */
  lire(): string | null {
    const jeton = localStorage.getItem(JetonService.CLE_JETON);
    const expiration = localStorage.getItem(JetonService.CLE_EXPIRATION);

    if (!jeton) {
      return null;
    }
    if (expiration && new Date(expiration).getTime() <= Date.now()) {
      this.supprimer();
      return null;
    }
    return jeton;
  }

  enregistrer(jeton: string, expiration: string): void {
    localStorage.setItem(JetonService.CLE_JETON, jeton);
    localStorage.setItem(JetonService.CLE_EXPIRATION, expiration);
  }

  supprimer(): void {
    localStorage.removeItem(JetonService.CLE_JETON);
    localStorage.removeItem(JetonService.CLE_EXPIRATION);
  }
}
