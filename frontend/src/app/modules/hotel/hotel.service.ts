import { Injectable, inject, signal } from '@angular/core';
import { Observable, tap } from 'rxjs';

import { Hotel } from '../../core/models/session';
import { ApiService } from '../../core/services/api.service';
import { AuthentificationService } from '../../core/services/authentification.service';

/** Informations modifiables de l'hôtel (le logo est envoyé à part). */
export interface DonneesHotel {
  designation: string;
  telephone: string;
  email: string | null;
  adresse: string | null;
  entete: string | null;
}

/** Taille maximale du logo, identique à LogoRequest::TAILLE_MAX_KO côté backend. */
export const TAILLE_MAX_LOGO_OCTETS = 2048 * 1024;

/** Formats de logo acceptés par l'API. */
export const TYPES_LOGO = ['image/png', 'image/jpeg', 'image/webp'];

/**
 * Informations et logo de l'hôtel de l'utilisateur connecté.
 *
 * Le logo n'est pas une adresse publique : il est téléchargé avec le jeton de connexion,
 * puis affiché via une adresse locale au navigateur (urlLogo).
 */
@Injectable({ providedIn: 'root' })
export class HotelService {
  private readonly api = inject(ApiService);
  private readonly authentification = inject(AuthentificationService);

  private readonly urlLogoCourante = signal<string | null>(null);

  /** Adresse affichable du logo (balise img), ou null s'il n'y en a pas. */
  readonly urlLogo = this.urlLogoCourante.asReadonly();

  /** Relit les informations de l'hôtel et met la session à jour. */
  lire(): Observable<Hotel> {
    return this.api.get<Hotel>('hotel').pipe(tap((hotel) => this.authentification.mettreAJourHotel(hotel)));
  }

  modifier(donnees: DonneesHotel): Observable<Hotel> {
    return this.api.put<Hotel>('hotel', donnees).pipe(tap((hotel) => this.authentification.mettreAJourHotel(hotel)));
  }

  envoyerLogo(fichier: File): Observable<Hotel> {
    const formulaire = new FormData();
    formulaire.append('logo', fichier);

    return this.api.post<Hotel>('hotel/logo', formulaire).pipe(
      tap((hotel) => {
        this.authentification.mettreAJourHotel(hotel);
        this.chargerLogo();
      }),
    );
  }

  supprimerLogo(): Observable<Hotel> {
    return this.api.delete<Hotel>('hotel/logo').pipe(
      tap((hotel) => {
        this.authentification.mettreAJourHotel(hotel);
        this.definirUrlLogo(null);
      }),
    );
  }

  /**
   * Télécharge le logo de l'hôtel courant (s'il en a un) pour l'afficher.
   * Pas avec un mot de passe provisoire : le serveur refuserait (il est rechargé après le changement).
   */
  chargerLogo(): void {
    if (!this.authentification.hotel()?.possedeLogo || this.authentification.utilisateur()?.motDePasseProvisoire) {
      this.definirUrlLogo(null);
      return;
    }

    this.api.fichier('hotel/logo').subscribe({
      next: (image) => this.definirUrlLogo(URL.createObjectURL(image)),
      error: () => this.definirUrlLogo(null),
    });
  }

  /** Remplace l'adresse du logo en libérant la précédente (mémoire du navigateur). */
  private definirUrlLogo(url: string | null): void {
    const ancienne = this.urlLogoCourante();
    if (ancienne) {
      URL.revokeObjectURL(ancienne);
    }
    this.urlLogoCourante.set(url);
  }
}
