import { Component, input } from '@angular/core';

import { ColonneEtat, LigneEtat, estAligneADroite, formaterValeurEtat } from '../../../core/models/etat';

/**
 * Un tableau d'état (détail ou synthèse) : colonnes typées, lignes, puis lignes de total.
 * Le même rendu que le PDF, à partir des données JSON de l'API.
 */
@Component({
  selector: 'app-etat-tableau',
  templateUrl: './etat-tableau.html',
  styleUrl: './etat-tableau.scss',
})
export class EtatTableau {
  readonly colonnes = input.required<ColonneEtat[]>();
  readonly lignes = input.required<LigneEtat[]>();
  readonly totaux = input<LigneEtat[]>([]);
  readonly messageVide = input('Aucune donnée.');

  protected readonly formater = formaterValeurEtat;
  protected readonly aDroite = estAligneADroite;
}
