import { HttpErrorResponse, HttpStatusCode } from '@angular/common/http';
import { Component, DestroyRef, OnInit, computed, inject, input, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { MatButtonModule } from '@angular/material/button';
import { MatButtonToggleModule } from '@angular/material/button-toggle';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { Subject, catchError, of, switchMap, tap } from 'rxjs';

import { RoleUtilisateur } from '../../../core/models/enums';
import { Etat, FormatEtat } from '../../../core/models/etat';
import { ErreurApi } from '../../../core/models/session';
import { AuthentificationService } from '../../../core/services/authentification.service';
import { ajouterJours, aujourdHui } from '../../../shared/dates/dates';
import { ouvrirPdf, telechargerFichier } from '../../../shared/fichiers/fichiers';
import { EtatTableau } from '../etat-tableau/etat-tableau';
import { CodeEtat, CriteresEtat, EtatService } from '../etat.service';

interface ChoixEtat {
  code: CodeEtat;
  libelle: string;
  aide: string;
  /** Rôles autorisés ; absent = tous. Doivent correspondre à routes/api.php. */
  roles?: RoleUtilisateur[];
}

const ETATS: ChoixEtat[] = [
  {
    code: 'recettes',
    libelle: 'Recettes',
    aide: "L'argent encaissé sur la période : versements des séjours, remboursements et avances de réservation.",
    roles: [RoleUtilisateur.GERANT, RoleUtilisateur.COMPTABLE],
  },
  {
    code: 'sejours',
    libelle: 'Séjours',
    aide: 'Les séjours présents à un moment de la période, avec les montants versés et restant dus.',
    roles: [RoleUtilisateur.GERANT, RoleUtilisateur.COMPTABLE],
  },
  {
    code: 'clients-presents',
    libelle: 'Clients présents',
    aide: 'Le registre des clients hébergés la nuit choisie, chambre par chambre.',
  },
];

/** Raccourcis de période. */
type Raccourci = 'jour' | 'mois' | 'moisPrecedent';

/**
 * États imprimables (M6) : affichage à l'écran, impression en PDF, export Excel.
 * Le réceptionniste ne voit que le registre des clients présents.
 */
@Component({
  selector: 'app-etat-page',
  imports: [
    EtatTableau,
    MatButtonModule,
    MatButtonToggleModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatProgressBarModule,
  ],
  templateUrl: './etat-page.html',
  styleUrl: './etat-page.scss',
})
export class EtatPage implements OnInit {
  private readonly etatService = inject(EtatService);
  private readonly authentification = inject(AuthentificationService);
  private readonly destroyRef = inject(DestroyRef);

  /** État ouvert au chargement (?etat=recettes), lien du tableau de bord. */
  readonly etat = input<string>();

  protected readonly choix = computed(() =>
    ETATS.filter((choix) => !choix.roles || this.authentification.aLeRole(...choix.roles)),
  );
  protected readonly code = signal<CodeEtat>('clients-presents');
  protected readonly choixCourant = computed(() => ETATS.find((choix) => choix.code === this.code()) ?? ETATS[2]);
  protected readonly parPeriode = computed(() => this.code() !== 'clients-presents');

  protected readonly aujourdHui = aujourdHui();
  protected readonly du = signal(debutDuMois(this.aujourdHui));
  protected readonly au = signal(this.aujourdHui);
  protected readonly date = signal(this.aujourdHui);

  protected readonly resultat = signal<Etat | null>(null);
  protected readonly chargement = signal(false);
  protected readonly erreur = signal<string | null>(null);

  /** Critères de l'état affiché : les exports reprennent exactement ce qui est à l'écran. */
  private criteresAffiches: CriteresEtat = {};
  private readonly demandes = new Subject<{ code: CodeEtat; criteres: CriteresEtat }>();

  ngOnInit(): void {
    const demande = this.choix().find((choix) => choix.code === this.etat());
    this.code.set(demande?.code ?? this.choix()[0].code);

    this.demandes
      .pipe(
        tap(() => {
          this.chargement.set(true);
          this.erreur.set(null);
        }),
        switchMap(({ code, criteres }) =>
          this.etatService.lire(code, criteres).pipe(
            tap(() => (this.criteresAffiches = criteres)),
            catchError((erreur: unknown) => {
              this.erreur.set(messageErreur(erreur));
              return of(null);
            }),
          ),
        ),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((etat) => {
        this.resultat.set(etat);
        this.chargement.set(false);
      });

    this.afficher();
  }

  protected choisir(code: CodeEtat): void {
    this.code.set(code);
    this.resultat.set(null);
    this.afficher();
  }

  protected appliquer(raccourci: Raccourci): void {
    const jour = this.aujourdHui;
    switch (raccourci) {
      case 'jour':
        this.du.set(jour);
        this.au.set(jour);
        break;
      case 'mois':
        this.du.set(debutDuMois(jour));
        this.au.set(jour);
        break;
      case 'moisPrecedent': {
        const finMoisPrecedent = ajouterJours(debutDuMois(jour), -1);
        this.du.set(debutDuMois(finMoisPrecedent));
        this.au.set(finMoisPrecedent);
        break;
      }
    }
    this.afficher();
  }

  protected afficher(): void {
    const criteres: CriteresEtat = this.parPeriode() ? { du: this.du(), au: this.au() } : { date: this.date() };
    this.demandes.next({ code: this.code(), criteres });
  }

  protected exporter(format: FormatEtat): void {
    const code = this.code();
    const requete = this.etatService.exporter(code, this.criteresAffiches, format);
    const nom = this.etatService.nomFichier(code, this.criteresAffiches, format);
    if (format === 'pdf') {
      ouvrirPdf(requete, nom);
    } else {
      telechargerFichier(requete, nom);
    }
  }

  /** Valeur d'un champ date ; vide (saisie incomplète) = valeur inchangée. */
  protected lireDate(evenement: Event): string {
    return (evenement.target as HTMLInputElement).value;
  }
}

function debutDuMois(date: string): string {
  return `${date.slice(0, 7)}-01`;
}

/** Premier message d'erreur de saisie renvoyé par l'API (période trop longue, date future...). */
function messageErreur(erreur: unknown): string {
  if (erreur instanceof HttpErrorResponse && erreur.status === HttpStatusCode.UnprocessableEntity) {
    const corps = erreur.error as ErreurApi | null;
    const premiere = corps?.errors ? Object.values(corps.errors)[0]?.[0] : undefined;
    return premiere ?? corps?.message ?? 'Vérifiez les dates choisies.';
  }
  return "L'état n'a pas pu être chargé.";
}
