import { DatePipe } from '@angular/common';
import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { Router } from '@angular/router';

import { EtatAbonnement, HotelAdmin } from '../../../core/models/abonnement';
import { StatutSociete } from '../../../core/models/enums';
import { AbonnementService } from '../../abonnement/abonnement.service';

/** Filtre de la liste : tous, à relancer (fin proche, grâce, expirés) ou suspendus. */
type FiltreHotels = 'tous' | 'aRelancer' | 'suspendus';

/**
 * Espace administrateur : tous les hôtels inscrits et la situation de leur abonnement.
 */
@Component({
  selector: 'app-admin-hotel-liste',
  imports: [DatePipe, MatButtonToggleModule, MatFormFieldModule, MatIconModule, MatInputModule, MatProgressBarModule],
  templateUrl: './admin-hotel-liste.html',
  styleUrl: './admin-hotel-liste.scss',
})
export class AdminHotelListe implements OnInit {
  private readonly abonnementService = inject(AbonnementService);
  private readonly router = inject(Router);

  protected readonly hotels = signal<HotelAdmin[]>([]);
  protected readonly chargement = signal(true);
  protected readonly recherche = signal('');
  protected readonly filtre = signal<FiltreHotels>('tous');

  protected readonly hotelsAffiches = computed(() => {
    const texte = this.recherche().trim().toLowerCase();
    return this.hotels().filter((hotel) => {
      const correspond =
        !texte || `${hotel.designation} ${hotel.gerant ?? ''} ${hotel.telephone ?? ''}`.toLowerCase().includes(texte);
      switch (this.filtre()) {
        case 'aRelancer':
          return correspond && hotel.abonnement.alerte;
        case 'suspendus':
          return correspond && hotel.statut === StatutSociete.SUSPENDUE;
        default:
          return correspond;
      }
    });
  });

  protected readonly nombreARelancer = computed(() => this.hotels().filter((hotel) => hotel.abonnement.alerte).length);

  ngOnInit(): void {
    this.abonnementService.listerHotels().subscribe({
      next: (hotels) => {
        this.hotels.set(hotels);
        this.chargement.set(false);
      },
      error: () => this.chargement.set(false),
    });
  }

  protected ouvrir(hotel: HotelAdmin): void {
    void this.router.navigate(['/admin/hotels', hotel.idSociete]);
  }

  protected classeEtat(etat: EtatAbonnement): string {
    return `etat-abonnement ${etat}`;
  }

  protected estSuspendu(hotel: HotelAdmin): boolean {
    return hotel.statut === StatutSociete.SUSPENDUE;
  }
}
