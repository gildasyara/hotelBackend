import { HttpClient, HttpParams } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

import { environment } from '../../../environments/environment';

/**
 * Point d'accès unique vers l'API Laravel.
 * Tous les services métier (clients, réservations...) passeront par ce service.
 */
@Injectable({ providedIn: 'root' })
export class ApiService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = environment.apiUrl;

  get<T>(chemin: string, params?: HttpParams): Observable<T> {
    return this.http.get<T>(`${this.baseUrl}/${chemin}`, { params });
  }

  post<T>(chemin: string, corps: unknown): Observable<T> {
    return this.http.post<T>(`${this.baseUrl}/${chemin}`, corps);
  }

  put<T>(chemin: string, corps: unknown): Observable<T> {
    return this.http.put<T>(`${this.baseUrl}/${chemin}`, corps);
  }

  patch<T>(chemin: string, corps: unknown): Observable<T> {
    return this.http.patch<T>(`${this.baseUrl}/${chemin}`, corps);
  }

  delete<T>(chemin: string): Observable<T> {
    return this.http.delete<T>(`${this.baseUrl}/${chemin}`);
  }

  /** Fichier binaire (image, PDF, Excel...), envoyé avec le jeton comme toute autre requête. */
  fichier(chemin: string, params?: HttpParams): Observable<Blob> {
    return this.http.get(`${this.baseUrl}/${chemin}`, { params, responseType: 'blob' });
  }
}
