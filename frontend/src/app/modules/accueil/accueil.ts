import { Component, OnInit, inject, signal } from '@angular/core';

import { ApiService } from '../../core/services/api.service';

interface EtatApi {
  application: string;
  statut: string;
}

/**
 * Page d'accueil provisoire (M0) : vérifie que l'API Laravel répond
 * et que le CORS est correctement configuré.
 */
@Component({
  selector: 'app-accueil',
  templateUrl: './accueil.html',
  styleUrl: './accueil.scss',
})
export class Accueil implements OnInit {
  private readonly api = inject(ApiService);

  protected readonly etatApi = signal<EtatApi | null>(null);
  protected readonly erreur = signal<string | null>(null);

  ngOnInit(): void {
    this.api.get<EtatApi>('ping').subscribe({
      next: (reponse) => this.etatApi.set(reponse),
      error: () => this.erreur.set("L'API ne répond pas (backend lancé ? CORS ?)"),
    });
  }
}
