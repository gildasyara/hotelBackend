import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, map, of, tap } from 'rxjs';

import { SituationAbonnement } from '../models/abonnement';
import { RoleUtilisateur } from '../models/enums';
import { DonneesInscription, Hotel, ReponseMoi, ReponseSession, Utilisateur } from '../models/session';
import { ApiService } from './api.service';
import { JetonService } from './jeton.service';

/**
 * Session de l'utilisateur : connexion, inscription, déconnexion,
 * et état courant (utilisateur + hôtel) exposé sous forme de signaux.
 */
@Injectable({ providedIn: 'root' })
export class AuthentificationService {
  private readonly api = inject(ApiService);
  private readonly jetonService = inject(JetonService);
  private readonly router = inject(Router);

  private readonly utilisateurCourant = signal<Utilisateur | null>(null);
  private readonly hotelCourant = signal<Hotel | null>(null);
  private readonly abonnementCourant = signal<SituationAbonnement | null>(null);

  readonly utilisateur = this.utilisateurCourant.asReadonly();
  readonly hotel = this.hotelCourant.asReadonly();
  /** Situation de l'abonnement de l'hôtel (M7) : bandeau d'avertissement, consultation seule. */
  readonly abonnement = this.abonnementCourant.asReadonly();
  readonly estConnecte = computed(() => this.utilisateurCourant() !== null);

  connecter(login: string, motDePasse: string): Observable<Utilisateur> {
    return this.api
      .post<ReponseSession>('connexion', { login, motDePasse })
      .pipe(tap((reponse) => this.ouvrirSession(reponse)), map((reponse) => reponse.utilisateur));
  }

  inscrire(donnees: DonneesInscription): Observable<Utilisateur> {
    return this.api
      .post<ReponseSession>('inscription', donnees)
      .pipe(tap((reponse) => this.ouvrirSession(reponse)), map((reponse) => reponse.utilisateur));
  }

  /** Révoque le jeton côté serveur (si possible), puis retourne à la page de connexion. */
  deconnecter(): void {
    const finir = () => {
      this.fermerSession();
      void this.router.navigate(['/connexion']);
    };

    if (!this.jetonService.lire()) {
      finir();
      return;
    }
    this.api.post('deconnexion', {}).subscribe({ next: finir, error: finir });
  }

  /**
   * Au démarrage de l'application : si un jeton est conservé, recharge l'utilisateur et son hôtel.
   * Ne renvoie jamais d'erreur (un jeton invalide ferme simplement la session).
   */
  restaurerSession(): Observable<boolean> {
    if (!this.jetonService.lire()) {
      return of(false);
    }
    return this.api.get<ReponseMoi>('moi').pipe(
      tap((reponse) => {
        this.utilisateurCourant.set(reponse.utilisateur);
        this.hotelCourant.set(reponse.hotel);
        this.abonnementCourant.set(reponse.abonnement);
      }),
      map(() => true),
      catchError(() => {
        this.fermerSession();
        return of(false);
      }),
    );
  }

  /** Efface la session locale, sans appeler le serveur (jeton expiré ou révoqué). */
  fermerSession(): void {
    this.jetonService.supprimer();
    this.utilisateurCourant.set(null);
    this.hotelCourant.set(null);
    this.abonnementCourant.set(null);
  }

  /** Après la consultation de la page Abonnement : met à jour le bandeau. */
  mettreAJourAbonnement(abonnement: SituationAbonnement): void {
    this.abonnementCourant.set(abonnement);
  }

  /** Après le changement de son mot de passe dans « Mon compte » : il n'est plus provisoire. */
  marquerMotDePasseChoisi(): void {
    this.utilisateurCourant.update((utilisateur) => (utilisateur ? { ...utilisateur, motDePasseProvisoire: false } : null));
  }

  /** Après une modification des informations de l'hôtel (M2) : met à jour la session affichée. */
  mettreAJourHotel(hotel: Hotel): void {
    this.hotelCourant.set(hotel);
  }

  aLeRole(...roles: RoleUtilisateur[]): boolean {
    const utilisateur = this.utilisateurCourant();
    return utilisateur !== null && roles.includes(utilisateur.role);
  }

  private ouvrirSession(reponse: ReponseSession): void {
    this.jetonService.enregistrer(reponse.jeton, reponse.expiration);
    this.utilisateurCourant.set(reponse.utilisateur);
    this.hotelCourant.set(reponse.hotel);
    this.abonnementCourant.set(reponse.abonnement);
  }
}
