import { Injectable } from '@angular/core';

/**
 * Stockage du jeton Sanctum (Bearer token) côté navigateur.
 * Sera utilisé par le module M1 (authentification).
 */
@Injectable({ providedIn: 'root' })
export class JetonService {
  private static readonly CLE_JETON = 'gestionHotelJeton';

  lire(): string | null {
    return localStorage.getItem(JetonService.CLE_JETON);
  }

  enregistrer(jeton: string): void {
    localStorage.setItem(JetonService.CLE_JETON, jeton);
  }

  supprimer(): void {
    localStorage.removeItem(JetonService.CLE_JETON);
  }
}
