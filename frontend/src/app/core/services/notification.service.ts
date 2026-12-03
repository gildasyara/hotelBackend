import { Injectable, inject } from '@angular/core';
import { MatSnackBar } from '@angular/material/snack-bar';

/**
 * Messages courts affichés en bas de l'écran (succès, erreurs).
 */
@Injectable({ providedIn: 'root' })
export class NotificationService {
  private static readonly DUREE_SUCCES_MS = 3000;
  private static readonly DUREE_ERREUR_MS = 6000;

  private readonly snackBar = inject(MatSnackBar);

  succes(message: string): void {
    this.snackBar.open(message, 'OK', {
      duration: NotificationService.DUREE_SUCCES_MS,
      panelClass: 'notification-succes',
    });
  }

  erreur(message: string): void {
    this.snackBar.open(message, 'Fermer', {
      duration: NotificationService.DUREE_ERREUR_MS,
      panelClass: 'notification-erreur',
    });
  }
}
