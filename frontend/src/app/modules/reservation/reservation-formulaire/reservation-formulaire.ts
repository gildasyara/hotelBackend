import { DecimalPipe } from '@angular/common';
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed, toSignal } from '@angular/core/rxjs-interop';
import { AbstractControl, NonNullableFormBuilder, ReactiveFormsModule, ValidationErrors, Validators } from '@angular/forms';
import { MatAutocompleteModule } from '@angular/material/autocomplete';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialog, MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatSelectModule } from '@angular/material/select';
import { MatTooltipModule } from '@angular/material/tooltip';
import { EMPTY, catchError, debounceTime, distinctUntilChanged, filter, map, merge, of, switchMap } from 'rxjs';

import { Chambre } from '../../../core/models/chambre';
import { Client } from '../../../core/models/client';
import { ModePaiement } from '../../../core/models/enums';
import { LIBELLES_MODE_PAIEMENT, Reservation } from '../../../core/models/reservation';
import { ajouterJours, aujourdHui, nombreNuits } from '../../../shared/dates/dates';
import { FENETRE_FORMULAIRE } from '../../../shared/fenetre/fenetre';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { ClientFormulaire } from '../../client/client-formulaire/client-formulaire';
import { ClientService } from '../../client/client.service';
import { DonneesReservation, ReservationService } from '../reservation.service';

/** Données de la fenêtre : la réservation à modifier, ou des valeurs proposées pour une nouvelle. */
export interface DonneesFormulaireReservation {
  reservation: Reservation | null;
  /** Depuis le planning : chambre et date d'arrivée de la case choisie. */
  prerempli?: { chambre?: Chambre; dateArriveePrevue?: string };
}

const DELAI_RECHERCHE_MS = 300;

/** Le champ client doit contenir un client choisi dans la liste, pas un texte libre. */
function clientChoisi(controle: AbstractControl): ValidationErrors | null {
  const valeur = controle.value as Client | string | null;
  return valeur && typeof valeur === 'object' ? null : { clientNonChoisi: true };
}

/**
 * Fenêtre de création / modification d'une réservation (gérant, réceptionniste).
 *
 * - Le client se recherche par nom, téléphone ou pièce ; il peut être créé sans quitter la fenêtre.
 * - Seules les chambres libres sur les dates et assez grandes sont proposées.
 * - Le prix de la nuitée reprend celui de la chambre et peut être remisé.
 * - Nuitées, montant total et reste à payer sont calculés (puis recalculés par l'API).
 */
@Component({
  selector: 'app-reservation-formulaire',
  imports: [
    DecimalPipe,
    ReactiveFormsModule,
    MatAutocompleteModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatSelectModule,
    MatTooltipModule,
  ],
  templateUrl: './reservation-formulaire.html',
  styleUrl: './reservation-formulaire.scss',
})
export class ReservationFormulaire implements OnInit {
  private readonly reservationService = inject(ReservationService);
  private readonly clientService = inject(ClientService);
  private readonly fenetre = inject(MatDialogRef<ReservationFormulaire, Reservation>);
  private readonly dialogue = inject(MatDialog);
  private readonly fb = inject(NonNullableFormBuilder);
  private readonly destroyRef = inject(DestroyRef);

  private readonly donnees = inject<DonneesFormulaireReservation>(MAT_DIALOG_DATA);
  protected readonly reservation = this.donnees.reservation;
  protected readonly estCreation = this.reservation === null;
  protected readonly modesPaiement = Object.values(ModePaiement).map((mode) => ({
    valeur: mode,
    libelle: LIBELLES_MODE_PAIEMENT[mode],
  }));

  /**
   * Arrivée au plus tôt : aujourd'hui. En modification, une arrivée déjà passée
   * (client en retard) peut être conservée.
   */
  protected readonly arriveeMin =
    this.reservation && this.reservation.dateArriveePrevue < aujourdHui()
      ? this.reservation.dateArriveePrevue
      : aujourdHui();

  private readonly arriveeInitiale =
    this.reservation?.dateArriveePrevue ?? this.donnees.prerempli?.dateArriveePrevue ?? aujourdHui();

  protected readonly formulaire = this.fb.group({
    // Le nom du champ est celui de l'API pour y afficher ses erreurs ; il contient le client choisi.
    idClient: this.fb.control<Client | string>(this.reservation?.client ?? '', clientChoisi),
    dateArriveePrevue: [this.arriveeInitiale, Validators.required],
    heureArriveePrevue: [this.reservation?.heureArriveePrevue ?? ''],
    dateDepartPrevue: [this.reservation?.dateDepartPrevue ?? ajouterJours(this.arriveeInitiale, 1), Validators.required],
    heureDepartPrevue: [this.reservation?.heureDepartPrevue ?? ''],
    nombrePersonnes: [this.reservation?.nombrePersonnes ?? 1, [Validators.required, Validators.min(1), Validators.max(20)]],
    idChambre: this.fb.control<number | null>(
      this.reservation?.idChambre ?? this.donnees.prerempli?.chambre?.idChambre ?? null,
      Validators.required,
    ),
    prixNuitee: this.fb.control<number | null>(this.reservation?.prixNuitee ?? null, [
      Validators.required,
      Validators.min(0),
    ]),
    avancePayee: this.fb.control<number | null>(this.reservation?.avancePayee ?? 0, Validators.min(0)),
    modePaiement: this.fb.control<ModePaiement | null>(this.reservation?.modePaiement ?? null),
  });

  protected readonly suggestionsClients = signal<Client[]>([]);
  protected readonly chambres = signal<Chambre[]>([]);
  protected readonly chargementChambres = signal(false);
  /** Chambre demandée (planning, réservation modifiée) qui n'est plus libre sur les dates choisies. */
  protected readonly chambreRetiree = signal<string | null>(null);
  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  private readonly valeurs = toSignal(this.formulaire.valueChanges.pipe(map(() => this.formulaire.getRawValue())), {
    initialValue: this.formulaire.getRawValue(),
  });

  /** Récapitulatif affiché en bas du formulaire. */
  protected readonly nuitees = computed(() => {
    const { dateArriveePrevue, dateDepartPrevue } = this.valeurs();
    return Math.max(0, nombreNuits(dateArriveePrevue, dateDepartPrevue));
  });
  protected readonly montantTotal = computed(() => this.nuitees() * (Number(this.valeurs().prixNuitee) || 0));
  protected readonly avance = computed(() => Number(this.valeurs().avancePayee) || 0);
  protected readonly resteAPayer = computed(() => this.montantTotal() - this.avance());
  protected readonly departMin = computed(() => ajouterJours(this.valeurs().dateArriveePrevue || aujourdHui(), 1));

  ngOnInit(): void {
    // Recherche de clients pendant la frappe
    this.formulaire.controls.idClient.valueChanges
      .pipe(
        filter((valeur): valeur is string => typeof valeur === 'string'),
        map((texte) => texte.trim()),
        debounceTime(DELAI_RECHERCHE_MS),
        distinctUntilChanged(),
        switchMap((texte) =>
          texte.length < 2
            ? of([])
            : this.clientService.lister({ recherche: texte, parPage: 10 }).pipe(
                map((page) => page.data),
                catchError(() => EMPTY),
              ),
        ),
        takeUntilDestroyed(this.destroyRef),
      )
      .subscribe((clients) => this.suggestionsClients.set(clients));

    // Chambres libres : rechargées quand les dates ou le nombre de personnes changent
    const { dateArriveePrevue, dateDepartPrevue, nombrePersonnes } = this.formulaire.controls;
    merge(dateArriveePrevue.valueChanges, dateDepartPrevue.valueChanges, nombrePersonnes.valueChanges)
      .pipe(debounceTime(DELAI_RECHERCHE_MS), takeUntilDestroyed(this.destroyRef))
      .subscribe(() => this.chargerChambres());

    this.chargerChambres();
  }

  protected afficherClient(client: Client | string | null): string {
    if (!client || typeof client === 'string') {
      return client ?? '';
    }
    return client.numeroPiece ? `${client.nomPrenom} · ${client.numeroPiece}` : client.nomPrenom;
  }

  protected nouveauClient(): void {
    const saisie = this.formulaire.controls.idClient.value;
    this.dialogue
      .open<ClientFormulaire, Client | null, Client>(ClientFormulaire, {
        ...FENETRE_FORMULAIRE,
        data: null,
      })
      .afterClosed()
      .subscribe((client) => {
        if (client) {
          this.formulaire.controls.idClient.setValue(client);
        } else if (typeof saisie === 'string') {
          this.formulaire.controls.idClient.setValue(saisie);
        }
      });
  }

  /** Choix d'une chambre par l'utilisateur : le prix proposé devient celui de la chambre. */
  protected chambreChoisie(idChambre: number): void {
    const chambre = this.chambres().find((c) => c.idChambre === idChambre);
    if (chambre) {
      this.formulaire.controls.prixNuitee.setValue(chambre.prix);
    }
  }

  protected libelleChambre(chambre: Chambre): string {
    const categorie = chambre.categorie ? ` · ${chambre.categorie.designation}` : '';
    return `${chambre.numeroChambre}${categorie} · ${chambre.capacite} pers.`;
  }

  protected enregistrer(): void {
    const valeurs = this.formulaire.getRawValue();
    const avance = Number(valeurs.avancePayee) || 0;
    const controleMode = this.formulaire.controls.modePaiement;

    if (avance > 0 && !valeurs.modePaiement) {
      controleMode.setErrors({ required: true });
      controleMode.markAsTouched();
    }

    if (this.formulaire.invalid || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    const donnees: DonneesReservation = {
      idClient: (valeurs.idClient as Client).idClient,
      idChambre: valeurs.idChambre as number,
      dateArriveePrevue: valeurs.dateArriveePrevue,
      heureArriveePrevue: valeurs.heureArriveePrevue || null,
      dateDepartPrevue: valeurs.dateDepartPrevue,
      heureDepartPrevue: valeurs.heureDepartPrevue || null,
      nombrePersonnes: Number(valeurs.nombrePersonnes),
      prixNuitee: Number(valeurs.prixNuitee),
      avancePayee: avance,
      modePaiement: avance > 0 ? valeurs.modePaiement : null,
    };

    const requete = this.reservation
      ? this.reservationService.modifier(this.reservation.idReservation, donnees)
      : this.reservationService.creer(donnees);

    requete.subscribe({
      next: (reservation) => this.fenetre.close(reservation),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
        // La disponibilité a pu changer entre-temps (autre réceptionniste) : on rafraîchit la liste.
        this.chargerChambres();
      },
    });
  }

  private chargerChambres(): void {
    const { dateArriveePrevue, dateDepartPrevue, nombrePersonnes } = this.formulaire.getRawValue();
    if (!dateArriveePrevue || !dateDepartPrevue || nombreNuits(dateArriveePrevue, dateDepartPrevue) < 1) {
      this.chambres.set([]);
      return;
    }

    this.chargementChambres.set(true);
    this.reservationService
      .chambresDisponibles({
        dateArriveePrevue,
        dateDepartPrevue,
        nombrePersonnes: Math.max(1, Number(nombrePersonnes) || 1),
        idReservation: this.reservation?.idReservation,
      })
      .pipe(takeUntilDestroyed(this.destroyRef))
      .subscribe({
        next: (chambres) => {
          this.chambres.set(chambres);
          this.chargementChambres.set(false);
          this.verifierChambreChoisie(chambres);
        },
        error: () => this.chargementChambres.set(false),
      });
  }

  /** Si la chambre choisie n'est plus libre (ou trop petite), on la retire et on prévient. */
  private verifierChambreChoisie(chambres: Chambre[]): void {
    const controle = this.formulaire.controls.idChambre;
    const idChambre = controle.value;
    if (idChambre === null) {
      return;
    }

    const chambre = chambres.find((c) => c.idChambre === idChambre);
    if (chambre) {
      this.chambreRetiree.set(null);
      // Nouvelle réservation depuis le planning : prix de la chambre proposé.
      if (this.formulaire.controls.prixNuitee.value === null) {
        this.formulaire.controls.prixNuitee.setValue(chambre.prix);
      }
      return;
    }

    const connue = [this.reservation?.chambre, this.donnees.prerempli?.chambre].find((c) => c?.idChambre === idChambre);
    const nom = connue ? `La chambre ${connue.numeroChambre}` : 'La chambre choisie';
    this.chambreRetiree.set(`${nom} n'est pas disponible pour ces dates ou ce nombre de personnes.`);
    controle.setValue(null);
  }
}
