import { DatePipe } from '@angular/common';
import { Component, inject } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogModule } from '@angular/material/dialog';
import { MatIconModule } from '@angular/material/icon';

import { Client } from '../../../core/models/client';

/** Données de la fiche : le client, et si l'utilisateur peut le modifier. */
export interface DonneesFicheClient {
  client: Client;
  peutModifier: boolean;
}

/** Résultat de la fiche : « modifier » si l'utilisateur demande la modification. */
export type ActionFicheClient = 'modifier' | undefined;

/**
 * Fiche d'un client en lecture (tous les rôles), avec son historique.
 */
@Component({
  selector: 'app-client-fiche',
  imports: [DatePipe, MatButtonModule, MatDialogModule, MatIconModule],
  templateUrl: './client-fiche.html',
  styleUrl: './client-fiche.scss',
})
export class ClientFiche {
  protected readonly donnees = inject<DonneesFicheClient>(MAT_DIALOG_DATA);
  protected readonly client = this.donnees.client;
}
