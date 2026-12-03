import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { ApiService } from '../../core/services/api.service';
import { RoleUtilisateur } from '../../core/models/enums';
import { Utilisateur } from '../../core/models/session';

/** Données envoyées pour créer ou modifier un utilisateur. */
export interface DonneesUtilisateur {
  nomPrenom: string;
  login: string;
  role: RoleUtilisateur;
  actif: boolean;
  /** Obligatoire à la création ; en modification, renseigné seulement pour réinitialiser. */
  motDePasse?: string;
  confirmationMotDePasse?: string;
}

/**
 * Appels à l'API de gestion des utilisateurs (réservée au gérant).
 */
@Injectable({ providedIn: 'root' })
export class UtilisateurService {
  private readonly api = inject(ApiService);

  lister(): Observable<Utilisateur[]> {
    return this.api.get<Utilisateur[]>('utilisateurs');
  }

  creer(donnees: DonneesUtilisateur): Observable<Utilisateur> {
    return this.api.post<Utilisateur>('utilisateurs', donnees);
  }

  modifier(idUtilisateur: number, donnees: DonneesUtilisateur): Observable<Utilisateur> {
    return this.api.put<Utilisateur>(`utilisateurs/${idUtilisateur}`, donnees);
  }
}
