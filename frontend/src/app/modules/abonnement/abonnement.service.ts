import { HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import {
  DonneesFormule,
  DonneesPaiementEnLigne,
  DonneesPaiementAbonnement,
  FicheHotelAdmin,
  FormuleAdmin,
  HotelAdmin,
  MotDePasseProvisoire,
  PageAbonnement,
  ReponseModificationFormule,
  ReponsePaiementEnLigne,
  SituationAbonnement,
} from '../../core/models/abonnement';
import { ApiService } from '../../core/services/api.service';

/**
 * Appels à l'API des abonnements (module M7) : page du gérant et espace administrateur.
 */
@Injectable({ providedIn: 'root' })
export class AbonnementService {
  private readonly api = inject(ApiService);

  /** Abonnement de l'hôtel connecté (gérant). */
  lire(): Observable<PageAbonnement> {
    return this.api.get<PageAbonnement>('abonnement');
  }

  /** Paiement en ligne par le gérant, avec le code OTP généré sur son téléphone. */
  payerEnLigne(donnees: DonneesPaiementEnLigne): Observable<ReponsePaiementEnLigne> {
    return this.api.post<ReponsePaiementEnLigne>('abonnement/paiement-en-ligne', donnees);
  }

  // --- Espace administrateur ------------------------------------------------

  listerHotels(recherche = ''): Observable<HotelAdmin[]> {
    const texte = recherche.trim();
    return this.api.get<HotelAdmin[]>('admin/hotels', texte ? new HttpParams().set('recherche', texte) : undefined);
  }

  lireHotel(idSociete: number): Observable<FicheHotelAdmin> {
    return this.api.get<FicheHotelAdmin>(`admin/hotels/${idSociete}`);
  }

  /** Formules, du moins cher au plus cher, avec le nombre d'hôtels qui les utilisent. */
  formules(): Observable<FormuleAdmin[]> {
    return this.api.get<FormuleAdmin[]>('admin/formules');
  }

  /** Prix et limites d'une formule ; renvoie aussi les hôtels qui dépassent déjà ses limites. */
  modifierFormule(idFormule: number, donnees: DonneesFormule): Observable<ReponseModificationFormule> {
    return this.api.put<ReponseModificationFormule>(`admin/formules/${idFormule}`, donnees);
  }

  enregistrerPaiement(idSociete: number, donnees: DonneesPaiementAbonnement): Observable<{ situation: SituationAbonnement }> {
    return this.api.post<{ situation: SituationAbonnement }>(`admin/hotels/${idSociete}/paiements`, donnees);
  }

  annulerPaiement(idSociete: number, idPaiementAbonnement: number): Observable<{ situation: SituationAbonnement }> {
    return this.api.delete<{ situation: SituationAbonnement }>(`admin/hotels/${idSociete}/paiements/${idPaiementAbonnement}`);
  }

  /** Gérant bloqué : génère un mot de passe provisoire, renvoyé une seule fois. */
  reinitialiserMotDePasse(idSociete: number, idUtilisateur: number): Observable<MotDePasseProvisoire> {
    return this.api.post<MotDePasseProvisoire>(
      `admin/hotels/${idSociete}/utilisateurs/${idUtilisateur}/reinitialiser-mot-de-passe`,
      {},
    );
  }

  suspendre(idSociete: number): Observable<HotelAdmin> {
    return this.api.patch<HotelAdmin>(`admin/hotels/${idSociete}/suspendre`, {});
  }

  reactiver(idSociete: number): Observable<HotelAdmin> {
    return this.api.patch<HotelAdmin>(`admin/hotels/${idSociete}/reactiver`, {});
  }
}
