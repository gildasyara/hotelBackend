import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { ReponseCreationSauvegarde, ReponseRestauration, Sauvegarde } from '../../core/models/sauvegarde';
import { ApiService } from '../../core/services/api.service';

/**
 * Appels à l'API des sauvegardes (module M8).
 * Le gérant télécharge une sauvegarde de son hôtel ; l'administrateur sauvegarde et restaure.
 */
@Injectable({ providedIn: 'root' })
export class SauvegardeService {
  private readonly api = inject(ApiService);

  /** Gérant : sauvegarde immédiate de son hôtel, reçue en fichier .zip. */
  telechargerMonHotel(): Observable<Blob> {
    return this.api.fichier('sauvegarde');
  }

  // --- Administrateur : sauvegardes d'un hôtel ------------------------------

  lister(idSociete: number): Observable<Sauvegarde[]> {
    return this.api.get<Sauvegarde[]>(`admin/hotels/${idSociete}/sauvegardes`);
  }

  creer(idSociete: number): Observable<ReponseCreationSauvegarde> {
    return this.api.post<ReponseCreationSauvegarde>(`admin/hotels/${idSociete}/sauvegardes`, {});
  }

  telecharger(idSociete: number, nom: string): Observable<Blob> {
    return this.api.fichier(`admin/hotels/${idSociete}/sauvegardes/${nom}`);
  }

  /** confirmation : nom exact de l'hôtel, vérifié aussi par le serveur. */
  restaurer(idSociete: number, nom: string, confirmation: string): Observable<ReponseRestauration> {
    return this.api.post<ReponseRestauration>(`admin/hotels/${idSociete}/sauvegardes/${nom}/restaurer`, { confirmation });
  }

  // --- Administrateur : base centrale ---------------------------------------

  listerCentrale(): Observable<Sauvegarde[]> {
    return this.api.get<Sauvegarde[]>('admin/sauvegardes');
  }

  creerCentrale(): Observable<ReponseCreationSauvegarde> {
    return this.api.post<ReponseCreationSauvegarde>('admin/sauvegardes', {});
  }

  telechargerCentrale(nom: string): Observable<Blob> {
    return this.api.fichier(`admin/sauvegardes/${nom}`);
  }
}

/** Nom proposé pour enregistrer une sauvegarde : sauvegarde_<sujet>_<nom du fichier>. */
export function nomFichierSauvegarde(sujet: string, nom: string): string {
  const texte = sujet
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '');
  return `sauvegarde_${texte || 'hotel'}_${nom}`;
}
