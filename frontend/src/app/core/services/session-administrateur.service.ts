import { Injectable, computed, inject, signal } from '@angular/core';
import { Router } from '@angular/router';
import { Observable, catchError, map, of, tap } from 'rxjs';

import { Administrateur, ReponseSessionAdministrateur } from '../models/abonnement';
import { ApiService } from './api.service';
import { JetonService } from './jeton.service';

/**
 * Session de l'administrateur de la plateforme (M7), indépendante de celle des hôtels.
 */
@Injectable({ providedIn: 'root' })
export class SessionAdministrateurService {
  private readonly api = inject(ApiService);
  private readonly jetonService = inject(JetonService);
  private readonly router = inject(Router);

  private readonly administrateurCourant = signal<Administrateur | null>(null);

  readonly administrateur = this.administrateurCourant.asReadonly();
  readonly estConnecte = computed(() => this.administrateurCourant() !== null);

  connecter(login: string, motDePasse: string): Observable<Administrateur> {
    return this.api.post<ReponseSessionAdministrateur>('admin/connexion', { login, motDePasse }).pipe(
      tap((reponse) => {
        this.jetonService.enregistrer(reponse.jeton, reponse.expiration, 'admin');
        this.administrateurCourant.set(reponse.administrateur);
      }),
      map((reponse) => reponse.administrateur),
    );
  }

  /** Recharge l'administrateur si un jeton est conservé (rafraîchissement de page). */
  restaurerSession(): Observable<boolean> {
    if (this.estConnecte()) {
      return of(true);
    }
    if (!this.jetonService.lire('admin')) {
      return of(false);
    }
    return this.api.get<{ administrateur: Administrateur }>('admin/moi').pipe(
      tap((reponse) => this.administrateurCourant.set(reponse.administrateur)),
      map(() => true),
      catchError(() => {
        this.fermerSession();
        return of(false);
      }),
    );
  }

  deconnecter(): void {
    const finir = () => {
      this.fermerSession();
      void this.router.navigate(['/admin/connexion']);
    };
    this.api.post('admin/deconnexion', {}).subscribe({ next: finir, error: finir });
  }

  fermerSession(): void {
    this.jetonService.supprimer('admin');
    this.administrateurCourant.set(null);
  }
}
