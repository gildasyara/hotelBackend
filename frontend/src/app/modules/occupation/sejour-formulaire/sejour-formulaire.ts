import { DatePipe, DecimalPipe } from '@angular/common';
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
import { EMPTY, catchError, debounceTime, distinctUntilChanged, filter, map, of, switchMap } from 'rxjs';

import { Chambre } from '../../../core/models/chambre';
import { Client } from '../../../core/models/client';
import { EtatChambre, ModePaiement, MoyenTransport } from '../../../core/models/enums';
import { LIBELLES_MOYEN_TRANSPORT, Occupation } from '../../../core/models/occupation';
import { LIBELLES_MODE_PAIEMENT, Reservation } from '../../../core/models/reservation';
import { ajouterJours, aujourdHui, nombreNuits } from '../../../shared/dates/dates';
import { FENETRE_FORMULAIRE } from '../../../shared/fenetre/fenetre';
import { appliquerErreursServeur, messageErreur } from '../../../shared/formulaire/formulaire';
import { ChambreService } from '../../chambre/chambre.service';
import { ClientFormulaire } from '../../client/client-formulaire/client-formulaire';
import { ClientService } from '../../client/client.service';
import { ReservationService } from '../../reservation/reservation.service';
import { DonneesSejour, OccupationService } from '../occupation.service';

/**
 * Données de la fenêtre :
 * - occupation : modification d'un séjour en cours ;
 * - reservation : arrivée du client de cette réservation ;
 * - rien : arrivée, avec choix d'une réservation du jour ou d'un client sans réservation.
 */
export interface DonneesFormulaireSejour {
  occupation?: Occupation | null;
  reservation?: Reservation | null;
}

const DELAI_RECHERCHE_MS = 300;

function clientChoisi(controle: AbstractControl): ValidationErrors | null {
  const valeur = controle.value as Client | string | null;
  return valeur && typeof valeur === 'object' ? null : { clientNonChoisi: true };
}

/**
 * Fenêtre d'arrivée d'un client (check-in) ou de modification d'un séjour en cours
 * (prolongation, prix, informations de la fiche de police). Gérant et réceptionniste.
 */
@Component({
  selector: 'app-sejour-formulaire',
  imports: [
    DatePipe,
    DecimalPipe,
    ReactiveFormsModule,
    MatAutocompleteModule,
    MatButtonModule,
    MatDialogModule,
    MatFormFieldModule,
    MatIconModule,
    MatInputModule,
    MatSelectModule,
  ],
  templateUrl: './sejour-formulaire.html',
  styleUrl: './sejour-formulaire.scss',
})
export class SejourFormulaire implements OnInit {
  private readonly occupationService = inject(OccupationService);
  private readonly reservationService = inject(ReservationService);
  private readonly chambreService = inject(ChambreService);
  private readonly clientService = inject(ClientService);
  private readonly fenetre = inject(MatDialogRef<SejourFormulaire, Occupation>);
  private readonly dialogue = inject(MatDialog);
  private readonly fb = inject(NonNullableFormBuilder);
  private readonly destroyRef = inject(DestroyRef);

  private readonly donnees = inject<DonneesFormulaireSejour>(MAT_DIALOG_DATA);
  protected readonly occupation = this.donnees.occupation ?? null;
  protected readonly estArrivee = this.occupation === null;
  /** Réservation imposée par l'appelant (bouton « Arrivée » d'une réservation). */
  protected readonly reservationImposee = this.donnees.reservation ?? null;

  protected readonly modesPaiement = Object.values(ModePaiement).map((mode) => ({ valeur: mode, libelle: LIBELLES_MODE_PAIEMENT[mode] }));
  protected readonly moyensTransport = Object.values(MoyenTransport).map((moyen) => ({
    valeur: moyen,
    libelle: LIBELLES_MOYEN_TRANSPORT[moyen],
  }));

  /** Nuits déjà passées : on ne peut pas raccourcir le séjour en dessous. */
  protected readonly nuiteesMin = this.occupation ? Math.max(1, nombreNuits(this.occupation.dateArrivee, aujourdHui())) : 1;
  private readonly dateArrivee = this.occupation?.dateArrivee ?? aujourdHui();

  protected readonly formulaire = this.fb.group({
    idReservation: this.fb.control<number | null>(this.reservationImposee?.idReservation ?? null),
    idClient: this.fb.control<Client | string>(this.reservationImposee?.client ?? '', clientChoisi),
    idChambre: this.fb.control<number | null>(this.reservationImposee?.idChambre ?? this.occupation?.idChambre ?? null, Validators.required),
    nombreNuitees: [this.occupation?.nombreNuitees ?? 1, [Validators.required, Validators.min(this.nuiteesMin), Validators.max(365)]],
    nombrePersonnes: [this.occupation?.nombrePersonnes ?? 1, [Validators.required, Validators.min(1), Validators.max(20)]],
    prixNuitee: this.fb.control<number | null>(this.occupation?.prixNuitee ?? null, [Validators.required, Validators.min(0)]),
    provenance: [this.occupation?.provenance ?? '', Validators.maxLength(100)],
    destination: [this.occupation?.destination ?? '', Validators.maxLength(100)],
    motif: [this.occupation?.motif ?? '', Validators.maxLength(150)],
    moyenTransport: this.fb.control<MoyenTransport | null>(this.occupation?.moyenTransport ?? null),
    immatriculation: [this.occupation?.immatriculation ?? '', Validators.maxLength(30)],
    montantVerse: this.fb.control<number | null>(0, Validators.min(0)),
    modePaiement: this.fb.control<ModePaiement | null>(ModePaiement.ESPECES),
  });

  protected readonly reservationsDuJour = signal<Reservation[]>([]);
  protected readonly chambresLibres = signal<Chambre[]>([]);
  protected readonly suggestionsClients = signal<Client[]>([]);
  protected readonly envoiEnCours = signal(false);
  protected readonly messageGeneral = signal<string | null>(null);
  protected readonly messageErreur = messageErreur;

  private readonly valeurs = toSignal(this.formulaire.valueChanges.pipe(map(() => this.formulaire.getRawValue())), {
    initialValue: this.formulaire.getRawValue(),
  });

  protected readonly reservationChoisie = computed(() => {
    const id = this.valeurs().idReservation;
    return this.reservationImposee ?? this.reservationsDuJour().find((r) => r.idReservation === id) ?? null;
  });

  /** Chambres libres assez grandes ; la chambre de la réservation choisie en premier. */
  protected readonly chambresProposees = computed(() => {
    const personnes = Number(this.valeurs().nombrePersonnes) || 1;
    return this.chambresLibres().filter((c) => c.capacite >= personnes);
  });

  protected readonly chambreReserveeIndisponible = computed(() => {
    const reservation = this.reservationChoisie();
    if (!reservation || !this.chambresLibres().length) {
      return null;
    }
    const libre = this.chambresLibres().some((c) => c.idChambre === reservation.idChambre);
    return libre
      ? null
      : `La chambre réservée (${reservation.chambre?.numeroChambre}) n'est pas libre : choisissez-en une autre ou libérez-la (menu Chambres).`;
  });

  protected readonly departPrevu = computed(() => ajouterJours(this.dateArrivee, Number(this.valeurs().nombreNuitees) || 0));
  protected readonly montantTotal = computed(() => (Number(this.valeurs().nombreNuitees) || 0) * (Number(this.valeurs().prixNuitee) || 0));
  protected readonly dejaVerse = computed(() => this.occupation?.montantVerse ?? this.reservationChoisie()?.avancePayee ?? 0);
  protected readonly versement = computed(() => (this.estArrivee ? Number(this.valeurs().montantVerse) || 0 : 0));
  protected readonly resteAPayer = computed(() => this.montantTotal() - this.dejaVerse() - this.versement());

  ngOnInit(): void {
    if (!this.estArrivee) {
      return;
    }

    this.chambreService.listerChambres({ etat: EtatChambre.LIBRE }).subscribe((chambres) => this.chambresLibres.set(chambres));

    if (this.reservationImposee) {
      this.appliquerReservation(this.reservationImposee);
    } else {
      this.reservationService
        .lister({ aArriver: true, parPage: 100 })
        .subscribe((page) => this.reservationsDuJour.set(page.data));
    }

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
  }

  /** Choix dans la liste des réservations du jour (ou « Sans réservation »). */
  protected reservationSelectionnee(idReservation: number | null): void {
    const reservation = this.reservationsDuJour().find((r) => r.idReservation === idReservation);
    if (reservation) {
      this.appliquerReservation(reservation);
    } else {
      this.formulaire.controls.idClient.enable();
      this.formulaire.controls.idClient.setValue('');
    }
  }

  protected chambreChoisie(idChambre: number): void {
    const chambre = this.chambresLibres().find((c) => c.idChambre === idChambre);
    // Avec une réservation, son prix est conservé ; sinon celui de la chambre.
    if (chambre && !this.reservationChoisie()) {
      this.formulaire.controls.prixNuitee.setValue(chambre.prix);
    }
  }

  protected afficherClient(client: Client | string | null): string {
    if (!client || typeof client === 'string') {
      return client ?? '';
    }
    return client.numeroPiece ? `${client.nomPrenom} · ${client.numeroPiece}` : client.nomPrenom;
  }

  protected nouveauClient(): void {
    this.dialogue
      .open<ClientFormulaire, Client | null, Client>(ClientFormulaire, { ...FENETRE_FORMULAIRE, data: null })
      .afterClosed()
      .subscribe((client) => client && this.formulaire.controls.idClient.setValue(client));
  }

  protected libelleChambre(chambre: Chambre): string {
    const categorie = chambre.categorie ? ` · ${chambre.categorie.designation}` : '';
    return `${chambre.numeroChambre}${categorie} · ${chambre.capacite} pers.`;
  }

  protected enregistrer(): void {
    const valeurs = this.formulaire.getRawValue();
    const versement = Number(valeurs.montantVerse) || 0;

    if (this.estArrivee && versement > 0 && !valeurs.modePaiement) {
      this.formulaire.controls.modePaiement.setErrors({ required: true });
    }
    const controlesAIgnorer = this.estArrivee ? [] : ['idClient', 'idChambre'];
    const invalide = Object.entries(this.formulaire.controls).some(
      ([nom, controle]) => !controlesAIgnorer.includes(nom) && controle.invalid && controle.enabled,
    );
    if (invalide || this.envoiEnCours()) {
      this.formulaire.markAllAsTouched();
      return;
    }

    this.envoiEnCours.set(true);
    this.messageGeneral.set(null);

    const texte = (valeur: string) => (valeur.trim() === '' ? null : valeur.trim());
    const sejour: DonneesSejour = {
      nombreNuitees: Number(valeurs.nombreNuitees),
      nombrePersonnes: Number(valeurs.nombrePersonnes),
      prixNuitee: Number(valeurs.prixNuitee),
      provenance: texte(valeurs.provenance),
      destination: texte(valeurs.destination),
      motif: texte(valeurs.motif),
      moyenTransport: valeurs.moyenTransport,
      immatriculation: texte(valeurs.immatriculation),
    };

    const requete = this.occupation
      ? this.occupationService.modifier(this.occupation.idOccupation, sejour)
      : this.occupationService.arriver({
          ...sejour,
          idReservation: this.reservationChoisie()?.idReservation ?? null,
          idClient: (valeurs.idClient as Client).idClient,
          idChambre: valeurs.idChambre as number,
          montantVerse: versement,
          modePaiement: versement > 0 ? valeurs.modePaiement : null,
        });

    requete.subscribe({
      next: (occupation) => this.fenetre.close(occupation),
      error: (erreur: unknown) => {
        this.envoiEnCours.set(false);
        this.messageGeneral.set(appliquerErreursServeur(this.formulaire, erreur));
      },
    });
  }

  /** Préremplit le séjour avec la réservation : client, chambre, durée restante, prix. */
  private appliquerReservation(reservation: Reservation): void {
    const nuitsRestantes = Math.max(1, nombreNuits(aujourdHui(), reservation.dateDepartPrevue));
    this.formulaire.patchValue({
      idReservation: reservation.idReservation,
      idClient: reservation.client ?? '',
      idChambre: reservation.idChambre,
      nombreNuitees: nuitsRestantes,
      nombrePersonnes: reservation.nombrePersonnes,
      prixNuitee: reservation.prixNuitee,
    });
    this.formulaire.controls.idClient.disable();
  }
}
